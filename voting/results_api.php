<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
// Fetch latest active election results
$now = now();
$e = q('SELECT * FROM elections WHERE is_active = 1 ORDER BY starts_at DESC LIMIT 1');
$election = $e && $e->num_rows ? $e->fetch_assoc() : null;
$stats = [];
$total_votes = 0;

if ($election) {
    $res = q('SELECT c.name, COUNT(v.id) as votes FROM candidates c LEFT JOIN votes v ON c.id = v.candidate_id WHERE c.election_id = ? GROUP BY c.id', [$election['id']]);
    while ($row = $res->fetch_assoc()) {
        $stats[] = $row;
        $total_votes += $row['votes'];
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8"><title>Election Results</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans min-h-screen p-8">
  <div class="max-w-6xl mx-auto">
    <header class="mb-10 text-center">
        <h1 class="text-3xl font-bold text-gray-900">Live Election Results</h1>
        <p class="text-gray-500 mt-2">Real-time vote tallies from verified secure polling stations.</p>
        <a href="/anonymous-platform-for-voting-auction/index.php" class="text-indigo-600 hover:text-indigo-800 mt-4 inline-block">&larr; Back Home</a>
    </header>

    <div class="grid lg:grid-cols-3 gap-8">
        <div class="bg-white rounded-3xl p-8 shadow-sm border border-gray-100 h-fit">
            <div class="mb-8">
                <div class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Select Election</div>
                <div class="p-3 border border-gray-200 rounded-xl bg-gray-50 font-medium text-gray-700">
                    <?php echo $election ? htmlspecialchars($election['title']) : 'No Active Election'; ?>
                </div>
            </div>

            <div class="space-y-4 mb-8">
                <div class="text-lg font-bold text-gray-900 border-b border-gray-100 pb-2">Summary</div>
                <?php foreach($stats as $s): ?>
                <div class="flex justify-between items-center text-sm">
                    <div class="flex items-center gap-3">
                        <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                        <span class="font-medium text-gray-600"><?php echo htmlspecialchars($s['name']); ?></span>
                    </div>
                    <span class="font-bold text-gray-900"><?php echo $s['votes']; ?> votes</span>
                </div>
                <?php endforeach; ?>
                <div class="flex justify-between items-center pt-4 border-t border-gray-100">
                    <span class="text-gray-400 font-medium">Total Cast</span>
                    <span class="font-bold text-gray-900"><?php echo $total_votes; ?></span>
                </div>
            </div>

            <button class="w-full py-3 bg-indigo-600 text-white rounded-xl font-bold shadow-lg shadow-indigo-200 hover:bg-indigo-700 transition-colors">
                ✨ Analyze with Gemini AI
            </button>
        </div>

        <div class="lg:col-span-2 bg-white rounded-3xl p-8 shadow-sm border border-gray-100">
            <h3 class="text-xl font-bold text-gray-900 mb-8 flex items-center gap-2">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" class="text-indigo-600" viewBox="0 0 24 24"><path d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                Voting Distribution
            </h3>

            <div class="h-64 flex items-end justify-around gap-4 px-4 pb-0 border-b border-gray-100 relative">
                <div class="absolute inset-0 flex flex-col justify-between pointer-events-none">
                    <div class="border-t border-gray-50 w-full h-0"></div>
                    <div class="border-t border-gray-50 w-full h-0"></div>
                    <div class="border-t border-gray-50 w-full h-0"></div>
                    <div class="border-t border-gray-50 w-full h-0"></div>
                    <div class="border-t border-gray-50 w-full h-0"></div>
                </div>

                <?php foreach($stats as $s): 
                    $pct = $total_votes > 0 ? ($s['votes'] / $total_votes) * 100 : 0;
                    $height = $pct < 5 ? 5 : $pct; // Min height for visibility
                ?>
                <div class="w-24 flex flex-col items-center gap-3 relative z-10 group">
                    <div class="w-full bg-indigo-500 rounded-t-lg transition-all duration-1000 group-hover:bg-indigo-600 relative" style="height: <?php echo $height; ?>%">
                        <div class="absolute -top-10 left-1/2 -translate-x-1/2 bg-gray-900 text-white text-xs py-1 px-2 rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
                            <?php echo number_format($pct, 1); ?>%
                        </div>
                    </div>
                    <div class="text-xs font-medium text-gray-500 text-center"><?php echo htmlspecialchars($s['name']); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
  </div>
</body>
</html>