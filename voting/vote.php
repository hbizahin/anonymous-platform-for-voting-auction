<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$u = current_user();
$election_id = (int)($_GET['election_id'] ?? $_POST['election_id'] ?? 0);

if ($election_id <= 0) { header('Location: /anonymous-platform-for-voting-auction/voting/elections.php'); exit; }
$eRes = q('SELECT * FROM elections WHERE id = ? AND is_active = 1 AND starts_at <= ? AND ends_at >= ?', [$election_id, now(), now()]);
$election = $eRes && $eRes->num_rows ? $eRes->fetch_assoc() : null;
if (!$election) { echo 'Election not found or inactive.'; exit; }

$cRes = q('SELECT * FROM candidates WHERE election_id = ?', [$election_id]);
$candidates = $cRes ? $cRes->fetch_all(MYSQLI_ASSOC) : [];

$err = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) { $err = 'Invalid CSRF'; }
    else {
        $candidate_id = (int)($_POST['candidate_id'] ?? 0);
        
        // 1. ANONYMITY CHECK: Check voter_history
        $chk = q('SELECT id FROM voter_history WHERE election_id = ? AND user_id = ?', [$election_id, $u['id']]);
        
        if ($chk && $chk->num_rows > 0) {
            $err = 'You have already voted in this election.';
        } else {
            db()->begin_transaction();
            try {
                // 2. Insert ANONYMOUS vote (No user_id)
                $ok1 = q('INSERT INTO votes (election_id, candidate_id) VALUES (?, ?)', [$election_id, $candidate_id]);
                
                // 3. Mark user as voted in history
                $ok2 = q('INSERT INTO voter_history (user_id, election_id) VALUES (?, ?)', [$u['id'], $election_id]);

                if ($ok1 && $ok2) {
                    // Removed vote_receipts insert since table was deleted
                    log_activity($u['id'], 'vote_cast', 'election_id=' . $election_id);
                    db()->commit();
                    $success = true;
                } else {
                    throw new Exception("Database insert failed");
                }
            } catch (Exception $ex) {
                db()->rollback();
                $err = 'Failed to submit vote. Please try again.';
            }
        }
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8"><title>Cast Vote</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans min-h-screen flex items-center justify-center p-6">

  <div class="w-full max-w-2xl">
    
    <?php if ($success): ?>
      <div class="bg-white rounded-3xl p-10 text-center shadow-lg border border-gray-100">
        <div class="w-24 h-24 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto mb-6">
           <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a9 9 0 1 0 9 9"/><path d="M9 12l2 2 4-4"/></svg>
        </div>
        <h2 class="text-4xl font-bold text-gray-900 mb-4">Congratulations!</h2>
        <p class="text-lg text-gray-500 mb-8">Your anonymous vote has been securely recorded.</p>
        <div>
            <a href="/anonymous-platform-for-voting-auction/index.php" class="inline-block px-8 py-4 bg-gray-900 text-white font-bold rounded-xl hover:bg-gray-800 transition-colors shadow-lg shadow-gray-200">
                Return to Home
            </a>
        </div>
      </div>

    <?php else: ?>
      
      <div class="bg-white rounded-3xl p-8 shadow-sm border border-gray-200">
        <div class="mb-8 border-b border-gray-100 pb-6">
            <a href="/anonymous-platform-for-voting-auction/voting/elections.php" class="text-sm text-gray-400 hover:text-gray-600 mb-4 block">← Cancel</a>
            <h1 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($election['title']); ?></h1>
            <p class="text-gray-500 mt-2 text-sm"><?php echo nl2br(htmlspecialchars($election['description'])); ?></p>
        </div>

        <?php if ($err): ?>
            <div class="bg-red-50 text-red-600 p-4 rounded-xl mb-6 border border-red-100 flex items-center gap-2">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>
                <?php echo htmlspecialchars($err); ?>
            </div>
        <?php endif; ?>

        <form method="post">
          <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
          <input type="hidden" name="election_id" value="<?php echo (int)$election_id; ?>">
          
          <div class="space-y-3 mb-8">
            <?php foreach ($candidates as $c): ?>
              <label class="block relative cursor-pointer group select-none">
                <input type="radio" name="candidate_id" value="<?php echo (int)$c['id']; ?>" class="peer sr-only" required>
                <div class="p-5 rounded-xl border-2 border-gray-200 hover:border-indigo-300 peer-checked:bg-indigo-900 peer-checked:border-indigo-900 peer-checked:text-white peer-checked:shadow-md transition-all duration-200">
                  <div class="flex items-center justify-between">
                      <div class="font-bold text-lg"><?php echo htmlspecialchars($c['name']); ?></div>
                      <svg class="w-6 h-6 opacity-0 peer-checked:opacity-100 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                      </svg>
                  </div>
                  <?php if ($c['manifesto']): ?>
                    <div class="text-sm opacity-80 mt-1 font-medium"><?php echo htmlspecialchars($c['manifesto']); ?></div>
                  <?php endif; ?>
                </div>
              </label>
            <?php endforeach; ?>
          </div>

          <button type="submit" class="w-full py-4 bg-indigo-600 text-white font-bold rounded-xl hover:bg-indigo-700 shadow-lg shadow-indigo-200 transition-all active:scale-[0.99]">
            Confirm Vote
          </button>
        </form>
      </div>
    <?php endif; ?>

  </div>
</body>
</html>