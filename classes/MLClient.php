<?php
/**
 * Python ML Microservice Client with Statistical Baseline Fallback
 */
declare(strict_types=1);

class MLClient
{
    public static function post(string $endpoint, array $payload): ?array
    {
        // On shared hosting (InfinityFree), skip localhost:5001 curl to avoid timeout unless an external ML_API_URL is set
        $hostName = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $isLocal = str_contains($hostName, 'localhost') || str_contains($hostName, '127.0.0.1');
        if (!$isLocal && str_contains(ML_API_URL, '127.0.0.1')) {
            return null;
        }

        $url = rtrim(ML_API_URL, '/') . '/' . ltrim($endpoint, '/');
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_CONNECTTIMEOUT => 1,
            CURLOPT_TIMEOUT        => 3,
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp !== false && $code >= 200 && $code < 300) {
            $decoded = json_decode($resp, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return null;
    }

    public static function predictFairRent(PDO $pdo, array $features, ?int $propertyId = null, ?int $userId = null): array
    {
        $apiResult = self::post('/predict_rent', $features);

        if ($apiResult && isset($apiResult['predicted_rent'])) {
            $result = $apiResult;
            $source = $apiResult['model_source'] ?? 'python_ml_api';
        } else {
            // Statistical Baseline Fallback using actual MySQL properties
            $stmt = $pdo->prepare("
                SELECT AVG(monthly_rent) as avg_rent, AVG(monthly_rent / GREATEST(built_up_area, 1)) as avg_psf, COUNT(*) as cnt
                FROM properties
                WHERE listing_type = 'rent' AND district = ? AND property_type = ?
            ");
            $stmt->execute([$features['district'] ?? 'Ernakulam', $features['property_type'] ?? 'Apartment']);
            $row = $stmt->fetch();

            $area = max(200, (int)($features['built_up_area'] ?? 1000));
            $bhk = max(1, (int)($features['bedrooms'] ?? 2));
            $furnishMult = match ($features['furnishing_status'] ?? 'Unfurnished') {
                'Fully-Furnished' => 1.25,
                'Semi-Furnished'  => 1.12,
                default           => 1.00,
            };

            if ($row && (int)$row['cnt'] >= 2 && $row['avg_psf'] > 0) {
                $est = round((float)$row['avg_psf'] * $area * $furnishMult, -2);
                $conf = 'Preliminary (DB Statistical Baseline)';
            } else {
                // Regional baseline when DB has very few matching rows
                $est = round((4500 + ($bhk * 4500) + ($area * 6.5)) * $furnishMult, -2);
                $conf = 'Preliminary (Insufficient Local Data)';
            }

            $result = [
                'predicted_rent' => $est,
                'min_range'      => round($est * 0.88, -2),
                'max_range'      => round($est * 1.12, -2),
                'confidence'     => $conf,
                'is_preliminary' => true,
                'model_source'   => 'php_statistical_baseline',
            ];
            $source = 'php_statistical_baseline';
        }

        // Compare with owner-entered rent if provided
        $ownerRent = (float)($features['owner_rent'] ?? 0);
        if ($ownerRent > 0 && $result['predicted_rent'] > 0) {
            $diffAmount = $ownerRent - $result['predicted_rent'];
            $diffPct = ($diffAmount / $result['predicted_rent']) * 100;
            if ($diffPct > 12) {
                $result['assessment'] = 'Overpriced';
            } elseif ($diffPct < -12) {
                $result['assessment'] = 'Underpriced';
            } else {
                $result['assessment'] = 'Fairly Priced';
            }
            $result['diff_amount'] = round($diffAmount, 0);
            $result['diff_percent'] = round($diffPct, 1);
        }

        try {
            $log = $pdo->prepare('INSERT INTO rent_prediction_logs (property_id, user_id, input_json, predicted_rent, min_range, max_range, confidence, model_source) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $log->execute([
                $propertyId,
                $userId,
                json_encode($features),
                $result['predicted_rent'],
                $result['min_range'],
                $result['max_range'],
                $result['confidence'],
                $source
            ]);
        } catch (Throwable $e) {
            error_log('Rent prediction log failed: ' . $e->getMessage());
        }

        return $result;
    }

    public static function getRecommendations(PDO $pdo, ?int $userId, int $limit = 4): array
    {
        // Gather user preferences from search_logs, favorites, and property_views
        $prefDistrict = null;
        $prefMaxRent = null;
        $prefBhk = null;

        if ($userId) {
            $s = $pdo->prepare('SELECT district, max_rent, bhk FROM search_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 1');
            $s->execute([$userId]);
            if ($row = $s->fetch()) {
                $prefDistrict = $row['district'];
                $prefMaxRent = $row['max_rent'];
                $prefBhk = $row['bhk'];
            }

            // Try Python ML Recommender
            $api = self::post('/recommend', ['user_id' => $userId, 'limit' => $limit]);
            if ($api && !empty($api['recommendations'])) {
                $ids = array_column($api['recommendations'], 'property_id');
                if ($ids) {
                    $placeholders = implode(',', array_fill(0, count($ids), '?'));
                    $stmt = $pdo->prepare("
                        SELECT p.*, (SELECT image_path FROM property_images WHERE property_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS primary_image,
                               u.is_verified_owner
                        FROM properties p
                        JOIN users u ON u.id = p.owner_id
                        WHERE p.id IN ($placeholders) AND p.is_expired_hidden = 0 AND p.approval_status = 'approved'
                    ");
                    $stmt->execute($ids);
                    $props = $stmt->fetchAll();
                    $metaById = [];
                    foreach ($api['recommendations'] as $r) {
                        $metaById[$r['property_id']] = $r;
                    }
                    foreach ($props as &$p) {
                        $p['match_score'] = $metaById[$p['id']]['match_score'] ?? 80;
                        $p['match_reason'] = $metaById[$p['id']]['reason'] ?? 'Matches your activity';
                    }
                    return $props;
                }
            }
        }

        // Fallback SQL recommendation engine
        $sql = "
            SELECT p.*,
                   (SELECT image_path FROM property_images WHERE property_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS primary_image,
                   u.is_verified_owner
            FROM properties p
            JOIN users u ON u.id = p.owner_id
            WHERE p.is_expired_hidden = 0 AND p.approval_status = 'approved'
              AND p.lifecycle_status IN ('AVAILABLE', 'VISIT_SCHEDULED', 'AVAILABLE_SOON')
        ";
        $params = [];
        if ($prefDistrict) {
            $sql .= " ORDER BY (p.district = ?) DESC, p.views_count DESC, p.created_at DESC LIMIT ?";
            $params[] = $prefDistrict;
            $params[] = $limit;
        } else {
            $sql .= " ORDER BY p.views_count DESC, p.created_at DESC LIMIT ?";
            $params[] = $limit;
        }
        $stmt = $pdo->prepare($sql);
        foreach ($params as $i => $val) {
            $stmt->bindValue($i + 1, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['match_score'] = $prefDistrict && $r['district'] === $prefDistrict ? 88 : 75;
            $r['match_reason'] = $prefDistrict && $r['district'] === $prefDistrict
                ? 'Matches your recent search in ' . $prefDistrict
                : 'Popular & verified listing';
        }
        return $rows;
    }

    public static function parseNaturalLanguageSearch(string $query): array
    {
        $api = self::post('/nl_search', ['query' => $query]);
        if ($api && !empty($api['filters'])) {
            return $api['filters'];
        }

        // PHP NLP Fallback
        $q = strtolower(trim($query));
        $filters = [];
        if (preg_match('/(\d+)\s*bhk/', $q, $m)) {
            $filters['bedrooms'] = (int)$m[1];
        }
        if (preg_match('/(?:under|below|max|<|upto)\s*(?:rs\.?|₹)?\s*(\d+(?:\.\d+)?)\s*(k)?/', $q, $m)) {
            $val = (float)$m[1];
            if (!empty($m[2])) $val *= 1000;
            $filters['max_rent'] = (int)$val;
        }
        foreach (PROPERTY_TYPES as $pt) {
            if (str_contains($q, strtolower($pt))) {
                $filters['property_type'] = $pt;
                break;
            }
        }
        foreach (KERALA_DISTRICTS as $d) {
            if (str_contains($q, strtolower($d))) {
                $filters['district'] = $d;
                break;
            }
        }
        $locMap = [
            'kakkanad' => 'Ernakulam', 'edappally' => 'Ernakulam', 'kochi' => 'Ernakulam',
            'kowdiar' => 'Thiruvananthapuram', 'kazhakkoottam' => 'Thiruvananthapuram',
            'nellikkode' => 'Kozhikode', 'punkunnam' => 'Thrissur', 'kalpetta' => 'Wayanad',
        ];
        foreach ($locMap as $loc => $dist) {
            if (str_contains($q, $loc)) {
                $filters['locality'] = ucfirst($loc);
                $filters['district'] = $filters['district'] ?? $dist;
                break;
            }
        }
        if (str_contains($q, 'well')) $filters['water_source'] = 'Well';
        elseif (str_contains($q, 'borewell')) $filters['water_source'] = 'Borewell';
        elseif (str_contains($q, 'pipeline')) $filters['water_source'] = 'Pipeline';

        if (str_contains($q, 'family')) $filters['family_only'] = '1';
        if (str_contains($q, 'bachelor')) $filters['bachelor_policy'] = '1';
        if (str_contains($q, 'student')) $filters['student_policy'] = '1';
        if (str_contains($q, 'pet')) $filters['pet_policy'] = '1';
        if (str_contains($q, 'furnished')) {
            $filters['furnishing_status'] = str_contains($q, 'fully') ? 'Fully-Furnished' : 'Semi-Furnished';
        }
        return $filters;
    }

    public static function generatePropertyDescription(array $attrs): string
    {
        $api = self::post('/generate_description', $attrs);
        if ($api && !empty($api['description'])) {
            return $api['description'];
        }
        $bhk = (int)($attrs['bedrooms'] ?? 2);
        $ptype = strtolower((string)($attrs['property_type'] ?? 'House'));
        $furn = strtolower((string)($attrs['furnishing_status'] ?? 'Semi-Furnished'));
        $loc = trim((string)($attrs['locality'] ?? 'a prime residential area'));
        $dist = trim((string)($attrs['district'] ?? 'Kerala'));
        $area = (int)($attrs['built_up_area'] ?? 1100);
        $water = strtolower((string)($attrs['water_source'] ?? 'Pipeline'));
        $parking = strtolower((string)($attrs['parking_availability'] ?? 'Car'));

        return "Spacious {$bhk}BHK {$furn} {$ptype} offering {$area} sq.ft of comfortable living space in {$loc}, {$dist}. Equipped with reliable {$water} water availability, {$parking} parking, and easy access to nearby schools, hospitals, and public transport. Listed with verified KSEB connection and transparent rental terms.";
    }
}

