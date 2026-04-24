<?php
// api/complaints/ai_preview.php — live AI analysis while user types
require_once '../../config/db.php';
require_once '../../ai/Categorizer.php';
require_once '../../ai/PriorityPredictor.php';
apiInit();
requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { err('POST required',405); exit; }
$b    = body();
$text = trim(($b['title']??'') . ' ' . ($b['description']??''));
if (strlen($text) < 5) { err('Text too short'); exit; }

$ai       = Categorizer::categorize($text);
$priority = PriorityPredictor::predict($ai['category'], $text, getDB());
ok(['category'=>$ai['category'],'confidence'=>$ai['confidence'],'priority'=>$priority]);