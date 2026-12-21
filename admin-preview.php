<?php
// admin-preview.php — One-click "View as Client" toggle for Admins
require_once __DIR__ . '/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$user = currentUser();
if (!$user || !isAdminUser($user)) {
    http_response_code(403);
    exit('Admin access required.');
}

$mode = $_GET['mode'] ?? 'client';
if ($mode === 'admin') {
    unset($_SESSION['dg_preview_client']);
    header('Location: /admin');
    exit;
}

$_SESSION['dg_preview_client'] = true;
header('Location: /dashboard?preview=client');
exit;
