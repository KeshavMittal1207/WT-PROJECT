<?php
// api/chatbot/index.php
require_once '../../config/db.php';
apiInit();
$user = requireAuth();
$db   = getDB();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { err('POST required',405); exit; }
$b     = body();
$query = strtolower(trim($b['query'] ?? ''));
if (!$query) { err('Query required'); exit; }

$reply = '';

// 1. Complaint status query
if (preg_match('/(status|complaint|ticket).{0,20}#?(\d+)/i', $query, $m)) {
    $cid  = (int)$m[2];
    $stmt = $db->prepare("SELECT c.*,u.name as assigned_name FROM complaints c LEFT JOIN maintenance_tasks mt ON mt.complaint_id=c.complaint_id LEFT JOIN users u ON u.user_id=mt.assigned_to WHERE c.complaint_id=?");
    $stmt->execute([$cid]);
    $c = $stmt->fetch();
    if ($c) {
        $reply = "Complaint #{$cid} '{$c['title']}': Status = <strong>{$c['status']}</strong>, Priority = <strong>{$c['priority']}</strong>. Assigned to: " . ($c['assigned_name'] ?? 'Pending assignment') . ".";
    } else {
        $reply = "Complaint #{$cid} not found. Please check the ID.";
    }

// 2. My complaints
} elseif (preg_match('/my complaint|my ticket/i', $query)) {
    $stmt = $db->prepare("SELECT complaint_id,title,status,priority FROM complaints WHERE student_id=? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$user['user_id']]);
    $rows = $stmt->fetchAll();
    if ($rows) {
        $list = array_map(fn($r) => "#{$r['complaint_id']} — {$r['title']} [{$r['status']}]", $rows);
        $reply = "Your recent complaints:<br>" . implode('<br>', $list);
    } else {
        $reply = "You have no complaints registered yet.";
    }

// 3. Room availability
} elseif (preg_match('/room|available|single|double|triple/i', $query)) {
    $type = '';
    if (str_contains($query,'single'))  $type='single';
    if (str_contains($query,'double'))  $type='double';
    if (str_contains($query,'triple'))  $type='triple';
    $sql = "SELECT r.room_number,hb.block_name,r.type,r.capacity,r.current_occupancy FROM rooms r JOIN hostel_blocks hb ON hb.block_id=r.block_id WHERE r.status='available'";
    $params=[];
    if ($type) { $sql.=" AND r.type=?"; $params[]=$type; }
    $sql.=" LIMIT 5";
    $avail = $db->prepare($sql); $avail->execute($params);
    $rows  = $avail->fetchAll();
    if ($rows) {
        $list  = array_map(fn($r) => "Block {$r['block_name']} Room {$r['room_number']} ({$r['type']}, {$r['current_occupancy']}/{$r['capacity']})", $rows);
        $reply = count($rows)." available room(s):<br>" . implode('<br>',$list) . ".<br>Contact the warden for allocation.";
    } else {
        $reply = "No available rooms found" . ($type ? " of type $type" : "") . " at the moment.";
    }

// 4. How to register
} elseif (preg_match('/register|submit|how|file/i', $query)) {
    $reply = "📝 To register a complaint:<br>1. Click <strong>Complaints</strong> in the sidebar.<br>2. Fill in Title & Description.<br>3. AI auto-detects category and priority.<br>4. Click <strong>Submit</strong> — you'll receive a ticket ID.";

// 5. Visiting hours / policy
} elseif (preg_match('/visit|timing|hour|policy/i', $query)) {
    $reply = "🕐 Hostel visiting hours: <strong>10:00 AM – 6:00 PM</strong>, Mon–Sat. Sunday visits require warden approval. Contact Ext. 108 for exceptions.";

// 6. Escalate
} elseif (preg_match('/escalat|urgent|warden/i', $query)) {
    $reply = "🚨 For urgent issues, mark your complaint priority as <strong>Critical</strong> — the warden is auto-notified. You can also call <strong>Ext. 108</strong> directly.";

// 7. Greeting
} elseif (preg_match('/hello|hi|hey|help/i', $query)) {
    $reply = "👋 Hi " . $user['name'] . "! I can help you with:<br>• Complaint status (e.g. <em>status of #42</em>)<br>• Room availability<br>• How to register a complaint<br>• Visiting hours & policies";

} else {
    $reply = "I'm not sure about that. Try asking about: <em>complaint status</em>, <em>room availability</em>, <em>visiting hours</em>, or <em>how to register a complaint</em>.";
}

ok(['reply' => $reply]);