<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$err = ''; $msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf'] ?? '')) {
    $action = $_POST['action'] ?? '';

    // --- CREATE ACTIONS ---

    // 1. Create Election
    if ($action === 'create_election') {
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $candidates = $_POST['candidates'] ?? [];
        $candidates = array_filter($candidates, function($c) { return trim($c) !== ''; });

        if ($title && count($candidates) >= 2) {
            $starts = date('Y-m-d H:i:s');
            $ends = date('Y-m-d H:i:s', strtotime('+30 days'));
            $ok = q('INSERT INTO elections (title, description, starts_at, ends_at, created_by) VALUES (?, ?, ?, ?, ?)', [$title, $desc, $starts, $ends, current_user()['id']]);
            
            if ($ok === true) {
                $eid = db()->insert_id;
                foreach ($candidates as $name) {
                    q('INSERT INTO candidates (election_id, name) VALUES (?, ?)', [$eid, trim($name)]);
                }
                $msg = 'Election Launched Successfully';
                log_activity(current_user()['id'], 'election_created', 'id=' . $eid);
            } else $err = 'Database error';
        } else $err = 'Title and at least 2 candidates required';
    }

    // 2. Create Auction
    if ($action === 'create_auction') {
        $title = trim($_POST['title'] ?? '');
        $val = (float)($_POST['start_price'] ?? 0);
        $hours = (int)($_POST['hours'] ?? 24);
        $image_path = null;
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            if (in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'webp'])) {
                $new_name = 'auc_' . time() . '.' . $ext;
                $target = __DIR__ . '/../assets/uploads/';
                if (!is_dir($target)) @mkdir($target, 0777, true);
                if (move_uploaded_file($_FILES['image']['tmp_name'], $target . $new_name)) {
                    $image_path = '/anonymous-platform-for-voting-auction/assets/uploads/' . $new_name;
                }
            }
        }

        if ($title && $hours > 0) {
            $start = date('Y-m-d H:i:s');
            $end = date('Y-m-d H:i:s', strtotime("+$hours hours"));
            $desc = "Starting Valuation: $$val"; 
            q('INSERT INTO auctions (title, description, starts_at, ends_at, created_by, image_path) VALUES (?, ?, ?, ?, ?, ?)', [$title, $desc, $start, $end, current_user()['id'], $image_path]);
            $msg = 'Asset Listed for Auction';
        } else $err = 'Title and Duration required';
    }

    // --- DELETE ACTIONS ---

    // 3. Delete Election
    if ($action === 'delete_election') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            q('DELETE FROM elections WHERE id = ?', [$id]);
            $msg = 'Election Deleted';
            log_activity(current_user()['id'], 'election_deleted', 'id=' . $id);
        }
    }

    // 4. Delete Auction
    if ($action === 'delete_auction') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            q('DELETE FROM auctions WHERE id = ?', [$id]);
            $msg = 'Auction Deleted';
            log_activity(current_user()['id'], 'auction_deleted', 'id=' . $id);
        }
    }
}

// Fetch lists
$active_elections = q('SELECT * FROM elections WHERE is_active = 1 ORDER BY created_at DESC');
$active_auctions = q('SELECT * FROM auctions WHERE is_active = 1 ORDER BY created_at DESC');
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8"><title>Admin Terminal</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    function switchTab(tab) {
        document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('bg-indigo-600', 'text-white'));
        document.getElementById(tab).classList.remove('hidden');
        document.getElementById('btn-'+tab).classList.add('bg-indigo-600', 'text-white');
    }
    function addCandidateInput() {
        const c = document.getElementById('candidates-container');
        const d = document.createElement('div');
        d.className = 'mb-3';
        d.innerHTML = '<input name="candidates[]" class="w-full px-4 py-3 rounded-lg border border-gray-200 outline-none" placeholder="Candidate Name" required>';
        c.appendChild(d);
    }
  </script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">
<div class="container mx-auto max-w-6xl p-6">
  
  <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex justify-between items-center mb-6">
    <div class="flex items-center gap-4">
      <div class="p-3 bg-indigo-600 rounded-lg text-white">
        <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
      </div>
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Admin Terminal</h1>
        <div class="text-sm text-gray-500">Authorized: <?php echo htmlspecialchars(current_user()['name']); ?></div>
      </div>
    </div>
    <a href="/anonymous-platform-for-voting-auction/index.php" class="text-gray-400 hover:text-gray-600">Exit -></a>
  </div>

  <div class="flex gap-4 mb-6">
    <button id="btn-polls" onclick="switchTab('polls')" class="tab-btn px-6 py-2.5 rounded-full font-medium text-sm transition-colors bg-indigo-600 text-white shadow-sm">Polls & Voting</button>
    <button id="btn-auctions" onclick="switchTab('auctions')" class="tab-btn px-6 py-2.5 rounded-full font-medium text-sm transition-colors bg-white border border-gray-200 text-gray-600 hover:bg-gray-50">Market Auctions</button>
  </div>

  <?php if ($msg): ?><div class="mb-6 p-4 rounded-lg bg-green-50 text-green-700 border border-green-200"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
  <?php if ($err): ?><div class="mb-6 p-4 rounded-lg bg-red-50 text-red-700 border border-red-200"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

  <div id="polls" class="tab-content">
    <div class="bg-white rounded-2xl border border-gray-200 p-8 shadow-sm mb-8">
      <h2 class="text-xl font-bold text-gray-900 mb-6">Create New Election</h2>
      <form method="post" class="border border-gray-200 rounded-xl p-6 bg-white shadow-sm">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
        <input type="hidden" name="action" value="create_election">
        <div class="grid md:grid-cols-2 gap-8">
            <div class="space-y-4">
                <input name="title" class="w-full px-4 py-3 rounded-lg border border-gray-200 outline-none" placeholder="Election Title" required>
                <textarea name="description" rows="4" class="w-full px-4 py-3 rounded-lg border border-gray-200 outline-none" placeholder="Description..."></textarea>
            </div>
            <div class="bg-gray-50 p-6 rounded-xl border border-gray-100">
                <div id="candidates-container">
                    <div class="mb-3"><input name="candidates[]" class="w-full px-4 py-3 rounded-lg border border-gray-200 outline-none" placeholder="Candidate 1" required></div>
                    <div class="mb-3"><input name="candidates[]" class="w-full px-4 py-3 rounded-lg border border-gray-200 outline-none" placeholder="Candidate 2" required></div>
                </div>
                <button type="button" onclick="addCandidateInput()" class="text-sm font-bold text-indigo-600 mt-2">+ Add Candidate</button>
                <button type="submit" class="w-full bg-indigo-600 text-white font-bold py-3 mt-6 rounded-lg">Launch Poll</button>
            </div>
        </div>
      </form>
    </div>

    <h3 class="text-sm font-bold text-gray-400 uppercase tracking-wider mb-4">Running Elections</h3>
    <div class="space-y-4">
      <?php if ($active_elections): while($e = $active_elections->fetch_assoc()): ?>
      <div class="bg-white rounded-xl p-5 border border-gray-200 flex items-center justify-between">
         <div>
             <div class="font-bold text-gray-900"><?php echo htmlspecialchars($e['title']); ?></div>
             <div class="text-xs text-gray-500 mt-1">Ends: <?php echo date('M j, Y', strtotime($e['ends_at'])); ?></div>
         </div>
         <form method="post" onsubmit="return confirm('Are you sure you want to delete this election?');">
             <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
             <input type="hidden" name="action" value="delete_election">
             <input type="hidden" name="id" value="<?php echo $e['id']; ?>">
             <button class="text-red-500 hover:text-red-700 text-sm font-medium px-3 py-1 bg-red-50 rounded-md">Delete</button>
         </form>
      </div>
      <?php endwhile; else: ?>
        <p class="text-gray-400">No running elections.</p>
      <?php endif; ?>
    </div>
  </div>

  <div id="auctions" class="tab-content hidden">
    <div class="bg-white rounded-2xl border border-gray-200 p-8 shadow-sm mb-8">
      <h2 class="text-xl font-bold text-gray-900 mb-6">Create New Auction</h2>
      <form method="post" enctype="multipart/form-data" class="bg-gray-50 rounded-xl p-6 border border-gray-200">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
        <input type="hidden" name="action" value="create_auction">
        <div class="flex flex-col md:flex-row gap-6">
            <div class="w-full md:w-1/3">
                <label class="block w-full h-32 border-2 border-dashed border-gray-300 rounded-xl flex items-center justify-center cursor-pointer bg-white">
                    <span class="text-sm text-gray-400">Upload Image</span>
                    <input type="file" name="image" class="hidden">
                </label>
            </div>
            <div class="w-full md:w-2/3 space-y-4">
                <input name="title" class="w-full px-4 py-3 rounded-lg border border-gray-200 outline-none" placeholder="Asset Name" required>
                <div class="grid grid-cols-2 gap-4">
                    <input type="number" name="start_price" class="w-full px-4 py-3 rounded-lg border border-gray-200" placeholder="Price ($)">
                    <input type="number" name="hours" value="24" class="w-full px-4 py-3 rounded-lg border border-gray-200" placeholder="Hours">
                </div>
                <button type="submit" class="w-full bg-gray-900 text-white font-bold py-3 rounded-lg">List Asset</button>
            </div>
        </div>
      </form>
    </div>

    <h3 class="text-sm font-bold text-gray-400 uppercase tracking-wider mb-4">Running Auctions</h3>
    <div class="space-y-4">
      <?php if ($active_auctions): while($a = $active_auctions->fetch_assoc()): ?>
      <div class="bg-white rounded-xl p-5 border border-gray-200 flex items-center justify-between">
         <div class="flex items-center gap-4">
             <?php if ($a['image_path']): ?>
               <img src="<?php echo htmlspecialchars($a['image_path']); ?>" class="w-12 h-12 object-cover rounded-lg bg-gray-100">
             <?php endif; ?>
             <div>
                 <div class="font-bold text-gray-900"><?php echo htmlspecialchars($a['title']); ?></div>
                 <div class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($a['description']); ?></div>
             </div>
         </div>
         <form method="post" onsubmit="return confirm('Are you sure you want to delete this auction?');">
             <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
             <input type="hidden" name="action" value="delete_auction">
             <input type="hidden" name="id" value="<?php echo $a['id']; ?>">
             <button class="text-red-500 hover:text-red-700 text-sm font-medium px-3 py-1 bg-red-50 rounded-md">Delete</button>
         </form>
      </div>
      <?php endwhile; else: ?>
        <p class="text-gray-400">No running auctions.</p>
      <?php endif; ?>
    </div>
  </div>

</div>
</body>
</html>