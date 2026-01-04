<?php
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');
// Return aggregated results for the most recent active election (if any)
$now = date('Y-m-d H:i:s');
$e = q('SELECT id FROM elections WHERE is_active = 1 AND starts_at <= ? AND ends_at >= ? ORDER BY starts_at DESC LIMIT 1', [$now, $now]);
if ($e && $e->num_rows) {
    $eid = (int)$e->fetch_assoc()['id'];
    $res = q('SELECT c.name AS candidate, COUNT(v.id) AS votes FROM candidates c LEFT JOIN votes v ON v.candidate_id = c.id AND v.election_id = ? WHERE c.election_id = ? GROUP BY c.id ORDER BY c.id', [$eid, $eid]);
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    echo json_encode(array_map(function($r){ return ['candidate'=>$r['candidate'], 'votes'=>(int)$r['votes']]; }, $rows));
} else {
    echo json_encode([]);
}
