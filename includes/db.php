<?php
// Database connection using mysqli for XAMPP localhost
$DB_HOST = '127.0.0.1';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'anonymous_platform';

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
    http_response_code(500);
    die('Database connection failed: ' . $mysqli->connect_error);
}

$mysqli->set_charset('utf8mb4');

function db(): mysqli {
    global $mysqli;
    return $mysqli;
}

function q($sql, $params = [], $types = '') {
    $conn = db();
    if (!$params) return $conn->query($sql);
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log('Prepare failed: ' . $conn->error);
        return false;
    }
    if ($types === '') {
        // Infer types: i=int, d=double, s=string, b=blob
        foreach ($params as $p) {
            if (is_int($p)) $types .= 'i';
            elseif (is_float($p)) $types .= 'd';
            elseif (is_null($p)) $types .= 's';
            else $types .= 's';
        }
    }
    $stmt->bind_param($types, ...$params);
    if (!$stmt->execute()) {
        error_log('Execute failed: ' . $stmt->error);
        return false;
    }
    return $stmt->get_result() ?: true;
}

function now(): string { return date('Y-m-d H:i:s'); }
