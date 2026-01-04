<?php
require_once __DIR__ . '/includes/db.php';

// 1. Ensure Admin Role Exists (ID 1)
db()->query("INSERT IGNORE INTO roles (id, name) VALUES (1, 'admin')");

// 2. Create the Admin User
$name = 'Admin';
$email = 'admin@example.com'; // System requires an email to login
$pass = 'admin123';
$hash = password_hash($pass, PASSWORD_DEFAULT);

// Check if exists to prevent duplicates
$check = q("SELECT id FROM users WHERE email = ?", [$email]);
if ($check && $check->num_rows > 0) {
    echo "<h1>Admin already exists!</h1>";
    echo "<p>Login with: <b>$email</b> / <b>$pass</b></p>";
} else {
    // Force role_id = 1 (Admin)
    $sql = "INSERT INTO users (name, email, password_hash, role_id) VALUES (?, ?, ?, 1)";
    if (q($sql, [$name, $email, $hash])) {
        echo "<h1>Success! Admin Created.</h1>";
        echo "<p>Login with: <b>$email</b> / <b>$pass</b></p>";
        echo "<p><a href='/anonymous-platform/login.php'>Go to Login</a></p>";
    } else {
        echo "Error creating admin: " . db()->error;
    }
}
?>