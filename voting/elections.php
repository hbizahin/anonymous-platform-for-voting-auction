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
  <meta charset="utf-8"><title>Active Elections</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans min-h-screen">
  
  <div class="max-w-4xl mx-auto px-6 py-12">
    <div class="flex items-center justify-between mb-8">
      <div>
        <h1 class="text-3xl font-bold text-gray-900">Active Elections</h1>
        <p class="text-gray-500 mt-2">Cast your anonymous vote in currently active polls.</p>
      </div>
      <a href="/anonymous-platform-for-voting-auction/index.php" class="text-indigo-600 hover:text-indigo-800 font-medium text-sm">← Back Home</a>
    </div>

    <?php if (!$elections): ?>
      <div class="bg-white rounded-2xl p-10 text-center border border-gray-200 shadow-sm">
        <div class="text-gray-400 text-lg">No active elections found at this time.</div>
      </div>
    <?php else: ?>
      <div class="grid gap-6">
        <?php foreach ($elections as $e): ?>
          <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm hover:shadow-md transition-shadow flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
              <div class="flex items-center gap-3 mb-2">
                <span class="bg-green-100 text-green-700 text-xs font-bold px-2 py-1 rounded-full uppercase tracking-wide">Live</span>
                <span class="text-gray-400 text-xs">Ends <?php echo date('M j, g:i a', strtotime($e['ends_at'])); ?></span>
              </div>
              <h3 class="text-xl font-bold text-gray-900"><?php echo htmlspecialchars($e['title']); ?></h3>
              <p class="text-gray-600 mt-2 text-sm leading-relaxed max-w-2xl"><?php echo nl2br(htmlspecialchars($e['description'])); ?></p>
            </div>
            <div>
              <a href="/anonymous-platform-for-voting-auction/voting/vote.php?election_id=<?php echo (int)$e['id']; ?>" class="inline-flex items-center justify-center px-6 py-3 bg-indigo-600 text-white font-bold rounded-xl hover:bg-indigo-700 transition-colors shadow-lg shadow-indigo-100 whitespace-nowrap">
                Vote Now
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

</body>
</html>