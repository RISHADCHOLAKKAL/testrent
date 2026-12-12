<?php
/**
 * Daily Scheduled Tasks (XAMPP Windows Task Scheduler / CLI / Admin trigger)
 * 1. Automatic 15-Day Listing Expiry & Reminders
 * 2. Mark overdue rent payments
 * 3. Agreement expiry reminders
 */
require_once __DIR__ . '/../config/config.php';
$pdo = getDB();

// 1. Send 3-day expiry reminders
$remStmt = $pdo->query("
    SELECT id, owner_id, title, expires_at
    FROM properties
    WHERE is_expired_hidden = 0
      AND expires_at BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 3 DAY)
");
foreach ($remStmt->fetchAll() as $p) {
    add_notification(
        $pdo,
        (int)$p['owner_id'],
        'expiry',
        'Listing Expiring Soon',
        'Your listing "' . $p['title'] . '" expires on ' . $p['expires_at'] . '. Click Still Available to keep it live.',
        'owner/properties.php'
    );
}

// 2. Auto-hide expired listings
$expStmt = $pdo->query("SELECT id, owner_id, title FROM properties WHERE is_expired_hidden = 0 AND expires_at < NOW()");
$expiredCount = 0;
foreach ($expStmt->fetchAll() as $ep) {
    $pdo->prepare('UPDATE properties SET is_expired_hidden = 1 WHERE id = ?')->execute([$ep['id']]);
    $pdo->prepare("INSERT INTO property_history_logs (property_id, event_type, actor_id, old_value, new_value, reason, effective_at) VALUES (?, 'availability_confirm', ?, NULL, 'auto_expired', '15-day confirmation expired', NOW())")
        ->execute([$ep['id'], $ep['owner_id']]);
    add_notification(
        $pdo,
        (int)$ep['owner_id'],
        'expiry',
        'Listing Hidden (15-Day Expiry)',
        'Your listing "' . $ep['title'] . '" was automatically hidden. Reactivate it anytime from My Properties.',
        'owner/properties.php'
    );
    $expiredCount++;
}

// 3. Mark overdue rent payments
$overdue = $pdo->exec("UPDATE rent_payments SET status = 'overdue' WHERE status = 'pending' AND due_date < CURDATE()");

// 4. Agreement expiry reminders (within 30 days)
$agrStmt = $pdo->query("SELECT id, agreement_code, owner_id, tenant_id, end_date FROM rental_agreements WHERE status = 'active' AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
foreach ($agrStmt->fetchAll() as $ag) {
    add_notification($pdo, (int)$ag['owner_id'], 'agreement', 'Agreement Expiring Soon', 'Agreement ' . $ag['agreement_code'] . ' ends on ' . $ag['end_date'], 'owner/agreements.php');
    add_notification($pdo, (int)$ag['tenant_id'], 'agreement', 'Agreement Expiring Soon', 'Agreement ' . $ag['agreement_code'] . ' ends on ' . $ag['end_date'], 'tenant/agreements.php');
}

echo "Daily tasks completed. Expired listings hidden: $expiredCount | Overdue rent updated: $overdue\n";

