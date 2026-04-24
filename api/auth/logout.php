<?php
// api/auth/logout.php
require_once '../../config/db.php';
apiInit();
$user = requireAuth();
getDB()->prepare("DELETE FROM sessions WHERE user_id=?")->execute([$user['user_id']]);
ok([], 'Logged out');