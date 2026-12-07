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
        $iStmt = $pdo->prepare("
            SELECT COUNT(*) AS total_items,
                   SUM(ii.condition_status IN ('Damaged', 'Missing')) AS damaged_cnt
            FROM inspection_items ii
            JOIN property_inspections pi ON pi.id = ii.inspection_id
            JOIN rental_agreements ra ON ra.id = pi.agreement_id
            WHERE ra.tenant_id = ? AND pi.inspection_type = 'move_out'
        ");
        $iStmt->execute([$tenantId]);
        $insp = $iStmt->fetch();
        $inspTotal = (int)($insp['total_items'] ?? 0);
        $damaged = (int)($insp['damaged_cnt'] ?? 0);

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

