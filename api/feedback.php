<?php
// api/feedback.php
require_once '../config/db.php';
apiInit();
$user = requireAuth();
$db   = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b = body();
    if (empty($b['complaint_id']) || empty($b['rating'])) { err('complaint_id and rating required'); exit; }

    $c = $db->prepare("SELECT * FROM complaints WHERE complaint_id=? AND student_id=? AND status IN ('resolved','closed')");
    $c->execute([$b['complaint_id'],$user['user_id']]);
    if (!$c->fetch()) { err('Complaint not found or not yet resolved'); exit; }

    $db->prepare(
        "INSERT INTO feedback (complaint_id,student_id,rating,comments) VALUES (?,?,?,?)
         ON DUPLICATE KEY UPDATE rating=VALUES(rating),comments=VALUES(comments)"
    )->execute([$b['complaint_id'],$user['user_id'],$b['rating'],$b['comments']??'']);

    ok([],'Feedback submitted');
}