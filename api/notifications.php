<?php
// api/notifications.php
require_once '../config/db.php';
apiInit();
$user = requireAuth();
$db   = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $db->prepare(
        "SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 20"
    );
    $stmt->execute([$user['user_id']]);
    ok($stmt->fetchAll());

} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    // Mark all read
    $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$user['user_id']]);
    ok([],'Marked as read');
}