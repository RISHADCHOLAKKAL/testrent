<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('owner');
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? 'update_ticket';
    $tid = (int)($_POST['ticket_id'] ?? 0);
    $chk = $pdo->prepare("SELECT mt.*, mt.ticket_code AS ticket_number, mt.requester_id AS tenant_id, mt.image_path AS photo_path, mt.job_status AS status, p.owner_id, p.title AS property_title FROM service_tickets mt JOIN properties p ON p.id = mt.property_id WHERE mt.id = ? AND mt.ticket_source = 'tenant_maintenance' AND p.owner_id = ?");
    $chk->execute([$tid, $uid]);
    if ($tk = $chk->fetch()) {
        if ($act === 'forward_to_provider') {
            $spId = (int)($_POST['provider_id'] ?? 0);
            $spStmt = $pdo->prepare("SELECT id, name, phone, user_id FROM service_providers WHERE id = ? AND approval_status = 'approved' AND is_active = 1 LIMIT 1");
            $spStmt->execute([$spId]);
            if ($sp = $spStmt->fetch()) {
                $code = 'CMP-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(2)));
                $desc = '[Tenant Ticket ' . $tk['ticket_number'] . '] ' . $tk['title'] . ' — ' . $tk['description'];
                $pdo->beginTransaction();
                $pdo->prepare("INSERT INTO service_tickets (ticket_code, ticket_source, requester_id, property_id, category, description, image_path, contact_phone, assigned_provider_id, job_status) VALUES (?, 'owner_complaint', ?, ?, ?, ?, ?, ?, ?, 'Assigned')")
                    ->execute([$code, $uid, $tk['property_id'], $tk['category'], $desc, $tk['photo_path'], $user['mobile'] ?: 'Not provided', $spId]);
                $newTicketStatus = ($tk['status'] === 'Open') ? 'In Progress' : $tk['status'];
                $pdo->prepare('UPDATE service_tickets SET job_status = ?, technician_name = ?, technician_phone = ? WHERE id = ?')
                    ->execute([$newTicketStatus, $sp['name'], $sp['phone'], $tid]);
                if (!empty($sp['user_id'])) {
                    add_notification($pdo, (int)$sp['user_id'], 'service', 'New Service Assignment', $user['full_name'] . ' forwarded ticket ' . $tk['ticket_number'] . ' (' . $code . ') for ' . $tk['property_title'], 'service_provider/jobs.php');
                }
                add_notification($pdo, (int)$tk['tenant_id'], 'maintenance', 'Technician Assigned to ' . $tk['ticket_number'], $sp['name'] . ' (' . $sp['phone'] . ') was assigned to your maintenance ticket.', 'tenant/maintenance.php');
                $pdo->commit();
                flash_set('success', 'Ticket ' . $tk['ticket_number'] . ' forwarded to ' . $sp['name'] . ' (' . $code . ').');
            } else {
                flash_set('danger', 'Please select a valid approved service provider.');
            }
        } elseif ($act === 'accept_provider_completion') {
            $cid = (int)($_POST['complaint_id'] ?? 0);
            $cStmt = $pdo->prepare("SELECT *, ticket_code AS complaint_code, requester_id AS owner_id FROM service_tickets WHERE id = ? AND ticket_source = 'owner_complaint' AND requester_id = ? AND job_status = 'Completed' LIMIT 1");
            $cStmt->execute([$cid, $uid]);
            if ($c = $cStmt->fetch()) {
                $res = accept_completed_service($pdo, $c);
                flash_set('success', 'Service completion accepted (Actual Cost: ' . format_inr($res['actual_cost']) . ') and updated to the customer!');
            }
        } else {
            $pdo->prepare('UPDATE service_tickets SET job_status=?, technician_name=?, technician_phone=?, resolution_notes=? WHERE id=?')
                ->execute([
                    $_POST['status'] ?? $tk['status'],
                    trim($_POST['technician_name'] ?? ''),
                    trim($_POST['technician_phone'] ?? ''),
                    trim($_POST['resolution_notes'] ?? ''),
                    $tid
                ]);
            add_notification($pdo, (int)$tk['tenant_id'], 'maintenance', 'Ticket ' . $tk['ticket_number'] . ' Updated', 'Status changed to ' . ($_POST['status'] ?? $tk['status']), 'tenant/maintenance.php');
            flash_set('success', 'Ticket updated.');
        }
    }
    $returnTo = (!empty($_POST['return_to']) && str_starts_with($_POST['return_to'], 'owner/complaints.php')) ? $_POST['return_to'] : 'owner/complaints.php#sec-tickets';
    redirect($returnTo);
}

redirect('owner/complaints.php#sec-tickets');

