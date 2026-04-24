<?php
// api/rooms/index.php
require_once '../../config/db.php';
apiInit();
$user = requireAuth();
$db   = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $where = ['1=1']; $params = [];
    if (!empty($_GET['block_id']))  { $where[]='r.block_id=?';  $params[]=$_GET['block_id']; }
    if (!empty($_GET['status']))    { $where[]='r.status=?';    $params[]=$_GET['status']; }
    if (!empty($_GET['type']))      { $where[]='r.type=?';      $params[]=$_GET['type']; }

    $stmt = $db->prepare(
        "SELECT r.*, hb.block_name,
                GROUP_CONCAT(s.roll_no SEPARATOR ', ') as occupants
         FROM rooms r
         JOIN hostel_blocks hb ON hb.block_id = r.block_id
         LEFT JOIN students s ON s.hostel_block = hb.block_name AND s.room_number = r.room_number
         WHERE " . implode(' AND ', $where) .
        " GROUP BY r.room_id ORDER BY hb.block_name, r.floor, r.room_number"
    );
    $stmt->execute($params);
    ok($stmt->fetchAll());

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($user['role'],['warden','admin'])) {
    // Allocate room to student
    $b = body();
    $rollNo = $b['roll_no'] ?? '';
    $roomId = (int)($b['room_id'] ?? 0);
    if (!$rollNo || !$roomId) { err('roll_no and room_id required'); exit; }

    $room = $db->prepare("SELECT * FROM rooms WHERE room_id=?");
    $room->execute([$roomId]);
    $r = $room->fetch();
    if (!$r) { err('Room not found',404); exit; }
    if ($r['current_occupancy'] >= $r['capacity']) { err('Room is full'); exit; }

    $stu = $db->prepare("SELECT s.*,u.user_id FROM students s JOIN users u ON u.user_id=s.student_id WHERE s.roll_no=?");
    $stu->execute([$rollNo]);
    $s = $stu->fetch();
    if (!$s) { err('Student not found'); exit; }

    // Get block name
    $blk = $db->prepare("SELECT block_name FROM hostel_blocks WHERE block_id=?");
    $blk->execute([$r['block_id']]); $bname = $blk->fetchColumn();

    $db->prepare("UPDATE students SET hostel_block=?,room_number=? WHERE student_id=?")->execute([$bname,$r['room_number'],$s['student_id']]);
    $db->prepare("UPDATE rooms SET current_occupancy=current_occupancy+1, status=IF(current_occupancy+1>=capacity,'occupied','available') WHERE room_id=?")->execute([$roomId]);

    ok([], 'Room allocated successfully');
} else {
    err('Method not allowed',405);
}