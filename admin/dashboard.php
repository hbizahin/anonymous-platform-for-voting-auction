<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$err = '';$msg='';
// Create election
if (($_POST['action'] ?? '') === 'create_election' && verify_csrf($_POST['csrf'] ?? '')) {
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $starts = $_POST['starts_at'] ?? '';
    $ends = $_POST['ends_at'] ?? '';
    if ($title && $starts && $ends) {
        $ok = q('INSERT INTO elections (title, description, starts_at, ends_at, created_by) VALUES (?, ?, ?, ?, ?)', [$title, $desc, $starts, $ends, current_user()['id']]);
        if ($ok === true) { $msg = 'Election created'; log_activity(current_user()['id'], 'election_created', 'id=' . db()->insert_id); }
        else { $err = 'Failed to create election'; }
    } else $err = 'All fields required for election';
}
// Add candidate
if (($_POST['action'] ?? '') === 'add_candidate' && verify_csrf($_POST['csrf'] ?? '')) {
    $eid = (int)($_POST['election_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $man = trim($_POST['manifesto'] ?? '');
    if ($eid && $name) { $ok = q('INSERT INTO candidates (election_id, name, manifesto) VALUES (?, ?, ?)', [$eid, $name, $man]); if ($ok===true){$msg='Candidate added'; log_activity(current_user()['id'], 'candidate_added', 'election_id='.$eid);} else $err='Failed to add candidate'; } else $err='Missing fields';
}
// Close poll
if (($_POST['action'] ?? '') === 'close_election' && verify_csrf($_POST['csrf'] ?? '')) {
    $eid = (int)($_POST['election_id'] ?? 0);
    if ($eid) { q('UPDATE elections SET is_active = 0 WHERE id = ?', [$eid]); $msg='Election closed'; log_activity(current_user()['id'], 'election_closed', 'id='.$eid);} else $err='Missing election id';
}
// Create auction
if (($_POST['action'] ?? '') === 'create_auction' && verify_csrf($_POST['csrf'] ?? '')) {
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $starts = $_POST['starts_at'] ?? '';
    $ends = $_POST['ends_at'] ?? '';
    if ($title && $starts && $ends) {
        $ok = q('INSERT INTO auctions (title, description, starts_at, ends_at, created_by) VALUES (?, ?, ?, ?, ?)', [$title, $desc, $starts, $ends, current_user()['id']]);
        if ($ok === true) { $msg = 'Auction created'; log_activity(current_user()['id'], 'auction_created', 'id=' . db()->insert_id); }
        else { $err = 'Failed to create auction'; }
    } else $err = 'All fields required for auction';
}

$elections = q('SELECT * FROM elections ORDER BY created_at DESC');
$auctions = q('SELECT * FROM auctions ORDER BY created_at DESC');
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8"><title>Admin Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="/anonymous-platform/assets/tailwind.css">
</head>
<body>
<div class="container">
  <h2>Admin Dashboard</h2>
  <?php if ($err): ?><div class="card" style="border-color:#fca5a5;"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>
  <?php if ($msg): ?><div class="card" style="border-color:#86efac;"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

  <div class="grid grid-2">
    <div class="card">
      <h3>Create Election</h3>
      <form method="post">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
        <input type="hidden" name="action" value="create_election">
        <div class="mb-4"><label>Title</label><input class="input" name="title" required></div>
        <div class="mb-4"><label>Description</label><textarea class="input" name="description"></textarea></div>
        <div class="mb-4"><label>Starts At</label><input class="input" type="datetime-local" name="starts_at" required></div>
        <div class="mb-4"><label>Ends At</label><input class="input" type="datetime-local" name="ends_at" required></div>
        <button class="btn btn-primary" type="submit">Create</button>
      </form>
    </div>

    <div class="card">
      <h3>Create Auction</h3>
      <form method="post">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
        <input type="hidden" name="action" value="create_auction">
        <div class="mb-4"><label>Title</label><input class="input" name="title" required></div>
        <div class="mb-4"><label>Description</label><textarea class="input" name="description"></textarea></div>
        <div class="mb-4"><label>Starts At</label><input class="input" type="datetime-local" name="starts_at" required></div>
        <div class="mb-4"><label>Ends At</label><input class="input" type="datetime-local" name="ends_at" required></div>
        <button class="btn btn-primary" type="submit">Create</button>
      </form>
    </div>
  </div>

  <div class="grid grid-2 mt-6">
    <div class="card">
      <h3>Manage Elections</h3>
      <?php if ($elections): while($e = $elections->fetch_assoc()): ?>
        <div class="card">
          <div><strong><?php echo htmlspecialchars($e['title']); ?></strong> (<?php echo $e['is_active'] ? 'Active' : 'Closed'; ?>)</div>
          <form class="mt-2" method="post">
            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
            <input type="hidden" name="action" value="add_candidate">
            <input type="hidden" name="election_id" value="<?php echo (int)$e['id']; ?>">
            <div class="flex gap-2">
              <input class="input" placeholder="Candidate name" name="name">
              <input class="input" placeholder="Manifesto" name="manifesto">
              <button class="btn" type="submit">Add</button>
            </div>
          </form>
          <?php $c = q('SELECT * FROM candidates WHERE election_id = ?', [$e['id']]); if ($c): ?>
            <ul class="mt-2">
              <?php while($row = $c->fetch_assoc()): ?>
                <li class="text-sm">- <?php echo htmlspecialchars($row['name']); ?></li>
              <?php endwhile; ?>
            </ul>
          <?php endif; ?>
          <?php if ($e['is_active']): ?>
            <form class="mt-2" method="post">
              <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
              <input type="hidden" name="action" value="close_election">
              <input type="hidden" name="election_id" value="<?php echo (int)$e['id']; ?>">
              <button class="btn" type="submit">Close Election</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endwhile; else: ?>
        <p>No elections yet.</p>
      <?php endif; ?>
    </div>

    <div class="card">
      <h3>Manage Auctions</h3>
      <?php if ($auctions): while($a = $auctions->fetch_assoc()): ?>
        <div class="card">
          <div><strong><?php echo htmlspecialchars($a['title']); ?></strong> (<?php echo $a['is_active'] ? 'Active' : 'Closed'; ?>)</div>
        </div>
      <?php endwhile; else: ?>
        <p>No auctions yet.</p>
      <?php endif; ?>
    </div>
  </div>

  <div class="card mt-6">
    <a class="btn" href="/anonymous-platform/index.php">Back to Home</a>
  </div>
</div>
</body>
</html>