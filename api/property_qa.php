<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Please sign in to ask a question.']);
    exit;
}

$pdo = getDB();
$uid = (int)$user['id'];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verify_csrf()) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token.']);
            exit;
        }
        $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $action = $data['action'] ?? 'ask';

        if ($action === 'ask') {
            $pid = (int)($data['property_id'] ?? 0);
            $qText = trim($data['question_text'] ?? '');
            if (strlen($qText) < 5) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'Question must be at least 5 characters.']);
                exit;
            }
            $pStmt = $pdo->prepare('SELECT id, owner_id, title FROM properties WHERE id = ? LIMIT 1');
            $pStmt->execute([$pid]);
            $prop = $pStmt->fetch();
            if (!$prop) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Property not found.']);
                exit;
            }

            $pdo->prepare("INSERT INTO messages (msg_type, property_id, sender_id, receiver_id, message_text, qa_status) VALUES ('qa', ?, ?, ?, ?, 'open')")
                ->execute([$pid, $uid, $prop['owner_id'], $qText]);

            add_notification($pdo, (int)$prop['owner_id'], 'question', 'New Property Question', $user['full_name'] . ' asked about ' . $prop['title'] . ': ' . mb_substr($qText, 0, 70), 'owner/questions.php');
            echo json_encode(['ok' => true]);
            exit;
        }

        if ($action === 'reply') {
            $qid = (int)($data['question_id'] ?? 0);
            $rText = trim($data['reply_text'] ?? '');
            $qStmt = $pdo->prepare("SELECT pq.id, pq.property_id, pq.sender_id AS tenant_id, pq.receiver_id AS owner_id, p.title AS property_title FROM messages pq JOIN properties p ON p.id = pq.property_id WHERE pq.id = ? AND pq.msg_type = 'qa' AND pq.receiver_id = ? LIMIT 1");
            $qStmt->execute([$qid, $uid]);
            $qRow = $qStmt->fetch();
            if (!$qRow || $rText === '') {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'Unable to save reply.']);
                exit;
            }
            $pdo->prepare("UPDATE messages SET reply_text = ?, replied_at = NOW(), qa_status = 'answered' WHERE id = ?")->execute([$rText, $qid]);
            add_notification($pdo, (int)$qRow['tenant_id'], 'question', 'Owner Replied to Your Question', 'Reply on ' . $qRow['property_title'] . ': ' . mb_substr($rText, 0, 70), 'public/property_details.php?id=' . $qRow['property_id']);
            echo json_encode(['ok' => true]);
            exit;
        }
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server error processing Q&A.']);
}

