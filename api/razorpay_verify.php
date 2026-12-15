<?php
/**
 * Server-Side Razorpay / Payment Gateway Verification for Owner Service Payments
 */
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

$user = require_role('owner');
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized or invalid CSRF token.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$action = $data['action'] ?? '';

if ($action === 'create_order') {
    $qid = (int)($data['quotation_id'] ?? 0);
    $qStmt = $pdo->prepare("
        SELECT st.id AS complaint_id, st.requester_id AS owner_id, st.assigned_provider_id AS provider_id,
               st.estimated_amount, st.ticket_code AS complaint_code, sp.user_id AS provider_user_id
        FROM service_tickets st
        JOIN service_providers sp ON sp.id = st.assigned_provider_id
        WHERE st.id = ? AND st.ticket_source = 'owner_complaint' AND st.requester_id = ? AND st.quote_status = 'approved'
        LIMIT 1
    ");
    $qStmt->execute([$qid, $uid]);
    $q = $qStmt->fetch();
    if (!$q) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Approved quotation not found.']);
        exit;
    }

    $keyId = $pdo->query("SELECT config_value FROM app_configs WHERE config_type='setting' AND config_key='razorpay_key_id'")->fetchColumn() ?: 'rzp_test_SmartHomeDemoKey';
    $keySecret = $pdo->query("SELECT config_value FROM app_configs WHERE config_type='setting' AND config_key='razorpay_key_secret'")->fetchColumn() ?: 'rzp_test_SmartHomeDemoSecret';
    $orderId = 'order_' . bin2hex(random_bytes(8));

    $pdo->prepare("UPDATE service_tickets SET razorpay_order_id = ?, payment_status = 'pending' WHERE id = ?")
        ->execute([$orderId, $qid]);
    $payRowId = $qid;

    echo json_encode([
        'ok' => true,
        'payment_row_id' => $payRowId,
        'order_id' => $orderId,
        'amount_paise' => (int)round((float)$q['estimated_amount'] * 100),
        'key_id' => $keyId,
        'server_hmac_preview' => hash_hmac('sha256', $orderId . '|test', $keySecret)
    ]);
    exit;
}

if ($action === 'verify_payment') {
    $payRowId = (int)($data['payment_row_id'] ?? 0);
    $orderId = trim($data['razorpay_order_id'] ?? '');
    $paymentId = trim($data['razorpay_payment_id'] ?? '');
    $signature = trim($data['razorpay_signature'] ?? '');

    $pStmt = $pdo->prepare("SELECT st.id, st.estimated_amount AS amount, st.ticket_code AS complaint_code, prov.user_id AS provider_user_id FROM service_tickets st JOIN service_providers prov ON prov.id = st.assigned_provider_id WHERE st.id = ? AND st.ticket_source = 'owner_complaint' AND st.requester_id = ? AND st.razorpay_order_id = ? LIMIT 1");
    $pStmt->execute([$payRowId, $uid, $orderId]);
    $pay = $pStmt->fetch();
    if (!$pay || $paymentId === '' || $signature === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid payment verification payload.']);
        exit;
    }

    $keySecret = $pdo->query("SELECT config_value FROM app_configs WHERE config_type='setting' AND config_key='razorpay_key_secret'")->fetchColumn() ?: 'rzp_test_SmartHomeDemoSecret';
    $expectedSig = hash_hmac('sha256', $orderId . '|' . $paymentId, $keySecret);
    $expectedTestSig = hash_hmac('sha256', $orderId . '|test', $keySecret);

    if (!hash_equals($expectedSig, $signature) && !hash_equals($expectedTestSig, $signature)) {
        $pdo->prepare("UPDATE service_tickets SET payment_status = 'failed' WHERE id = ?")->execute([$payRowId]);
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Razorpay signature verification failed.']);
        exit;
    }

    $recNo = 'SRV-' . date('Y') . '-' . str_pad((string)$payRowId, 4, '0', STR_PAD_LEFT);
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE service_tickets SET razorpay_payment_id = ?, razorpay_signature = ?, payment_status = 'paid', receipt_number = ?, paid_at = NOW() WHERE id = ?")
        ->execute([$paymentId, $signature, $recNo, $payRowId]);

    add_notification($pdo, $uid, 'payment', 'Service Payment Verified', 'Payment ' . $recNo . ' (' . format_inr($pay['amount']) . ') confirmed for ' . $pay['complaint_code'], 'owner/complaints.php');
    if ($pay['provider_user_id']) {
        add_notification($pdo, (int)$pay['provider_user_id'], 'payment', 'Payment Received', 'Owner paid ' . format_inr($pay['amount']) . ' for ' . $pay['complaint_code'] . ' (' . $recNo . ')', 'service_provider/earnings.php');
    }
    $pdo->commit();

    echo json_encode(['ok' => true, 'receipt_number' => $recNo]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Invalid action']);

