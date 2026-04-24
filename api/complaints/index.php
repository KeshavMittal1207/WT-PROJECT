<?php
// api/complaints/index.php  — handles GET (list) + POST (create)
require_once '../../config/db.php';
require_once '../../ai/Categorizer.php';
require_once '../../ai/PriorityPredictor.php';
apiInit();
$user = requireAuth();
$db   = getDB();
$method = $_SERVER['REQUEST_METHOD'];

// ── LIST ──────────────────────────────────────────────────
if ($method === 'GET') {
    $where = ['1=1'];
    $params = [];

    // Students see only their own complaints
    if ($user['role'] === 'student') {
        $where[] = 'c.student_id = ?';
        $params[] = $user['user_id'];
    }

    if (!empty($_GET['status'])) {
        $where[] = 'c.status = ?'; $params[] = $_GET['status'];
    }
    if (!empty($_GET['priority'])) {
        $where[] = 'c.priority = ?'; $params[] = $_GET['priority'];
    }
    if (!empty($_GET['category'])) {
        $where[] = 'c.category = ?'; $params[] = $_GET['category'];
    }

    $sql  = "SELECT c.*, u.name as student_name,
                    r.room_number, hb.block_name,
                    mt.status as task_status, mt.assigned_to,
                    u2.name as assigned_name
             FROM complaints c
             JOIN users u ON u.user_id = c.student_id
             LEFT JOIN rooms r ON r.room_id = c.room_id
             LEFT JOIN hostel_blocks hb ON hb.block_id = r.block_id
             LEFT JOIN maintenance_tasks mt ON mt.complaint_id = c.complaint_id
             LEFT JOIN users u2 ON u2.user_id = mt.assigned_to
             WHERE " . implode(' AND ', $where) .
            " ORDER BY FIELD(c.priority,'critical','high','medium','low'), c.created_at DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    ok($stmt->fetchAll());

// ── CREATE ────────────────────────────────────────────────
} elseif ($method === 'POST') {
    if ($user['role'] !== 'student') { err('Only students can file complaints',403); exit; }

    $b    = body();
    $title = trim($b['title'] ?? '');
    $desc  = trim($b['description'] ?? '');
    $roomId = $b['room_id'] ?? null;
    $assetId = $b['asset_id'] ?? null;

    if (!$title) { err('Title is required'); exit; }

    $fullText = $title . ' ' . $desc;

    // AI Categorization
    $aiResult  = Categorizer::categorize($fullText);
    $category  = $aiResult['category'];
    $confidence = $aiResult['confidence'];

    // AI Priority Prediction
    $priority = PriorityPredictor::predict($category, $fullText, $db);

    // Insert complaint
    $stmt = $db->prepare(
        "INSERT INTO complaints (title,description,category,priority,status,student_id,room_id,asset_id,ai_confidence)
         VALUES (?,?,?,?,?,?,?,?,?)"
    );
    $stmt->execute([$title,$desc,$category,$priority,'open',$user['user_id'],$roomId,$assetId,$confidence]);
    $complaintId = $db->lastInsertId();

    // Auto-assign work order
    autoAssign($complaintId, $category, $user['user_id'], $db);

    // Notify student
    $db->prepare("INSERT INTO notifications (user_id,message,type,complaint_id) VALUES (?,?,?,?)")
       ->execute([$user['user_id'], "Complaint #{$complaintId} submitted. Category: {$category}, Priority: {$priority}.", 'info', $complaintId]);

    // Escalate critical
    if ($priority === 'critical') {
        $wardens = $db->query("SELECT user_id FROM users WHERE role='warden' AND is_active=1")->fetchAll();
        foreach ($wardens as $w) {
            $db->prepare("INSERT INTO notifications (user_id,message,type,complaint_id) VALUES (?,?,?,?)")
               ->execute([$w['user_id'], "🚨 CRITICAL complaint #{$complaintId}: {$title} — Immediate attention required.", 'escalation', $complaintId]);
        }
    }

    ok(['complaint_id'=>$complaintId,'category'=>$category,'priority'=>$priority,'confidence'=>$confidence],
       'Complaint submitted successfully');
} else {
    err('Method not allowed',405);
}

// ── Auto work-order assignment ─────────────────────────────
function autoAssign(int $cid, string $category, int $studentId, PDO $db): void {
    // Get maintenance staff with fewest open tasks in matching category
    $stmt = $db->prepare(
        "SELECT u.user_id, COUNT(mt.task_id) as load
         FROM users u
         LEFT JOIN maintenance_tasks mt ON mt.assigned_to = u.user_id AND mt.status NOT IN ('completed','cancelled')
         WHERE u.role = 'maintenance' AND u.is_active = 1
         GROUP BY u.user_id ORDER BY load ASC LIMIT 1"
    );
    $stmt->execute();
    $staff = $stmt->fetch();

    $due = date('Y-m-d H:i:s', strtotime('+2 days'));
    $warden = $db->query("SELECT user_id FROM users WHERE role='warden' LIMIT 1")->fetch();
    $assignedBy = $warden['user_id'] ?? null;

    $db->prepare(
        "INSERT INTO maintenance_tasks (complaint_id,assigned_to,assigned_by,expected_completion,status)
         VALUES (?,?,?,?,?)"
    )->execute([$cid, $staff['user_id'] ?? null, $assignedBy, $due, $staff ? 'assigned' : 'open']);

    // Notify staff
    if ($staff) {
        $db->prepare("INSERT INTO notifications (user_id,message,type,complaint_id) VALUES (?,?,?,?)")
           ->execute([$staff['user_id'], "New task assigned for complaint #{$cid} ({$category}).", 'info', $cid]);
    }
}