<?php
// api/complaints/detail.php  — GET ?id=  |  PUT (update status)
require_once '../../config/db.php';
apiInit();
$user   = requireAuth();
$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$id     = (int)($_GET['id'] ?? 0);
if (!$id) { err('Complaint ID required'); exit; }

if ($method === 'GET') {
    $stmt = $db->prepare(
        "SELECT c.*, u.name as student_name, u.email as student_email,
                r.room_number, hb.block_name,
                a.asset_name,
                mt.task_id, mt.status as task_status, mt.expected_completion,
                mt.actual_completion, mt.remarks,
                u2.name as assigned_name, u2.contact_no as assigned_contact
         FROM complaints c
         JOIN users u ON u.user_id = c.student_id
         LEFT JOIN rooms r ON r.room_id = c.room_id
         LEFT JOIN hostel_blocks hb ON hb.block_id = r.block_id
         LEFT JOIN assets a ON a.asset_id = c.asset_id
         LEFT JOIN maintenance_tasks mt ON mt.complaint_id = c.complaint_id
         LEFT JOIN users u2 ON u2.user_id = mt.assigned_to
         WHERE c.complaint_id = ?"
    );
    $stmt->execute([$id]);
    $c = $stmt->fetch();
    if (!$c) { err('Complaint not found',404); exit; }

    // Access control: students can only see their own
    if ($user['role'] === 'student' && $c['student_id'] != $user['user_id']) {
        err('Forbidden',403); exit;
    }

    // Fetch feedback if resolved
    $fb = null;
    if (in_array($c['status'], ['resolved','closed'])) {
        $f = $db->prepare("SELECT * FROM feedback WHERE complaint_id=?");
        $f->execute([$id]);
        $fb = $f->fetch();
    }
    $c['feedback'] = $fb;
    ok($c);

} elseif ($method === 'PUT') {
    $b      = body();
    $status = $b['status'] ?? '';
    $remark = $b['remarks'] ?? '';
    $allowed = ['open','assigned','in_progress','resolved','closed'];

    if (!in_array($status, $allowed)) { err('Invalid status'); exit; }

    // Role-based permission
    if ($user['role'] === 'student' && !in_array($status,['closed'])) {
        err('Students can only close resolved complaints',403); exit;
    }

    $db->prepare("UPDATE complaints SET status=? WHERE complaint_id=?")->execute([$status, $id]);

    // If maintenance task exists, update it too
    if (in_array($status, ['in_progress','resolved'])) {
        $taskStatus = $status === 'resolved' ? 'completed' : 'in_progress';
        $ac = $status === 'resolved' ? date('Y-m-d H:i:s') : null;
        $db->prepare(
            "UPDATE maintenance_tasks SET status=?, remarks=?, actual_completion=? WHERE complaint_id=?"
        )->execute([$taskStatus, $remark, $ac, $id]);
    }

    // Notify student on resolution
    $complaint = $db->prepare("SELECT student_id,title FROM complaints WHERE complaint_id=?");
    $complaint->execute([$id]);
    $row = $complaint->fetch();
    if ($row && $status === 'resolved') {
        $db->prepare("INSERT INTO notifications (user_id,message,type,complaint_id) VALUES (?,?,?,?)")
           ->execute([$row['student_id'], "✅ Complaint #{$id} '{$row['title']}' has been resolved. Please provide feedback.", 'info', $id]);
    }

    ok([], 'Status updated');
} else {
    err('Method not allowed',405);
}