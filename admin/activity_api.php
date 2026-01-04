<?php
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');
$r = q('SELECT action, created_at FROM activity_logs ORDER BY created_at DESC LIMIT 10');
$rows = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
echo json_encode($rows);
