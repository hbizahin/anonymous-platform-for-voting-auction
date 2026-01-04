<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$now = now();
$res = q('SELECT * FROM auctions WHERE is_active = 1 AND starts_at <= ? AND ends_at >= ? ORDER BY starts_at DESC', [$now, $now]);
$auctions = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

function highest_bid($auction_id) {
    $r = q('SELECT MAX(amount) AS max_amount FROM bids WHERE auction_id = ?', [$auction_id]);
    $row = $r ? $r->fetch_assoc() : null;
    return $row && $row['max_amount'] ? $row['max_amount'] : 0;
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8"><title>Auctions</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="/anonymous-platform/assets/tailwind.css">
</head>
<body>
<div class="container">
  <h2>Active Auctions</h2>
  <?php foreach ($auctions as $a): ?>
    <div class="card">
      <h3><?php echo htmlspecialchars($a['title']); ?></h3>
      <p><?php echo nl2br(htmlspecialchars($a['description'])); ?></p>
      <div>Highest bid: $<?php echo number_format(highest_bid($a['id']), 2); ?></div>
      <form class="mt-2" method="post" action="/anonymous-platform/auction/bid.php">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
        <input type="hidden" name="auction_id" value="<?php echo (int)$a['id']; ?>">
        <input class="input" type="number" name="amount" min="0" step="0.01" placeholder="Your bid" required>
        <button class="btn btn-primary mt-2" type="submit">Place Bid</button>
      </form>
    </div>
  <?php endforeach; ?>
  <?php if (!$auctions): ?>
    <p>No active auctions.</p>
  <?php endif; ?>
</div>
</body>
</html>