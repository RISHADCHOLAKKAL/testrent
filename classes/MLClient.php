<?php
/**
 * Python ML Microservice Client with Statistical Baseline Fallback
 */
declare(strict_types=1);

class MLClient
{
    public static function post(string $endpoint, array $payload): ?array
    {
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
            CURLOPT_CONNECTTIMEOUT_MS => 300,
            CURLOPT_TIMEOUT        => 2,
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

    private static function predictViaPythonCli(array $features): ?array
    {
        if (!function_exists('proc_open')) {
            return null;
        }
        $script = ROOT_PATH . DIRECTORY_SEPARATOR . 'ml' . DIRECTORY_SEPARATOR . 'predict.py';
        $model = ROOT_PATH . DIRECTORY_SEPARATOR . 'ml' . DIRECTORY_SEPARATOR . 'models' . DIRECTORY_SEPARATOR . 'rent_model.joblib';
        if (!is_file($script) || !is_file($model)) {
            return null;
        }

        $mlDir = ROOT_PATH . DIRECTORY_SEPARATOR . 'ml';
        $pyBin = (DIRECTORY_SEPARATOR === '\\') ? 'python' : 'python3';
        $cmd = $pyBin . ' ' . escapeshellarg($script);
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $proc = @proc_open($cmd, $descriptors, $pipes, $mlDir);
        if (!is_resource($proc)) {
            return null;
        }
        fwrite($pipes[0], json_encode($features));
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($proc);

        if ($code === 0 && $out !== false && $out !== '') {
            $decoded = json_decode(trim($out), true);
            if (is_array($decoded) && isset($decoded['predicted_rent'])) {
                return $decoded;
            }
        }
        return null;
    }

    public static function predictFairRent(PDO $pdo, array $features, ?int $propertyId = null, ?int $userId = null): array
    {
        $apiResult = self::predictViaPythonCli($features);

        if ($apiResult && isset($apiResult['predicted_rent'])) {
            $result = $apiResult;
            $source = $apiResult['model_source'] ?? 'scikit_learn_rf_25k';
        } else {
            $statsFile = ROOT_PATH . DIRECTORY_SEPARATOR . 'ml' . DIRECTORY_SEPARATOR . 'models' . DIRECTORY_SEPARATOR . 'dataset_stats.json';
            $stats = is_file($statsFile) ? json_decode((string)file_get_contents($statsFile), true) : null;

            $dist = trim((string)($features['district'] ?? 'Ernakulam'));
            $ptype = trim((string)($features['property_type'] ?? 'Apartment'));
            $furn = trim((string)($features['furnishing_status'] ?? 'Semi-Furnished'));
            $area = max(200, (int)($features['built_up_area'] ?? 1000));
            $bhk = max(1, (int)($features['bedrooms'] ?? 2));
            $amen = max(0, (int)($features['amenities_count'] ?? 4));
            $parking = trim((string)($features['parking'] ?? 'Car'));

            if (is_array($stats) && !empty($stats['global_avg_psf'])) {
                $k3 = "$dist|$ptype|$furn";
                $k2 = "$dist|$ptype";
                $psf = null;
                $furnAdj = 1.0;
                if (!empty($stats['by_district_type_furnishing'][$k3]['avg_psf'])) {
                    $psf = (float)$stats['by_district_type_furnishing'][$k3]['avg_psf'];
                } elseif (!empty($stats['by_district_type'][$k2]['avg_psf'])) {
                    $psf = (float)$stats['by_district_type'][$k2]['avg_psf'];
                    $furnAdj = match ($furn) {
                        'Fully-Furnished' => 1.18,
                        'Semi-Furnished'  => 1.08,
                        default           => 0.94,
                    };
                } elseif (!empty($stats['by_district'][$dist]['avg_psf'])) {
                    $psf = (float)$stats['by_district'][$dist]['avg_psf'];
                    $furnAdj = match ($furn) {
                        'Fully-Furnished' => 1.18,
                        'Semi-Furnished'  => 1.08,
                        default           => 0.94,
                    };
                } else {
                    $psf = (float)$stats['global_avg_psf'];
                }

                $parkAdj = match ($parking) {
                    'Both'        => 1.05,
                    'Car'         => 1.03,
                    'Two-Wheeler' => 1.00,
                    default       => 0.96,
                };
                $amenAdj = 1.0 + min(0.12, $amen * 0.012);
                $est = max(2500, round($psf * $area * $furnAdj * $parkAdj * $amenAdj, -2));
                $rowsCnt = (int)($stats['rows'] ?? 25000);
                $result = [
                    'predicted_rent' => $est,
                    'min_range'      => round($est * 0.90, -2),
                    'max_range'      => round($est * 1.10, -2),
                    'confidence'     => 'Dataset Baseline (' . number_format($rowsCnt) . ' Kerala records)',
                    'is_preliminary' => false,
                    'model_source'   => 'dataset_25k_baseline',
                ];
                $source = 'dataset_25k_baseline';
            } else {
                // Statistical Baseline Fallback using actual MySQL properties
                $stmt = $pdo->prepare("
                    SELECT AVG(monthly_rent) as avg_rent, AVG(monthly_rent / GREATEST(built_up_area, 1)) as avg_psf, COUNT(*) as cnt
                    FROM properties
                    WHERE listing_type = 'rent' AND district = ? AND property_type = ?
                ");
                $stmt->execute([$dist, $ptype]);
                $row = $stmt->fetch();

                $furnishMult = match ($furn) {
                    'Fully-Furnished' => 1.25,
                    'Semi-Furnished'  => 1.12,
                    default           => 1.00,
                };

                if ($row && (int)$row['cnt'] >= 2 && $row['avg_psf'] > 0) {
                    $est = round((float)$row['avg_psf'] * $area * $furnishMult, -2);
                    $conf = 'Preliminary (DB Statistical Baseline)';
                } else {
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
            $log = $pdo->prepare("INSERT INTO activity_logs (log_domain, event_type, property_id, actor_id, payload_json, predicted_value, min_range, max_range, confidence, model_source) VALUES ('analytics', 'rent_prediction', ?, ?, ?, ?, ?, ?, ?, ?)");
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
            $s = $pdo->prepare("SELECT district, payload_json FROM activity_logs WHERE log_domain = 'analytics' AND event_type = 'search' AND actor_id = ? ORDER BY created_at DESC LIMIT 1");
            $s->execute([$userId]);
            if ($row = $s->fetch()) {
                $prefDistrict = $row['district'];
                $pl = json_decode($row['payload_json'] ?? '{}', true) ?: [];
                $prefMaxRent = $pl['max_rent'] ?? null;
                $prefBhk = $pl['bhk'] ?? ($pl['bedrooms'] ?? null);
            }
        }

        // SQL recommendation engine
        $sql = "
            SELECT p.*,
                   (SELECT file_path FROM media_documents WHERE entity_type = 'property' AND entity_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS primary_image,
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

    public static function predictHazardRisk(PDO $pdo, array $features): array
    {
        $api = self::post('/predict_hazard', $features);
        if ($api && isset($api['is_hazard'])) {
            return $api;
        }

        // Data-driven PHP fallback using kerala_hazard_air_quality_50000.csv + property flags
        $district = strtolower(trim((string)($features['district'] ?? '')));
        $locality = strtolower(trim((string)($features['locality'] ?? '')));
        $floodRep = (string)($features['flood_risk'] ?? 'Unknown');
        $landslideRep = (string)($features['landslide_risk'] ?? 'Unknown');

        $csvPath = ROOT_PATH . DIRECTORY_SEPARATOR . 'ml' . DIRECTORY_SEPARATOR . 'kerala_hazard_air_quality_50000.csv';
        $floodSum = 0.0; $landSum = 0.0; $aqiSum = 0.0; $aqSum = 0.0; $cnt = 0;
        $distFlood = 0.0; $distLand = 0.0; $distAqi = 0.0; $distAq = 0.0; $distCnt = 0;

        if (is_file($csvPath) && ($fh = fopen($csvPath, 'r')) !== false) {
            fgetcsv($fh); // skip header
            while (($row = fgetcsv($fh)) !== false) {
                if (count($row) < 8) continue;
                $rDist = strtolower(trim($row[0]));
                $rLoc = strtolower(trim($row[1]));
                if ($rDist === $district) {
                    $distFlood += (float)$row[4];
                    $distLand += (float)$row[5];
                    $distAq += (float)$row[6];
                    $distAqi += (float)$row[7];
                    $distCnt++;
                    if ($locality !== '' && $rLoc === $locality) {
                        $floodSum += (float)$row[4];
                        $landSum += (float)$row[5];
                        $aqSum += (float)$row[6];
                        $aqiSum += (float)$row[7];
                        $cnt++;
                    }
                }
            }
            fclose($fh);
        }

        $avgFlood = $cnt > 0 ? $floodSum / $cnt : ($distCnt > 0 ? $distFlood / $distCnt : 3.0);
        $avgLand = $cnt > 0 ? $landSum / $cnt : ($distCnt > 0 ? $distLand / $distCnt : 2.0);
        $avgAq = $cnt > 0 ? $aqSum / $cnt : ($distCnt > 0 ? $distAq / $distCnt : 7.0);
        $avgAqi = $cnt > 0 ? $aqiSum / $cnt : ($distCnt > 0 ? $distAqi / $distCnt : 50.0);

        $factors = [];
        $riskScore = max($avgFlood, $avgLand);
        if ($avgFlood >= 6.0) $factors[] = 'Elevated Flood Risk (Avg ' . round($avgFlood, 1) . '/10)';
        if ($avgLand >= 6.0) $factors[] = 'Elevated Landslide Risk (Avg ' . round($avgLand, 1) . '/10)';
        if ($avgAqi > 100 || $avgAq <= 4.0) {
            $riskScore = max($riskScore, 7.0);
            $factors[] = 'Air Quality Concern (Avg AQI ' . round($avgAqi, 0) . ')';
        }
        if ($floodRep === 'High') { $riskScore = max($riskScore, 8.5); $factors[] = 'Property Flood Risk: High'; }
        if ($landslideRep === 'High') { $riskScore = max($riskScore, 8.8); $factors[] = 'Property Landslide Risk: High'; }

        $isHazard = ($riskScore >= 6.0);
        $prob = min(96.0, max(12.0, round(($riskScore / 10.0) * 100, 1)));
        if (!$factors) {
            $factors[] = $isHazard ? 'Combined regional hazard profile' : 'No major flood, landslide, or air quality hazard detected';
        }

        return [
            'ok' => true,
            'is_hazard' => $isHazard,
            'hazard_label' => $isHazard ? 'Under Hazard Risk' : 'Safe / Low Hazard Risk',
            'risk_probability' => $prob,
            'risk_factors' => $factors,
            'model_source' => 'kerala_hazard_50k_dataset',
        ];
    }
}

