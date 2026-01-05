<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$u = current_user();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Bad request'; exit; }
$auction_id = (int)($_POST['auction_id'] ?? 0);
$amount = (float)($_POST['amount'] ?? 0);
$now = now();
$au = q('SELECT * FROM auctions WHERE id = ? AND is_active = 1 AND starts_at <= ? AND ends_at >= ?', [$auction_id, $now, $now]);
if (!$au || !$au->num_rows) { echo 'Auction not active'; exit; }
$cur = q('SELECT MAX(amount) AS max_amount FROM bids WHERE auction_id = ?', [$auction_id]);
$max = 0; if ($cur && $cur->num_rows) { $row = $cur->fetch_assoc(); $max = (float)($row['max_amount'] ?? 0); }
if ($amount <= $max) { echo 'Bid must be higher than current highest bid.'; exit; }
$ok = q('INSERT INTO bids (auction_id, user_id, amount) VALUES (?, ?, ?)', [$auction_id, $u['id'], $amount]);
if ($ok === true) { 
    log_activity($u['id'], 'bid_placed', 'auction_id=' . $auction_id . ', amount=' . $amount); 
    header('Location: /anonymous-platform-for-voting-auction/auction/auctions.php'); 
    exit; 
}
echo 'Failed to place bid';