<?php
// api/assets/index.php
require_once '../../config/db.php';
apiInit();
$user = requireAuth();
$db   = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $where=['1=1']; $params=[];
    if (!empty($_GET['room_id']))    { $where[]='a.room_id=?';           $params[]=$_GET['room_id']; }
    if (!empty($_GET['condition']))  { $where[]='a.asset_condition=?';   $params[]=$_GET['condition']; }
    if (!empty($_GET['category']))   { $where[]='a.category=?';          $params[]=$_GET['category']; }

    $stmt=$db->prepare(
        "SELECT a.*, r.room_number, hb.block_name
         FROM assets a
         LEFT JOIN rooms r ON r.room_id=a.room_id
         LEFT JOIN hostel_blocks hb ON hb.block_id=r.block_id
         WHERE ".implode(' AND ',$where)." ORDER BY hb.block_name, r.room_number, a.asset_name"
    );
    $stmt->execute($params);
    ok($stmt->fetchAll());

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($user['role'],['warden','admin'])) {
    $b = body();
    $required = ['asset_name','category','room_id'];
    foreach ($required as $f) { if (empty($b[$f])) { err("$f is required"); exit; } }

    $tag = 'AST-'.strtoupper(substr(md5(uniqid()),0,6));
    $db->prepare(
        "INSERT INTO assets (asset_name,category,room_id,asset_condition,asset_tag,last_verified)
         VALUES (?,?,?,?,?,CURDATE())"
    )->execute([$b['asset_name'],$b['category'],$b['room_id'],$b['condition']??'good',$tag]);

    ok(['asset_id'=>$db->lastInsertId(),'asset_tag'=>$tag],'Asset added');

} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT' && in_array($user['role'],['warden','admin','maintenance'])) {
    $b  = body();
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { err('Asset ID required'); exit; }
    $db->prepare("UPDATE assets SET asset_condition=?,last_verified=CURDATE() WHERE asset_id=?")
       ->execute([$b['condition']??'good',$id]);
    ok([],'Asset updated');
} else {
    err('Method not allowed',405);
}