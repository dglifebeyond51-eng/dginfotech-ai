<?php
// db.php — MySQL PDO connection (IST +05:30) & persistent session helper for dginfotech.ai
date_default_timezone_set('Asia/Kolkata');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

function getDB(bool $forceReconnect = false): PDO
{
    static $pdo = null;
    if ($forceReconnect) {
        $pdo = null;
    }
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = 'localhost';
    $db   = 'u581324308_dginfotech';
    $user = 'u581324308_deepak';
    $pass = '7!eGqI$8iEX';

    $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+05:30'");
    return $pdo;
}

function currentUser(): ?array
{
    return (isset($_SESSION['user']) and is_array($_SESSION['user'])) ? $_SESSION['user'] : null;
}

function isAdminUser(?array $user): bool
{
    if (!$user) {
        return false;
    }
    return (($user['role'] ?? 'user') === 'admin');
}

function requireAdmin(): array
{
    $user = currentUser();
    if (!$user || !isAdminUser($user)) {
        header('Location: /login.php');
        exit;
    }
    return $user;
}
