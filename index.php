<?php
require_once __DIR__ . '/includes/auth.php';
$u = current_user();
$brand = 'BidBallot';

// --- 1. LOGIC FOR DYNAMIC ELECTION CHART (Existing) ---
$all_elections = q('SELECT id, title FROM elections ORDER BY created_at DESC');
$selected_eid = (int)($_GET['eid'] ?? 0);

if ($selected_eid === 0 && $all_elections && $all_elections->num_rows > 0) {
    $all_elections->data_seek(0);
    $first = $all_elections->fetch_assoc();
    $selected_eid = $first['id'];
}

$stats = [];
$total_votes = 0;
$winner_name = 'No votes yet';
$winner_count = 0;
$max_bar_value = 0;

if ($selected_eid > 0) {
    $res = q('SELECT c.name, COUNT(v.id) as votes 
              FROM candidates c 
              LEFT JOIN votes v ON c.id = v.candidate_id 
              WHERE c.election_id = ? 
              GROUP BY c.id', [$selected_eid]);
    
    while ($row = $res->fetch_assoc()) {
        $stats[] = $row;
        $votes = (int)$row['votes'];
        $total_votes += $votes;
        if ($votes > $max_bar_value) $max_bar_value = $votes;
        if ($votes > $winner_count) {
        $winner_count = $votes;
        $winner_name = $row['name'];
        } elseif ($votes == $winner_count && $winner_count > 0) {
          $winner_name .= ' & ' . $row['name']; // Appends the name (e.g., "Tareq & Rumeen")
        }
    }
}

// --- 2. LOGIC FOR HOME PAGE AUCTIONS (New) ---
// Fetches top 3 active auctions with their highest bid
$now_str = date('Y-m-d H:i:s');
$auc_sql = "SELECT a.title, COALESCE(MAX(b.amount), 0) as current_bid 
            FROM auctions a 
            LEFT JOIN bids b ON a.id = b.auction_id 
            WHERE a.is_active = 1 
              AND a.starts_at <= '$now_str' 
              AND a.ends_at >= '$now_str' 
            GROUP BY a.id 
            ORDER BY a.created_at DESC 
            LIMIT 3";
$auc_res = q($auc_sql);
$home_auctions = $auc_res ? $auc_res->fetch_all(MYSQLI_ASSOC) : [];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($brand); ?> — Secure Anonymous Voting & Live Auctions</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="/anonymous-platform-for-voting-auction/assets/tailwind.css">
  <style>
    .hero { background: linear-gradient(180deg, #f8fafc 0%, #f3f4f6 100%); }
  </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">
  
  <header class="bg-white/90 sticky top-0 z-20 border-b border-gray-200 backdrop-blur-sm">
    <div class="container mx-auto max-w-6xl px-4 py-4 flex items-center justify-between">
      <a href="/anonymous-platform-for-voting-auction/index.php" class="flex items-center gap-2 font-bold text-indigo-600 text-xl tracking-tight">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
        <span><?php echo htmlspecialchars($brand); ?></span>
      </a>
      <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-gray-600">
        <a class="hover:text-indigo-600 transition-colors" href="/anonymous-platform-for-voting-auction/voting/elections.php">Elections</a>
        <a class="hover:text-indigo-600 transition-colors" href="/anonymous-platform-for-voting-auction/auction/auctions.php">Auctions</a>
        <?php if ($u): ?>
          <a class="hover:text-indigo-600 transition-colors" href="/anonymous-platform-for-voting-auction/admin/dashboard.php">Dashboard</a>
          <a class="px-4 py-2 rounded-full bg-gray-900 text-white hover:bg-gray-800 transition-all" href="/anonymous-platform-for-voting-auction/logout.php">Logout</a>
        <?php else: ?>
          <a class="hover:text-indigo-600 transition-colors" href="/anonymous-platform-for-voting-auction/login.php">Login</a>
          <a class="px-4 py-2 rounded-full bg-indigo-600 text-white hover:bg-indigo-700 transition-all shadow-md shadow-indigo-200" href="/anonymous-platform-for-voting-auction/register.php">Get Started</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <section class="hero border-b border-gray-200">
    <div class="container mx-auto max-w-6xl px-4 py-16 grid md:grid-cols-2 gap-12 items-center">
      <div>
        <div class="inline-block px-3 py-1 mb-4 text-xs font-semibold tracking-wider text-indigo-600 uppercase bg-indigo-50 rounded-full">Secure Polling</div>
        <h1 class="text-4xl md:text-5xl font-extrabold tracking-tight text-gray-900 leading-tight">
          Anonymous Elections <br>with <span class="text-indigo-600">Verified Voters</span>
        </h1>
        <p class="mt-6 text-lg text-gray-600 leading-relaxed">
          Experience the future of democratic decision-making. Vote securely in active elections while keeping your identity private using our cryptographic receipt system.
        </p>
        
        <div class="mt-8 flex flex-wrap gap-4 items-center">
          <a href="/anonymous-platform-for-voting-auction/voting/elections.php" class="px-6 py-3 rounded-xl bg-indigo-600 text-white font-bold hover:bg-indigo-700 transition-all shadow-lg shadow-indigo-200">
            View Elections
          </a>
          
          <form action="" method="get" class="flex items-center">
              <div class="relative">
                  <select name="eid" onchange="this.form.submit()" class="pl-4 pr-10 py-3 rounded-xl border border-gray-300 hover:border-indigo-300 bg-white text-gray-700 cursor-pointer focus:ring-2 focus:ring-indigo-500 outline-none appearance-none font-medium">
                      <option value="" disabled selected>Select Election Results</option>
                      <?php 
                      if ($all_elections) {
                          $all_elections->data_seek(0);
                          while($el = $all_elections->fetch_assoc()) {
                              $sel = ($el['id'] == $selected_eid) ? 'selected' : '';
                              echo "<option value='{$el['id']}' $sel>" . htmlspecialchars($el['title']) . "</option>";
                          }
                      }
                      ?>
                  </select>
                  <div class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-400">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                  </div>
              </div>
          </form>
        </div>
      </div>

      <div class="relative group">
        <div class="absolute -inset-1 bg-gradient-to-r from-indigo-500 to-purple-500 rounded-2xl blur opacity-25 group-hover:opacity-40 transition duration-1000 group-hover:duration-200"></div>
        <div class="relative rounded-xl border border-gray-200 shadow-xl p-6 bg-white min-h-[360px] flex flex-col justify-between">
          <div class="flex items-center justify-between mb-4 border-b border-gray-100 pb-4">
             <div class="text-sm text-gray-500 font-bold uppercase tracking-wider">Live Results</div>
             <div class="flex gap-1"><span class="w-2 h-2 rounded-full bg-red-500"></span><span class="w-2 h-2 rounded-full bg-yellow-500"></span><span class="w-2 h-2 rounded-full bg-green-500"></span></div>
          </div>
          
          <?php if (empty($stats)): ?>
             <div class="flex-1 flex flex-col items-center justify-center text-gray-300">
                <svg width="48" height="48" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" class="mb-2"><path d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                <span class="text-sm font-medium">Select an election to visualize data</span>
             </div>
          <?php else: ?>
             <div class="h-40 flex items-end justify-between gap-4 px-2 mt-4 relative">
                <div class="absolute inset-0 flex flex-col justify-between pointer-events-none opacity-50">
                    <div class="w-full h-px bg-gray-50"></div>
                    <div class="w-full h-px bg-gray-50"></div>
                    <div class="w-full h-px bg-gray-50"></div>
                    <div class="w-full h-px bg-gray-50"></div>
                </div>

                <?php foreach ($stats as $idx => $s): 
                    $height_pct = ($max_bar_value > 0) ? ($s['votes'] / $max_bar_value) * 100 : 0;
                    $display_height = max($height_pct, 4); 
                    $colors = ['bg-indigo-500', 'bg-blue-500', 'bg-violet-500', 'bg-sky-500', 'bg-indigo-400'];
                    $col = $colors[$idx % count($colors)];
                ?>
                <div class="flex flex-col items-center flex-1 h-full justify-end group relative z-10">
                    <div class="absolute -top-10 bg-gray-800 text-white text-[10px] font-bold py-1 px-2 rounded opacity-0 group-hover:opacity-100 transition-all transform translate-y-2 group-hover:translate-y-0 whitespace-nowrap shadow-lg">
                        <?php echo $s['votes']; ?> votes
                        <div class="absolute bottom-[-4px] left-1/2 -translate-x-1/2 w-2 h-2 bg-gray-800 rotate-45"></div>
                    </div>
                    <div class="<?php echo $col; ?> w-full rounded-t-md transition-all duration-1000 ease-out hover:opacity-90" style="height: <?php echo $display_height; ?>%"></div>
                    <div class="mt-3 text-[10px] text-gray-500 font-bold uppercase tracking-wide text-center truncate w-full pt-2 border-t border-gray-100" title="<?php echo htmlspecialchars($s['name']); ?>">
                        <?php echo htmlspecialchars($s['name']); ?>
                    </div>
                </div>
                <?php endforeach; ?>
             </div>
             
             <div class="mt-6 p-4 bg-gradient-to-r from-indigo-50 to-white rounded-xl border border-indigo-100 flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="bg-indigo-100 p-2 rounded-lg text-indigo-600">
                        <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" /></svg>
                    </div>
                    <div>
                        <div class="text-[10px] uppercase tracking-wide text-indigo-400 font-bold">Leading Candidate</div>
                        <div class="text-sm font-bold text-gray-900"><?php echo htmlspecialchars($winner_name); ?></div>
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-2xl font-bold text-indigo-600"><?php echo $winner_count; ?></div>
                    <div class="text-[10px] font-medium text-gray-400 uppercase">Total Votes</div>
                </div>
             </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <section class="bg-white border-b border-gray-200">
    <div class="container mx-auto max-w-6xl px-4 py-20 grid md:grid-cols-2 gap-16 items-center">
      
      <div class="order-2 md:order-1 relative">
        <div class="rounded-2xl border border-gray-200 shadow-lg p-8 bg-white relative overflow-hidden">
          <div class="absolute top-0 right-0 p-6 opacity-10 text-indigo-500">
              <svg width="100" height="100" fill="currentColor" viewBox="0 0 24 24"><path d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
          </div>
          
          <div class="text-sm text-gray-500 font-bold uppercase tracking-wider mb-6 flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span> Live Market
          </div>
          
          <div class="space-y-4">
            <?php if (empty($home_auctions)): ?>
                <div class="text-center py-8 text-gray-400 italic bg-gray-50 rounded-xl border border-dashed border-gray-200">
                    No active auctions right now.
                </div>
            <?php else: ?>
                <?php foreach ($home_auctions as $ha): ?>
                <div class="flex items-center justify-between p-3 rounded-xl hover:bg-gray-50 transition-colors group cursor-default">
                    <div class="font-medium text-gray-700 group-hover:text-indigo-600 transition-colors"><?php echo htmlspecialchars($ha['title']); ?></div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-gray-400 font-medium">High Bid</span>
                        <span class="text-indigo-600 font-bold bg-indigo-50 px-2 py-1 rounded-md">$<?php echo number_format($ha['current_bid']); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
          </div>
          
          <div class="mt-6 pt-6 border-t border-gray-100 text-xs text-center text-gray-400">
            Real-time bid updates via secure sockets
          </div>
        </div>
      </div>

      <div class="order-1 md:order-2">
        <div class="inline-block px-3 py-1 mb-4 text-xs font-semibold tracking-wider text-purple-600 uppercase bg-purple-50 rounded-full">Global Marketplace</div>
        <h2 class="text-4xl font-extrabold tracking-tight text-gray-900">
          🔨 Live Auctions with <br>Real-Time Bidding
        </h2>
        <p class="mt-6 text-lg text-gray-600 leading-relaxed">
          Participate in secure auctions for premium assets. Watch bids come in live, track highest bidders, and secure your win with instant verified transactions.
        </p>
        <div class="mt-8 flex gap-4">
          <a href="/anonymous-platform-for-voting-auction/auction/auctions.php" class="px-8 py-3 rounded-xl bg-gray-900 text-white font-bold hover:bg-black transition-all shadow-lg hover:shadow-xl">
            View All Auctions
          </a>
          </div>
      </div>
    </div>
  </section>

  <section class="bg-gray-50 py-20 border-b border-gray-200">
    <div class="container mx-auto max-w-6xl px-4">
        <div class="text-center mb-16">
            <h2 class="text-3xl font-bold text-gray-900">Platform Capabilities</h2>
            <p class="mt-4 text-gray-500 max-w-2xl mx-auto">Built for integrity and performance. Our system ensures your vote counts and your bids are secure.</p>
        </div>

        <div class="grid md:grid-cols-3 gap-8">
            <div class="bg-white p-8 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-shadow">
                <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-xl flex items-center justify-center mb-6 text-2xl">🔐</div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Secure Auth</h3>
                <p class="text-gray-600 text-sm leading-relaxed">Enterprise-grade session management with CSRF protection and password hashing ensures user accounts remain uncompromised.</p>
            </div>

            <div class="bg-white p-8 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-shadow">
                <div class="w-12 h-12 bg-purple-100 text-purple-600 rounded-xl flex items-center justify-center mb-6 text-2xl">🕵️</div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">True Anonymity</h3>
                <p class="text-gray-600 text-sm leading-relaxed">Our split-table database architecture mathematically decouples voter identity from ballot choices, guaranteeing secrecy.</p>
            </div>

            <div class="bg-white p-8 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-shadow">
                <div class="w-12 h-12 bg-green-100 text-green-600 rounded-xl flex items-center justify-center mb-6 text-2xl">⏱️</div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Real-Time Sync</h3>
                <p class="text-gray-600 text-sm leading-relaxed">Auction bids and election tallies update instantly. No page refreshes needed to see the latest market status.</p>
            </div>

            <div class="bg-white p-8 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-shadow">
                <div class="w-12 h-12 bg-orange-100 text-orange-600 rounded-xl flex items-center justify-center mb-6 text-2xl">📊</div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Data Visualization</h3>
                <p class="text-gray-600 text-sm leading-relaxed">Dynamic bar charts render live election results, providing instant visual feedback on candidate performance.</p>
            </div>

            <div class="bg-white p-8 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-shadow">
                <div class="w-12 h-12 bg-red-100 text-red-600 rounded-xl flex items-center justify-center mb-6 text-2xl">🤖</div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Bot Protection</h3>
                <p class="text-gray-600 text-sm leading-relaxed">Custom-built image CAPTCHA generation prevents automated scripts from flooding registration or login forms.</p>
            </div>

            <div class="bg-white p-8 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-shadow">
                <div class="w-12 h-12 bg-teal-100 text-teal-600 rounded-xl flex items-center justify-center mb-6 text-2xl">📝</div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Audit Trails</h3>
                <p class="text-gray-600 text-sm leading-relaxed">Comprehensive activity logging tracks every critical action, from logins to votes, ensuring full system accountability.</p>
            </div>
        </div>
    </div>
  </section>

  <footer class="bg-white pt-16 pb-8">
    <div class="container mx-auto max-w-6xl px-4">
      <div class="flex flex-col md:flex-row justify-between items-center border-t border-gray-100 pt-8">
        <div class="flex items-center gap-2 mb-4 md:mb-0">
            <span class="font-bold text-gray-900"><?php echo htmlspecialchars($brand); ?></span>
            <span class="text-gray-400">© 2025</span>
        </div>
        <div class="text-sm text-gray-500">
            Course Project | Developed using PHP & MySQL
        </div>
      </div>
    </div>
  </footer>
</body>
</html>