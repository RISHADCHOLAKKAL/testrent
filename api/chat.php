<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $convId = (int)($_GET['conv_id'] ?? 0);
    $cStmt = $pdo->prepare('SELECT * FROM conversations WHERE id = ? AND (owner_id = ? OR tenant_id = ?) LIMIT 1');
    $cStmt->execute([$convId, $uid, $uid]);
    $conv = $cStmt->fetch();
    if (!$conv) {
        echo json_encode(['ok' => false, 'error' => 'Conversation not found']);
        exit;
    }

    // Mark incoming messages as read
    $pdo->prepare('UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_id != ? AND is_read = 0')
        ->execute([$convId, $uid]);

    $mStmt = $pdo->prepare('SELECT m.*, u.full_name AS sender_name FROM messages m JOIN users u ON u.id = m.sender_id WHERE m.conversation_id = ? ORDER BY m.created_at ASC');
    $mStmt->execute([$convId]);
    $msgs = $mStmt->fetchAll();

    $otherId = ((int)$conv['owner_id'] === $uid) ? (int)$conv['tenant_id'] : (int)$conv['owner_id'];
    $oStmt = $pdo->prepare('SELECT last_active_at FROM users WHERE id = ?');
    $oStmt->execute([$otherId]);
    $lastAct = $oStmt->fetchColumn();
    $isOnline = $lastAct && (time() - strtotime($lastAct) < 300);

    echo json_encode(['ok' => true, 'messages' => $msgs, 'is_online' => $isOnline, 'is_blocked' => (int)$conv['is_blocked']]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Invalid CSRF']);
        exit;
    }
    $convId = (int)($_POST['conv_id'] ?? 0);
    $text = trim($_POST['message_text'] ?? '');

    $cStmt = $pdo->prepare('SELECT * FROM conversations WHERE id = ? AND (owner_id = ? OR tenant_id = ?) LIMIT 1');
    $cStmt->execute([$convId, $uid, $uid]);
    $conv = $cStmt->fetch();
    if (!$conv || (int)$conv['is_blocked'] === 1) {
        echo json_encode(['ok' => false, 'error' => 'Cannot send message in this conversation']);
        exit;
    }

    $attachPath = null;
    if (!empty($_FILES['attachment']['name'])) {
        $up = upload_file($_FILES['attachment'], 'documents', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'], 3145728);
        if ($up['ok']) $attachPath = $up['path'];
    }

    if ($text === '' && !$attachPath) {
        echo json_encode(['ok' => false, 'error' => 'Empty message']);
        exit;
    }

    // Basic spam detection
    $isSpam = (preg_match('/(lottery|crypto|whatsapp me at \+?\d{10,}|winner|click here)/i', $text)) ? 1 : 0;

    $pdo->prepare('INSERT INTO messages (conversation_id, sender_id, message_text, attachment_path, is_flagged_spam) VALUES (?, ?, ?, ?, ?)')
        ->execute([$convId, $uid, $text ?: '[Attachment]', $attachPath, $isSpam]);
    $pdo->prepare('UPDATE conversations SET last_message_at = NOW() WHERE id = ?')->execute([$convId]);

    $recipientId = ((int)$conv['owner_id'] === $uid) ? (int)$conv['tenant_id'] : (int)$conv['owner_id'];
    $link = ($recipientId === (int)$conv['owner_id']) ? 'owner/messages.php?conv_id=' . $convId : 'tenant/messages.php?conv_id=' . $convId;
    add_notification($pdo, $recipientId, 'message', 'New Message', $user['full_name'] . ': ' . mb_substr($text, 0, 60), $link);

    echo json_encode(['ok' => true]);
    exit;
}

