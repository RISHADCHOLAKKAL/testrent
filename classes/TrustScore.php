<?php
/**
 * Tenant Trust & Reliability Score Calculator
 */
declare(strict_types=1);

class TrustScore
{
    public static function calculate(PDO $pdo, int $tenantId): array
    {
        $uStmt = $pdo->prepare('SELECT is_verified_email, is_verified_mobile FROM users WHERE id = ? LIMIT 1');
        $uStmt->execute([$tenantId]);
        $u = $uStmt->fetch() ?: ['is_verified_email' => 0, 'is_verified_mobile' => 0];

        // Rent payment punctuality
        $rStmt = $pdo->prepare("
            SELECT COUNT(*) AS total,
                   SUM(status = 'paid') AS paid_cnt,
                   SUM(status = 'overdue') AS overdue_cnt
            FROM rent_payments
            WHERE tenant_id = ?
        ");
        $rStmt->execute([$tenantId]);
        $r = $rStmt->fetch();
        $totalRent = (int)($r['total'] ?? 0);
        $paidCnt = (int)($r['paid_cnt'] ?? 0);
        $overdueCnt = (int)($r['overdue_cnt'] ?? 0);

        // Move-out inspection damage check
        $iStmt = $pdo->prepare("SELECT inspections_json FROM rental_agreements WHERE tenant_id = ? AND inspections_json IS NOT NULL");
        $iStmt->execute([$tenantId]);
        $inspTotal = 0;
        $damaged = 0;
        foreach ($iStmt->fetchAll() as $ir) {
            foreach (json_decode($ir['inspections_json'] ?? '[]', true) ?: [] as $insObj) {
                if (($insObj['inspection_type'] ?? '') !== 'move_out') continue;
                foreach ($insObj['items'] ?? [] as $it) {
                    $inspTotal++;
                    if (in_array($it['condition_status'] ?? '', ['Damaged', 'Missing'], true)) {
                        $damaged++;
                    }
                }
            }
        }

        $score = 65; // Base score
        if ((int)$u['is_verified_email']) $score += 8;
        if ((int)$u['is_verified_mobile']) $score += 7;

        if ($totalRent > 0) {
            $onTimeRatio = $paidCnt / $totalRent;
            $score += (int)round($onTimeRatio * 15);
            $score -= min(20, $overdueCnt * 6);
        }
        if ($inspTotal > 0) {
            $damageRatio = $damaged / $inspTotal;
            $score += ($damageRatio < 0.1) ? 5 : -min(15, (int)round($damageRatio * 20));
        }

        $score = max(10, min(100, $score));
        $tier = match (true) {
            $score >= 90 => ['label' => 'Gold Trusted', 'badge' => 'success'],
            $score >= 75 => ['label' => 'Silver Reliable', 'badge' => 'info'],
            $score >= 55 => ['label' => 'Standard', 'badge' => 'warning'],
            default      => ['label' => 'Needs Review', 'badge' => 'danger'],
        };

        return [
            'score' => $score,
            'label' => $tier['label'],
            'badge' => $tier['badge'],
            'paid_count' => $paidCnt,
            'total_rent' => $totalRent,
        ];
    }
}

