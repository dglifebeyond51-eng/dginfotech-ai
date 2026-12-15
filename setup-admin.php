<?php
// setup-admin.php — Run ONCE to create/promote the admin user, then delete this file!
require_once __DIR__ . '/activity-logger.php';

// Change these credentials before running, or log in with them and update later
$adminName     = 'Deepak Ghule (Admin)';
$adminEmail    = 'admin@dginfotech.ai';
$adminPassword = 'ChangeMe@2026!';

$pdo = getDB();
ensureAdminSchema($pdo);

$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$adminEmail]);
$existingId = $stmt->fetchColumn();

$hash = password_hash($adminPassword, PASSWORD_DEFAULT);

if ($existingId) {
    $upd = $pdo->prepare("UPDATE users SET full_name = ?, password_hash = ?, role = 'admin' WHERE id = ?");
    $upd->execute([$adminName, $hash, (int)$existingId]);
    $status = "Updated existing account ({$adminEmail}) to ADMIN role.";
} else {
    $ins = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, 'admin')");
    $ins->execute([$adminName, $adminEmail, $hash]);
    $status = "Created new ADMIN user ({$adminEmail}).";
}

header('Content-Type: text/plain; charset=UTF-8');
echo "SUCCESS: {$status}\n";
echo "Admin Login URL: https://dginfotech.ai/login\n";
echo "Admin Email: {$adminEmail}\n";
echo "Admin Password: {$adminPassword}\n\n";
echo "IMPORTANT: Delete setup-admin.php from public_html right now!";
