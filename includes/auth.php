<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

function current_user() {
    if (!empty($_SESSION['user_id'])) {
        $res = q('SELECT u.id, u.name, u.email, r.name AS role FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?', [$_SESSION['user_id']]);
        if ($res && $res->num_rows === 1) return $res->fetch_assoc();
    }
    return null;
}

function require_login() {
    if (!current_user()) {
        header('Location: /anonymous-platform/login.php');
        exit;
    }
}

function require_admin() {
    $u = current_user();
    if (!$u || $u['role'] !== 'admin') {
        http_response_code(403);
        echo 'Forbidden';
        exit;
    }
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function verify_csrf($token) {
    return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function log_activity($user_id, $action, $details = null) {
    q('INSERT INTO activity_logs (user_id, action, details) VALUES (?, ?, ?)', [
        $user_id, $action, $details
    ]);
}

function captcha_generate() {
    // Image-based token captcha
    $id = bin2hex(random_bytes(8));
    // The value itself will be set by captcha.php when the image is requested.
    return [
        'id' => $id,
        'image_url' => "/anonymous-platform/captcha.php?t=$id",
        'question' => null,
    ];
}

function captcha_verify($answer, $id = null) {
    $ok = false;
    if ($id !== null && isset($_SESSION['image_captcha'][$id])) {
        $ok = strtoupper(trim((string)$answer)) === strtoupper((string)$_SESSION['image_captcha'][$id]);
        unset($_SESSION['image_captcha'][$id]);
    }
    q('INSERT INTO captcha_logs (ip_address, success) VALUES (?, ?)', [
        $_SERVER['REMOTE_ADDR'] ?? 'unknown', $ok ? 1 : 0
    ]);
    return $ok;
}
