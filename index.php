<?php
require_once __DIR__ . '/includes/auth.php';
$u = current_user();
$brand = 'BidBallot';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($brand); ?> — Secure Anonymous Voting & Live Auctions</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="/anonymous-platform/assets/tailwind.css">
  <style>
    .hero {
      background: linear-gradient(180deg, #f8fafc 0%, #f3f4f6 100%);
    }
    .glass { backdrop-filter: blur(8px); background: rgba(255,255,255,0.7); }
  </style>
</head>
<body class="bg-gray-50 text-gray-800">
  <header class="bg-white/90 sticky top-0 z-20 border-b border-gray-200">
    <div class="container mx-auto max-w-6xl px-4 py-4 flex items-center justify-between">
      <a href="/anonymous-platform/index.php" class="flex items-center gap-2 font-semibold text-indigo-600">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4 12l4 4 12-12" stroke="#4f46e5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span class="text-lg"><?php echo htmlspecialchars($brand); ?></span>
      </a>
      <nav class="hidden md:flex items-center gap-6 text-sm">
        <a class="hover:text-indigo-600" href="/anonymous-platform/voting/elections.php">Elections</a>
        <a class="hover:text-indigo-600" href="/anonymous-platform/auction/auctions.php">Auctions</a>
        <?php if ($u): ?>
          <a class="hover:text-indigo-600" href="/anonymous-platform/admin/dashboard.php">Dashboard</a>
          <a class="px-3 py-1.5 rounded-md bg-gray-900 text-white hover:bg-gray-800" href="/anonymous-platform/logout.php">Logout</a>
        <?php else: ?>
          <a class="hover:text-indigo-600" href="/anonymous-platform/login.php">Login</a>
          <a class="px-3 py-1.5 rounded-md bg-indigo-600 text-white hover:bg-indigo-700" href="/anonymous-platform/register.php">Get Started</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <section class="hero border-b border-gray-200">
    <div class="container mx-auto max-w-6xl px-4 py-16 grid md:grid-cols-2 gap-10 items-center">
      <div>
        <h1 class="text-3xl md:text-4xl font-bold tracking-tight">🗳️ Anonymous Elections with Verified Voters</h1>
        <p class="mt-4 text-gray-600">Vote securely in active elections while keeping your identity private. Real-time tallying with role-based access control.</p>
        <div class="mt-6 flex gap-3">
          <a href="/anonymous-platform/voting/elections.php" class="px-4 py-2 rounded-md bg-indigo-600 text-white hover:bg-indigo-700">View Elections</a>
          <?php if (!$u): ?>
            <a href="/anonymous-platform/register.php" class="px-4 py-2 rounded-md bg-emerald-500 text-white hover:bg-emerald-600">Register to Vote</a>
          <?php else: ?>
            <a href="/anonymous-platform/index.php#how" class="px-4 py-2 rounded-md border border-gray-300 hover:bg-white">How it works</a>
          <?php endif; ?>
        </div>
      </div>
      <div class="relative">
        <div class="rounded-xl border border-gray-200 shadow-sm p-6 bg-white">
          <div class="text-sm text-gray-500 font-medium">Live Election Results</div>
          <div class="mt-4 h-44 grid grid-cols-3 items-end gap-3">
            <div class="bg-indigo-200 rounded-md" style="height: 60%"></div>
            <div class="bg-indigo-400 rounded-md" style="height: 35%"></div>
            <div class="bg-indigo-300 rounded-md" style="height: 20%"></div>
          </div>
          <div class="mt-4 text-xs text-gray-500">Demo visualization</div>
        </div>
      </div>
    </div>
  </section>

  <section class="bg-white border-b border-gray-200">
    <div class="container mx-auto max-w-6xl px-4 py-16 grid md:grid-cols-2 gap-10 items-center">
      <div class="order-2 md:order-1 relative">
        <div class="rounded-xl border border-gray-200 shadow-sm p-6 bg-white">
          <div class="text-sm text-gray-500 font-medium">Live Auction</div>
          <div class="mt-4 space-y-2 text-sm">
            <div class="flex items-center justify-between"><span>Vintage Camera</span><span class="text-indigo-600 font-semibold">$120</span></div>
            <div class="flex items-center justify-between"><span>Art Print</span><span class="text-indigo-600 font-semibold">$85</span></div>
            <div class="flex items-center justify-between"><span>Headphones</span><span class="text-indigo-600 font-semibold">$210</span></div>
          </div>
          <div class="mt-4 text-xs text-gray-500">Demo items</div>
        </div>
      </div>
      <div class="order-1 md:order-2">
        <h2 class="text-3xl font-bold tracking-tight">🔨 Live Auctions with Real-Time Bidding</h2>
        <p class="mt-4 text-gray-600">Participate in secure auctions and see live highest bids with instant updates and verified participants.</p>
        <div class="mt-6 flex gap-3">
          <a href="/anonymous-platform/auction/auctions.php" class="px-4 py-2 rounded-md bg-indigo-600 text-white hover:bg-indigo-700">View Auctions</a>
          <?php if (!$u): ?>
            <a href="/anonymous-platform/login.php" class="px-4 py-2 rounded-md bg-emerald-500 text-white hover:bg-emerald-600">Login to Bid</a>
          <?php else: ?>
            <a href="/anonymous-platform/admin/dashboard.php" class="px-4 py-2 rounded-md border border-gray-300 hover:bg-white">Manage</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <section class="bg-gray-50">
    <div class="container mx-auto max-w-6xl px-4 py-16">
      <h3 class="text-2xl font-semibold">Platform Features</h3>
      <div class="mt-6 grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php
          $features = [
            ['🔐','Authenticated Users','Secure access with CSRF + sessions'],
            ['🕵️','Anonymous Voting','Identity is never tied to the ballot'],
            ['⏱️','Real-Time Results','Live aggregation and summaries'],
            ['📊','Graphical Insights','Charts and distributions'],
            ['🔨','Live Auctions','Bid updates and history'],
            ['🤖','Bot Protection (CAPTCHA)','Image-based human verification'],
          ];
          foreach ($features as [$icon,$title,$desc]): ?>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
              <div class="text-2xl"><?php echo $icon; ?></div>
              <div class="mt-2 font-semibold"><?php echo htmlspecialchars($title); ?></div>
              <div class="mt-1 text-sm text-gray-600"><?php echo htmlspecialchars($desc); ?></div>
            </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section id="how" class="bg-white border-t border-gray-200">
    <div class="container mx-auto max-w-6xl px-4 py-16">
      <h3 class="text-2xl font-semibold">How it works</h3>
      <div class="mt-6 grid md:grid-cols-4 gap-6 text-sm">
        <?php
          $steps = [
            ['Register & Login','Create an account and sign in'],
            ['Join Election or Auction','Pick an ongoing election or auction'],
            ['Vote or Bid','Cast your ballot or place a bid'],
            ['View Results Live','See tallies and bids in real-time'],
          ];
          $i = 1; foreach ($steps as [$title,$desc]): ?>
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-5">
              <div class="text-xs font-semibold text-gray-500">Step <?php echo $i++; ?></div>
              <div class="mt-1 font-semibold"><?php echo htmlspecialchars($title); ?></div>
              <div class="mt-1 text-gray-600"><?php echo htmlspecialchars($desc); ?></div>
            </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <footer class="bg-gray-50 border-t border-gray-200">
    <div class="container mx-auto max-w-6xl px-4 py-8 text-sm text-gray-600 flex items-center justify-between">
      <div><?php echo htmlspecialchars($brand); ?> © 2025</div>
      <div>Course Project | Developed using PHP & MySQL</div>
    </div>
  </footer>
</body>
</html>