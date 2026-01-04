<?php
require_once __DIR__ . '/includes/auth.php';
session_destroy();
header('Location: /anonymous-platform/index.php');
exit;
