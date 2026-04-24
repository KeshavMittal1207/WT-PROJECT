<?php
// api/maintenance/index.php
require_once '../../config/db.php';
apiInit();
$user   = requireAuth();
$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $where=['1=1']; $params=[];
    if ($user['role']==='maintenance') {
        $where[]='mt.assigned_to=?'; $params[]=$user['user_id'];
    }
    if (!empty($_GET['status'])) { $where[]='mt.status=?'; $params[]=$_GET['status']; }

    $stmt=$db->prepare(
        "SELECT mt.*, c.title, c.category, c.priority,
                r.room_number, hb.block_name,
                u.name as assigned_name,
                u2.name as assigned_by_name,
                us.name as student_name
         FROM maintenance_tasks mt
         JOIN complaints c ON c.complaint_id=mt.complaint_id
         LEFT JOIN rooms r ON r.room_id=c.room_id
         LEFT JOIN hostel_blocks hb ON hb.block_id=r.block_id
         LEFT JOIN users u ON u.user_id=mt.assigned_to
         LEFT JOIN users u2 ON u2.user_id=mt.assigned_by
         LEFT JOIN users us ON us.user_id=c.student_id
         WHERE ".implode(' AND ',$where).
        " ORDER BY FIELD(c.priority,'critical','high','medium','low'), mt.assigned_at DESC"
    );
    $stmt->execute($params);
    ok($stmt->fetchAll());

} elseif ($method === 'PUT') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { err('Task ID required'); exit; }

    $b       = body();
    $status  = $b['status'] ?? '';
    $remarks = $b['remarks'] ?? '';
    $allowed = ['open','assigned','in_progress','completed','cancelled'];

    if (!in_array($status,$allowed)) { err('Invalid status'); exit; }

    $ac = $status==='completed' ? date('Y-m-d H:i:s') : null;
    $db->prepare("UPDATE maintenance_tasks SET status=?,remarks=?,actual_completion=? WHERE task_id=?")
       ->execute([$status,$remarks,$ac,$id]);

    // Sync complaint status
    $map = ['in_progress'=>'in_progress','completed'=>'resolved'];
    if (isset($map[$status])) {
        $t = $db->prepare("SELECT complaint_id FROM maintenance_tasks WHERE task_id=?");
        $t->execute([$id]);
        $row = $t->fetch();
        if ($row) {
            $db->prepare("UPDATE complaints SET status=? WHERE complaint_id=?")
               ->execute([$map[$status], $row['complaint_id']]);
        }
    }
    ok([],'Task updated');
} else {
    err('Method not allowed',405);
}