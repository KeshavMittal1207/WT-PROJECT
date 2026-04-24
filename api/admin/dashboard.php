<?php
// api/admin/dashboard.php
require_once '../../config/db.php';
apiInit();
$user = requireAuth();
if (!in_array($user['role'],['admin','warden'])) { err('Forbidden',403); exit; }
$db = getDB();

$data = [];

// KPI counts
$data['total_complaints']  = $db->query("SELECT COUNT(*) FROM complaints")->fetchColumn();
$data['open_complaints']   = $db->query("SELECT COUNT(*) FROM complaints WHERE status='open'")->fetchColumn();
$data['resolved']          = $db->query("SELECT COUNT(*) FROM complaints WHERE status IN ('resolved','closed')")->fetchColumn();
$data['critical_open']     = $db->query("SELECT COUNT(*) FROM complaints WHERE priority='critical' AND status NOT IN ('resolved','closed')")->fetchColumn();
$data['in_progress_tasks'] = $db->query("SELECT COUNT(*) FROM maintenance_tasks WHERE status='in_progress'")->fetchColumn();
$data['total_rooms']       = $db->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$data['occupied_rooms']    = $db->query("SELECT COUNT(*) FROM rooms WHERE status='occupied'")->fetchColumn();
$data['assets_damaged']    = $db->query("SELECT COUNT(*) FROM assets WHERE asset_condition='damaged'")->fetchColumn();

// Avg resolution time (hours)
$data['avg_resolution_hours'] = round($db->query(
    "SELECT AVG(TIMESTAMPDIFF(HOUR,c.created_at,mt.actual_completion))
     FROM complaints c JOIN maintenance_tasks mt ON mt.complaint_id=c.complaint_id
     WHERE mt.status='completed'"
)->fetchColumn() ?? 0, 1);

// Category distribution
$cats = $db->query(
    "SELECT category, COUNT(*) as cnt FROM complaints GROUP BY category ORDER BY cnt DESC"
)->fetchAll();
$data['category_distribution'] = $cats;

// Weekly volume (last 8 weeks)
$weekly = $db->query(
    "SELECT YEARWEEK(created_at,1) as wk, COUNT(*) as cnt
     FROM complaints WHERE created_at >= DATE_SUB(NOW(), INTERVAL 8 WEEK)
     GROUP BY wk ORDER BY wk"
)->fetchAll();
$data['weekly_volume'] = $weekly;

// Resolution trend (weekly avg hours, last 12 weeks)
$res = $db->query(
    "SELECT YEARWEEK(c.created_at,1) as wk,
            ROUND(AVG(TIMESTAMPDIFF(HOUR,c.created_at,mt.actual_completion))/24,2) as avg_days
     FROM complaints c JOIN maintenance_tasks mt ON mt.complaint_id=c.complaint_id
     WHERE mt.status='completed' AND c.created_at >= DATE_SUB(NOW(),INTERVAL 12 WEEK)
     GROUP BY wk ORDER BY wk"
)->fetchAll();
$data['resolution_trend'] = $res;

// Task status breakdown
$tasks = $db->query(
    "SELECT status, COUNT(*) as cnt FROM maintenance_tasks GROUP BY status"
)->fetchAll();
$data['task_status'] = $tasks;

// SLA breaches (critical > 4h unresolved, high > 24h)
$sla = $db->query(
    "SELECT c.complaint_id, c.title, c.priority, c.created_at,
            TIMESTAMPDIFF(HOUR,c.created_at,NOW()) as hours_open
     FROM complaints c
     WHERE c.status NOT IN ('resolved','closed')
       AND ((c.priority='critical' AND TIMESTAMPDIFF(HOUR,c.created_at,NOW()) > 4)
        OR  (c.priority='high'     AND TIMESTAMPDIFF(HOUR,c.created_at,NOW()) > 24))
     ORDER BY hours_open DESC"
)->fetchAll();
$data['sla_breaches'] = $sla;

// Block occupancy
$occ = $db->query(
    "SELECT hb.block_name,
            SUM(r.capacity) as capacity,
            SUM(r.current_occupancy) as occupied
     FROM rooms r JOIN hostel_blocks hb ON hb.block_id=r.block_id
     GROUP BY hb.block_id, hb.block_name ORDER BY hb.block_name"
)->fetchAll();
$data['block_occupancy'] = $occ;

ok($data);