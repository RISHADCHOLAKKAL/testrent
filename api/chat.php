<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Please sign in to send or view messages.']);
    exit;
}

$pdo = getDB();
$uid = (int)$user['id'];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $convId = (int)($_GET['conv_id'] ?? 0);
        $cStmt = $pdo->prepare("SELECT id, property_id, sender_id AS owner_id, receiver_id AS tenant_id, is_blocked FROM messages WHERE id = ? AND msg_type = 'thread' AND (sender_id = ? OR receiver_id = ?) LIMIT 1");
        $cStmt->execute([$convId, $uid, $uid]);
        $conv = $cStmt->fetch();
        if (!$conv) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Unauthorized or conversation not found']);
            exit;
        }

        // Mark incoming messages as read
        $pdo->prepare("UPDATE messages SET is_read = 1 WHERE msg_type = 'chat' AND conversation_id = ? AND sender_id != ? AND is_read = 0")
            ->execute([$convId, $uid]);

        $mStmt = $pdo->prepare("
            SELECT m.*, u.full_name AS sender_name, u.profile_photo AS sender_photo
            FROM messages m
            JOIN users u ON u.id = m.sender_id
            WHERE m.msg_type = 'chat' AND m.conversation_id = ?
            ORDER BY m.created_at ASC, m.id ASC
        ");
        $mStmt->execute([$convId]);
        $msgs = $mStmt->fetchAll();
        foreach ($msgs as &$m) {
            $m['sender_photo_url'] = property_image_url($m['sender_photo'] ?? null);
        }

        $otherId = ((int)$conv['owner_id'] === $uid) ? (int)$conv['tenant_id'] : (int)$conv['owner_id'];
        $oStmt = $pdo->prepare('SELECT last_active_at FROM users WHERE id = ?');
        $oStmt->execute([$otherId]);
        $lastAct = $oStmt->fetchColumn();
        $isOnline = $lastAct && (time() - strtotime($lastAct) < 300);

        echo json_encode([
            'ok'         => true,
            'messages'   => $msgs,
            'is_online'  => $isOnline,
            'is_blocked' => (int)$conv['is_blocked']
        ]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verify_csrf()) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token. Please refresh the page.']);
            exit;
        }
        $convId = (int)($_POST['conv_id'] ?? 0);
        $text = trim($_POST['message_text'] ?? '');

        $cStmt = $pdo->prepare("SELECT id, property_id, sender_id AS owner_id, receiver_id AS tenant_id, is_blocked FROM messages WHERE id = ? AND msg_type = 'thread' AND (sender_id = ? OR receiver_id = ?) LIMIT 1");
        $cStmt->execute([$convId, $uid, $uid]);
        $conv = $cStmt->fetch();
        if (!$conv) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Unauthorized conversation.']);
            exit;
        }
        if ((int)$conv['is_blocked'] === 1) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'This conversation is blocked.']);
            exit;
        }

        $attachPath = null;
        if (!empty($_FILES['attachment']['name'])) {
            $up = upload_file($_FILES['attachment'], 'documents', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'], 3145728);
            if ($up['ok']) {
                $attachPath = $up['path'];
            } else {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => $up['error']]);
                exit;
            }
        }

        if ($text === '' && !$attachPath) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Please enter a message or attach a file.']);
            exit;
        }

        $isSpam = (preg_match('/(lottery|crypto|whatsapp me at \+?\d{10,}|winner|click here)/i', $text)) ? 1 : 0;

        $pdo->prepare("INSERT INTO messages (msg_type, conversation_id, sender_id, message_text, attachment_path, is_flagged_spam) VALUES ('chat', ?, ?, ?, ?, ?)")
            ->execute([$convId, $uid, $text ?: '[Attachment]', $attachPath, $isSpam]);
        $pdo->prepare("UPDATE messages SET replied_at = NOW() WHERE id = ? AND msg_type = 'thread'")->execute([$convId]);

        $recipientId = ((int)$conv['owner_id'] === $uid) ? (int)$conv['tenant_id'] : (int)$conv['owner_id'];
        $link = ($recipientId === (int)$conv['owner_id']) ? 'owner/messages.php?conv_id=' . $convId : 'tenant/messages.php?conv_id=' . $convId;
        add_notification($pdo, $recipientId, 'message', 'New Message from ' . $user['full_name'], mb_substr($text ?: 'Sent an attachment', 0, 80), $link);

        echo json_encode(['ok' => true]);
        exit;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server error while processing message.']);
}
