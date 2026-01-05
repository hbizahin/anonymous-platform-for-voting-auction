<?php
require_once __DIR__ . '/includes/auth.php';
$err = '';
$captcha = captcha_generate();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) { $err = 'Invalid CSRF'; }
    elseif (!captcha_verify($_POST['captcha'] ?? '', $_POST['captcha_id'] ?? null)) { $err = 'CAPTCHA failed'; }
    else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $res = q('SELECT id, password_hash FROM users WHERE email = ?', [$email]);
        if ($res && $res->num_rows === 1) {
            $row = $res->fetch_assoc();
            if (password_verify($password, $row['password_hash'])) {
                $_SESSION['user_id'] = (int)$row['id'];
                log_activity($_SESSION['user_id'], 'login');
                header('Location: /anonymous-platform-for-voting-auction/index.php');
                exit;
            }
        }
        $err = 'Invalid credentials';
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8"><title>Login</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="/anonymous-platform-for-voting-auction/assets/tailwind.css">
</head>
<body>
<div class="container">
  <h2>Login</h2>
  <?php if ($err): ?><div class="card" style="border-color:#fca5a5;"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>
  <form method="post" class="card">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
    <div class="mb-4"><label>Email</label><input class="input" type="email" name="email" required></div>
    <div class="mb-4"><label>Password</label><input class="input" type="password" name="password" required></div>
    <div class="mb-4">
      <label>CAPTCHA</label>
      <div style="display:flex;align-items:center;gap:12px;">
        <img src="<?php echo htmlspecialchars($captcha['image_url']); ?>" alt="captcha" width="140" height="40" style="border:1px solid #e5e7eb;border-radius:6px;" onClick="this.src='<?php echo htmlspecialchars($captcha['image_url']); ?>&r='+Math.random()" title="Click to refresh"/>
        <input class="input" type="text" name="captcha" placeholder="Enter the text" required>
      </div>
      <input type="hidden" name="captcha_id" value="<?php echo htmlspecialchars($captcha['id']); ?>">
    </div>
    <button class="btn btn-primary" type="submit">Login</button>
    <a class="btn" href="/anonymous-platform-for-voting-auction/register.php">Register</a>
  </form>
</div>
</body>
</html>