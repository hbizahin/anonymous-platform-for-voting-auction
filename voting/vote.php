<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$u = current_user();
$election_id = (int)($_GET['election_id'] ?? $_POST['election_id'] ?? 0);
if ($election_id <= 0) { header('Location: /anonymous-platform/voting/elections.php'); exit; }

$eRes = q('SELECT * FROM elections WHERE id = ? AND is_active = 1 AND starts_at <= ? AND ends_at >= ?', [$election_id, now(), now()]);
$election = $eRes && $eRes->num_rows ? $eRes->fetch_assoc() : null;
if (!$election) { echo 'Election not found or inactive.'; exit; }

$cRes = q('SELECT * FROM candidates WHERE election_id = ?', [$election_id]);
$candidates = $cRes ? $cRes->fetch_all(MYSQLI_ASSOC) : [];

$err = '';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) { $err = 'Invalid CSRF'; }
    else {
        $candidate_id = (int)($_POST['candidate_id'] ?? 0);
        // Check not already voted
        $chk = q('SELECT id FROM votes WHERE election_id = ? AND user_id = ?', [$election_id, $u['id']]);
        if ($chk && $chk->num_rows) {
            $err = 'You have already voted in this election.';
        } else {
            // Insert vote
            $ok = q('INSERT INTO votes (election_id, candidate_id, user_id) VALUES (?, ?, ?)', [$election_id, $candidate_id, $u['id']]);
            if ($ok === true) {
                $vote_id = db()->insert_id;
                // Generate receipt
                $receipt = substr(strtoupper(bin2hex(random_bytes(6))), 0, 12);
                q('INSERT INTO vote_receipts (vote_id, receipt_code) VALUES (?, ?)', [$vote_id, $receipt]);
                log_activity($u['id'], 'vote_cast', 'election_id=' . $election_id);
                $msg = 'Vote submitted. Receipt: ' . $receipt;
            } else {
                $err = 'Failed to submit vote. Possibly duplicate.';
            }
        }
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8"><title>Vote</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="/anonymous-platform/assets/tailwind.css">
</head>
<body>
<div class="container">
  <h2>Vote: <?php echo htmlspecialchars($election['title']); ?></h2>
  <?php if ($err): ?><div class="card" style="border-color:#fca5a5;"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>
  <?php if ($msg): ?><div class="card" style="border-color:#86efac;"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
  <?php if (!$msg): ?>
  <form method="post" class="card">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
    <input type="hidden" name="election_id" value="<?php echo (int)$election_id; ?>">
    <?php foreach ($candidates as $c): ?>
      <div class="mb-4">
        <label><input type="radio" name="candidate_id" value="<?php echo (int)$c['id']; ?>" required> <?php echo htmlspecialchars($c['name']); ?></label>
        <?php if ($c['manifesto']): ?><div class="text-sm"><?php echo nl2br(htmlspecialchars($c['manifesto'])); ?></div><?php endif; ?>
      </div>
    <?php endforeach; ?>
    <button class="btn btn-primary" type="submit">Submit Vote</button>
  </form>
  <?php endif; ?>
</div>
</body>
</html>