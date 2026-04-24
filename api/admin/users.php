<?php
// api/admin/users.php
require_once '../../config/db.php';
apiInit();
$user = requireAuth();
if ($user['role'] !== 'admin') { err('Forbidden',403); exit; }
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $db->query(
        "SELECT u.user_id,u.name,u.email,u.role,u.contact_no,u.is_active,u.created_at,
                s.roll_no,s.hostel_block,s.room_number,s.semester
         FROM users u LEFT JOIN students s ON s.student_id=u.user_id
         ORDER BY u.role, u.name"
    );
    ok($stmt->fetchAll());

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b = body();
    foreach (['name','email','password','role'] as $f) {
        if (empty($b[$f])) { err("$f required"); exit; }
    }
    $hash = password_hash($b['password'], PASSWORD_DEFAULT);
    $db->prepare("INSERT INTO users (name,email,password_hash,role,contact_no) VALUES (?,?,?,?,?)")
       ->execute([$b['name'],$b['email'],$hash,$b['role'],$b['contact_no']??null]);
    $uid = $db->lastInsertId();

    if ($b['role']==='student') {
        $db->prepare("INSERT INTO students (student_id,roll_no,branch,semester,hostel_block,room_number,admission_year) VALUES (?,?,?,?,?,?,?)")
           ->execute([$uid,$b['roll_no']??null,$b['branch']??'CSE',$b['semester']??1,$b['hostel_block']??null,$b['room_number']??null,date('Y')]);
    }
    ok(['user_id'=>$uid],'User created');

} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $id = (int)($_GET['id'] ?? 0);
    $b  = body();
    $db->prepare("UPDATE users SET is_active=? WHERE user_id=?")->execute([$b['is_active']??1,$id]);
    ok([],'User updated');
} else {
    err('Method not allowed',405);
}