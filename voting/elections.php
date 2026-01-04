<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$now = now();
$res = q('SELECT * FROM elections WHERE is_active = 1 AND starts_at <= ? AND ends_at >= ? ORDER BY starts_at DESC', [$now, $now]);
$elections = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8"><title>Elections</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="/anonymous-platform/assets/tailwind.css">
</head>
<body>
<div class="container">
  <h2>Active Elections</h2>
  <?php foreach ($elections as $e): ?>
    <div class="card">
      <h3><?php echo htmlspecialchars($e['title']); ?></h3>
      <p><?php echo nl2br(htmlspecialchars($e['description'])); ?></p>
      <a class="btn btn-primary" href="/anonymous-platform/voting/vote.php?election_id=<?php echo (int)$e['id']; ?>">Vote</a>
    </div>
  <?php endforeach; ?>
  <?php if (!$elections): ?>
    <p>No active elections.</p>
  <?php endif; ?>
</div>
</body>
</html>