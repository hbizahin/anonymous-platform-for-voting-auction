<?php
require_once __DIR__ . '/includes/auth.php';
$err = '';
$msg = '';
$captcha = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) { $err = 'Invalid CSRF'; }
    elseif (!captcha_verify($_POST['captcha'] ?? '', $_POST['captcha_id'] ?? null)) { $err = 'CAPTCHA failed'; }
    else {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        if (!$name || !$email || !$password) { $err = 'All fields required'; }
        else {
            // Pre-check for existing user by email
            $exists = q('SELECT 1 FROM users WHERE email = ? LIMIT 1', [$email]);
            if ($exists && $exists->num_rows > 0) {
                $err = 'User already exists';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ok = q('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)', [$name, $email, $hash]);
                if ($ok === true) {
                    $user_id = db()->insert_id;
                    log_activity($user_id, 'register');
                    $msg = 'Registration successful. You can now login.';
                } else {
                    // Handle possible duplicate key or other DB errors
                    $errno = db()->errno ?? 0;
                    if ($errno == 1062) { // duplicate key
                        $err = 'User already exists';
                    } else {
                        $err = 'An error occurred. Please try again.';
                    }
                }
            }
        }
    }
}
$captcha = captcha_generate();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8"><title>Register</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="/anonymous-platform/assets/tailwind.css">
</head>
<body>
<div class="container">
  <h2>Register</h2>
  <?php if ($err): ?><div class="card" style="border-color:#fca5a5;"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>
  <?php if ($msg): ?><div class="card" style="border-color:#86efac;"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
  <form method="post" class="card">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
    <div class="mb-4"><label>Name</label><input class="input" type="text" name="name" required></div>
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
    <button class="btn btn-primary" type="submit">Register</button>
    <a class="btn" href="/anonymous-platform/login.php">Login</a>
  </form>
</div>
</body>
</html>