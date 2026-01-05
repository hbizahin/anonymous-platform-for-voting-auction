<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$now = now();
$res = q('SELECT * FROM auctions WHERE is_active = 1 AND starts_at <= ? AND ends_at >= ? ORDER BY starts_at DESC', [$now, $now]);
$auctions = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

// Updated helper to get both Amount and Name
function get_top_bid($auction_id) {
    // Orders by amount descending to get the highest
    $r = q('SELECT b.amount, u.name 
            FROM bids b 
            JOIN users u ON b.user_id = u.id 
            WHERE b.auction_id = ? 
            ORDER BY b.amount DESC LIMIT 1', [$auction_id]);
    
    if ($r && $r->num_rows > 0) {
        return $r->fetch_assoc();
    }
    return ['amount' => 0, 'name' => 'No bids yet'];
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8"><title>Live Auctions</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
      .glass-card { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); }
  </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans min-h-screen">
  
  <nav class="bg-white border-b border-gray-200 px-6 py-4 flex justify-between items-center">
    <div class="font-bold text-indigo-600 text-xl tracking-tight flex items-center gap-2">
       <span>ElectraBid</span>
    </div>
    <div class="flex items-center gap-4 text-sm font-medium text-gray-600">
        <a href="/anonymous-platform-for-voting-auction/index.php" class="hover:text-indigo-600">Home</a>
        <a href="/anonymous-platform-for-voting-auction/voting/elections.php" class="hover:text-indigo-600">Elections</a>
        <div class="h-4 w-px bg-gray-300"></div>
        <span><?php echo htmlspecialchars(current_user()['name']); ?></span>
    </div>
  </nav>

  <div class="container mx-auto max-w-6xl px-6 py-10">
    <div class="flex justify-between items-end mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Live Auctions</h1>
            <p class="text-gray-500 mt-2">Secure bidding platform for exclusive high-value items.</p>
        </div>
        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-50 text-indigo-600 text-xs font-bold uppercase tracking-wider">
            <span class="h-2 w-2 rounded-full bg-indigo-600 animate-pulse"></span> Live Updates Active
        </span>
    </div>

    <?php if (!$auctions): ?>
        <div class="p-10 text-center bg-white rounded-2xl border border-dashed border-gray-300 text-gray-400">No active auctions at the moment.</div>
    <?php endif; ?>

    <div class="space-y-8">
      <?php foreach ($auctions as $a): 
          $top = get_top_bid($a['id']); 
          $high_bid = $top['amount'];
          $bidder_name = $top['name'];
          $img = $a['image_path'] ?? 'https://via.placeholder.com/400x300?text=No+Image';
      ?>
      <div class="bg-white rounded-3xl p-4 shadow-sm border border-gray-100 flex flex-col md:flex-row gap-8">
        <div class="relative w-full md:w-1/3 h-64 md:h-auto rounded-2xl overflow-hidden group">
            <img src="<?php echo htmlspecialchars($img); ?>" class="absolute inset-0 w-full h-full object-cover transition-transform duration-700 group-hover:scale-110">
            <div class="absolute top-4 left-4 bg-gray-900/80 backdrop-blur-sm text-white text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-wider">
                Live Auction
            </div>
        </div>

        <div class="flex-1 py-4 pr-4 flex flex-col justify-center">
            <h2 class="text-2xl font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($a['title']); ?></h2>
            <p class="text-gray-500 text-sm mb-6 leading-relaxed"><?php echo nl2br(htmlspecialchars($a['description'])); ?></p>

            <div class="flex flex-wrap gap-4 mb-6">
                <div class="bg-indigo-50 rounded-xl p-4 min-w-[140px]">
                    <div class="text-xs text-indigo-400 font-bold uppercase tracking-wider mb-1">Current Bid</div>
                    <div class="text-2xl font-bold text-indigo-700">$<?php echo number_format($high_bid, 0); ?></div>
                </div>
                
                <div class="bg-gray-50 rounded-xl p-4 flex-1 min-w-[200px]">
                     <div class="flex justify-between items-start">
                        <div>
                             <div class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-1">Time Remaining</div>
                             <?php 
                                $diff = strtotime($a['ends_at']) - time(); 
                                $hrs = floor($diff/3600);
                             ?>
                             <div class="text-xl font-bold text-gray-700"><?php echo $hrs > 0 ? $hrs.'h left' : 'Ending soon'; ?></div>
                        </div>
                        
                        <div class="text-right pl-4 border-l border-gray-200">
                             <div class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-1">Highest Bidder</div>
                             <div class="text-sm font-bold text-indigo-600 truncate max-w-[120px]" title="<?php echo htmlspecialchars($bidder_name); ?>">
                                <?php echo htmlspecialchars($bidder_name); ?>
                             </div>
                        </div>
                     </div>
                </div>
            </div>

            <form action="/anonymous-platform-for-voting-auction/auction/bid.php" method="post" class="mt-auto">
                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <input type="hidden" name="auction_id" value="<?php echo (int)$a['id']; ?>">
                
                <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 font-medium">$</span>
                    <input type="number" name="amount" min="<?php echo $high_bid + 1; ?>" step="1" class="w-full pl-8 pr-4 py-4 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 outline-none font-medium mb-3" placeholder="Enter bid amount" required>
                </div>
                
                <button type="submit" class="w-full bg-gray-900 hover:bg-black text-white font-bold py-4 rounded-xl flex items-center justify-center gap-2 transition-transform active:scale-[0.99]">
                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" /></svg>
                    Place Proxy Bid
                </button>
            </form>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</body>
</html>