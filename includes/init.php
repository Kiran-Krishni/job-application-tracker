<?php
// Loaded at the top of every page: session, database and helper functions.
date_default_timezone_set('Asia/Colombo');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

$configFile = __DIR__ . '/../config.php';
if (!file_exists($configFile)) {
    exit('Setup needed: copy config.example.php to config.php');
}
$config = require $configFile;

$db = new PDO($config['dsn'], $config['user'], $config['password'], [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

const STATUSES = ['Applied', 'Interview', 'Offer', 'Rejected'];

// Escape text before showing it on a page (prevents XSS).
function e(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

// Read a value from the page address as text.
function query(string $name): string {
    $value = $_GET[$name] ?? '';
    return is_string($value) ? $value : '';
}

// Read a form field as text.
function field(string $name): string {
    $value = $_POST[$name] ?? '';
    return is_string($value) ? $value : '';
}

// A secret token stored in each form (prevents CSRF).
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function check_csrf(): void {
    if (!hash_equals(csrf_token(), field('csrf'))) {
        http_response_code(400);
        exit('Invalid request. Go back, refresh the page and try again.');
    }
}

function redirect(string $page): void {
    header("Location: $page");
    exit;
}

// Call this on pages that only logged-in users may see.
function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        redirect('login.php');
    }
}

function log_in(int $id, string $name): void {
    session_regenerate_id(true); // prevents session fixation
    $_SESSION['user_id'] = $id;
    $_SESSION['user_name'] = $name;
}
