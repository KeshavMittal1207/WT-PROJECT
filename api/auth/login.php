<?php
header("Access-Control-Allow-Origin: http://localhost:5500");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}
// api/auth/login.php

require_once '../../config/db.php';
apiInit();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { err('Method not allowed',405); exit; }

$b = body();
$email    = trim($b['email'] ?? '');
$password = $b['password'] ?? '';

if (!$email || !$password) { err('Email and password required'); exit; }

$db   = getDB();
$stmt = $db->prepare("SELECT * FROM users WHERE email=? AND is_active=1");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    err('Invalid credentials', 401); exit;
}

// Revoke old sessions
$db->prepare("DELETE FROM sessions WHERE user_id=?")->execute([$user['user_id']]);

// Create new token
$token     = bin2hex(random_bytes(32));
$expiresAt = date('Y-m-d H:i:s', strtotime('+8 hours'));
$db->prepare("INSERT INTO sessions (user_id,token,expires_at) VALUES (?,?,?)")
   ->execute([$user['user_id'], $token, $expiresAt]);

// Fetch student details if role = student
$extra = [];
if ($user['role'] === 'student') {
    $s = $db->prepare("SELECT * FROM students WHERE student_id=?");
    $s->execute([$user['user_id']]);
    $extra = $s->fetch() ?: [];
}

unset($user['password_hash']);
ok([
    'token'   => $token,
    'user'    => $user,
    'student' => $extra,
    'expires' => $expiresAt,
], 'Login successful');