<?php
require_once __DIR__ . '/includes/auth.php';
session_destroy();
header('Location: /anonymous-platform-for-voting-auction/index.php');
exit;