<?php
// config/db.php
define('DB_HOST','localhost');
define('DB_NAME','hostel_cms');
define('DB_USER','root');
define('DB_PASS','');          // Change for production

function getDB(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    try {
        $pdo = new PDO(
            "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    } catch (PDOException $e) {
        http_response_code(500);
        die(json_encode(['status'=>'error','message'=>'DB connection failed: '.$e->getMessage()]));
    }
    return $pdo;
}

// ── CORS + JSON headers (call at top of every endpoint) ──
function apiInit(): void {
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET,POST,PUT,DELETE,OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
}

// ── Authenticated request helper ──
function requireAuth(): array {
    $headers = getallheaders();
    $token   = $headers['Authorization'] ?? '';
    $token   = str_replace('Bearer ', '', $token);
    if (!$token) { http_response_code(401); die(json_encode(['status'=>'error','message'=>'Unauthenticated'])); }
    $db  = getDB();
    $row = $db->prepare("SELECT u.* FROM users u JOIN sessions s ON s.user_id=u.user_id WHERE s.token=? AND s.expires_at > NOW()");
    $row->execute([$token]);
    $user = $row->fetch();
    if (!$user) { http_response_code(401); die(json_encode(['status'=>'error','message'=>'Invalid or expired session'])); }
    return $user;
}

function ok($data=[], string $msg=''): void  { echo json_encode(['status'=>'success','data'=>$data,'message'=>$msg]); }
function err(string $msg, int $code=400): void { http_response_code($code); echo json_encode(['status'=>'error','message'=>$msg]); }
function body(): array { return json_decode(file_get_contents('php://input'), true) ?? []; }