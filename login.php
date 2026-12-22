<?php
// login.php — Sign In & Sign Up page (Email/Password + Google Identity Services) with Role & Admin Support
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/activity-logger.php';

if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

$existingUser = currentUser();
if ($existingUser) {
    header('Location: ' . (isAdminUser($existingUser) ? '/admin' : '/dashboard'));
    exit;
}

$mode = (strtolower(trim((string)($_GET['mode'] ?? 'signin'))) === 'signup') ? 'signup' : 'signin';
$nextParam = trim((string)($_GET['next'] ?? $_POST['next'] ?? ''));
if ($nextParam !== '' && str_starts_with($nextParam, '/') && !str_starts_with($nextParam, '//')) {
    $_SESSION['dg_login_next'] = $nextParam;
}
$errorMsg = '';
$fullName = '';
$email = '';

// Primary admin email(s) that automatically receive admin role on login
$primaryAdminEmails = [
    'deepak@dginfotech.ai',
    'deepakghule@gmail.com',
];

$googleClientId = defined('GOOGLE_CLIENT_ID') ? trim((string)GOOGLE_CLIENT_ID) : '';
$hasGoogleOAuth = ($googleClientId !== '' and strpos($googleClientId, 'REPLACE_WITH') === false);

try {
    $pdo = getDB();
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL DEFAULT '',
            google_sub VARCHAR(120) NULL,
            avatar_url VARCHAR(500) NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'user',
            last_login_at TIMESTAMP NULL DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Ensure role & last_login_at columns exist on older users tables
    $userCols = [];
    foreach ($pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_ASSOC) as $c) {
        $userCols[$c['Field']] = true;
    }
    if (!isset($userCols['role'])) {
        $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'user' AFTER avatar_url");
    }
    if (!isset($userCols['last_login_at'])) {
        $pdo->exec("ALTER TABLE users ADD COLUMN last_login_at TIMESTAMP NULL DEFAULT NULL AFTER role");
    }
} catch (Throwable $e) {
    $errorMsg = 'Database connection error: ' . $e->getMessage();
}

function finalizeLoginSession(PDO $pdo, array $row, array $primaryAdminEmails, string $loginMethod): void
{
    $userId = (int)$row['id'];
    $emailLower = strtolower(trim((string)$row['email']));
    $role = (string)($row['role'] ?? 'user');

    // Auto-promote primary admin email if not already admin
    if ($role !== 'admin' and in_array($emailLower, $primaryAdminEmails, true)) {
        $role = 'admin';
        $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$userId]);
    }

    $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$userId]);

    $_SESSION['user'] = [
        'id'        => $userId,
        'full_name' => (string)$row['full_name'],
        'email'     => (string)$row['email'],
        'role'      => $role,
    ];

    if (function_exists('logUserActivity')) {
        logUserActivity($loginMethod, '/login', 'Signed in (' . $role . ')', $_SESSION['user']);
    }

    $targetNext = $_SESSION['dg_login_next'] ?? '';
    unset($_SESSION['dg_login_next']);
    if ($targetNext !== '' && str_starts_with($targetNext, '/')) {
        header('Location: ' . $targetNext);
    } else {
        header('Location: ' . ($role === 'admin' ? '/admin' : '/dashboard'));
    }
    exit;
}

// Handle Google Identity Services credential POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' and isset($_POST['credential']) and $errorMsg === '') {
    $jwt = trim((string)$_POST['credential']);
    $parts = explode('.', $jwt);
    if (count($parts) === 3) {
        $payloadJson = base64_decode(strtr($parts[1], '-_', '+/'));
        $payload = is_string($payloadJson) ? json_decode($payloadJson, true) : null;
        $gEmail = strtolower(trim((string)($payload['email'] ?? '')));
        $gName  = trim((string)($payload['name'] ?? 'Creator'));
        $gSub   = trim((string)($payload['sub'] ?? ''));
        $gPic   = trim((string)($payload['picture'] ?? ''));
        $gAud   = trim((string)($payload['aud'] ?? ''));

        if ($gEmail !== '' and (!$hasGoogleOAuth or $gAud === $googleClientId)) {
            $stmt = $pdo->prepare('SELECT id, full_name, email, role FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$gEmail]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                finalizeLoginSession($pdo, $existing, $primaryAdminEmails, 'login_google');
            } else {
                $initialRole = in_array($gEmail, $primaryAdminEmails, true) ? 'admin' : 'user';
                $ins = $pdo->prepare('INSERT INTO users (full_name, email, google_sub, avatar_url, role) VALUES (?, ?, ?, ?, ?)');
                $ins->execute([$gName, $gEmail, $gSub, $gPic, $initialRole]);
                $newRow = [
                    'id'        => (int)$pdo->lastInsertId(),
                    'full_name' => $gName,
                    'email'     => $gEmail,
                    'role'      => $initialRole,
                ];
                finalizeLoginSession($pdo, $newRow, $primaryAdminEmails, 'signup_google');
            }
        } else {
            $errorMsg = 'Google sign-in verification failed. Please try again.';
        }
    }
}

// Handle Email / Password Form POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' and isset($_POST['auth_action']) and $errorMsg === '') {
    $action   = ($_POST['auth_action'] === 'signup') ? 'signup' : 'signin';
    $mode     = $action;
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $email    = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' or $password === '') {
        $errorMsg = 'Please enter both your email address and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = 'Please enter a valid email address.';
    } elseif ($action === 'signup') {
        if ($fullName === '') {
            $errorMsg = 'Please enter your full name to create an account.';
        } elseif (strlen($password) < 6) {
            $errorMsg = 'Please choose a password of at least 6 characters.';
        } else {
            $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $check->execute([$email]);
            if ($check->fetch()) {
                $errorMsg = 'An account with this email already exists. Please Sign In instead.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $initialRole = in_array($email, $primaryAdminEmails, true) ? 'admin' : 'user';
                $ins = $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)');
                $ins->execute([$fullName, $email, $hash, $initialRole]);
                $newRow = [
                    'id'        => (int)$pdo->lastInsertId(),
                    'full_name' => $fullName,
                    'email'     => $email,
                    'role'      => $initialRole,
                ];
                finalizeLoginSession($pdo, $newRow, $primaryAdminEmails, 'signup_email');
            }
        }
    } else {
        $stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row or $row['password_hash'] === '' or !password_verify($password, (string)$row['password_hash'])) {
            $errorMsg = 'Invalid email or password. If you signed up with Google, use Google Sign-In below.';
        } else {
            finalizeLoginSession($pdo, $row, $primaryAdminEmails, 'login_email');
        }
    }
}

$pageTitle = ($mode === 'signup' ? 'Create Free Account' : 'Sign In') . ' | dginfotech.ai';
require_once __DIR__ . '/header.php';
?>

<section class="max-w-md mx-auto px-4 sm:px-6 pt-12 pb-16">
  <div class="rounded-3xl bg-slate-900/90 border border-slate-800 p-6 sm:p-8 shadow-2xl">
    <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-slate-950 border border-slate-800 mb-6">
      <a href="/login" class="text-center py-2 rounded-lg text-xs sm:text-sm font-bold transition <?= $mode === 'signin' ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white' ?>">
        Sign In
      </a>
      <a href="/login?mode=signup" class="text-center py-2 rounded-lg text-xs sm:text-sm font-bold transition <?= $mode === 'signup' ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white' ?>">
        Sign Up
      </a>
    </div>

    <h1 class="text-2xl font-extrabold text-white">
      <?= $mode === 'signup' ? 'Create your free account' : 'Welcome back' ?>
    </h1>
    <p class="text-xs sm:text-sm text-slate-400 mt-1">
      <?= $mode === 'signup' ? 'Save YouTube channel audits, track RPM estimates, and access your creator dashboard.' : 'Sign in to access your saved channel audits and dashboard.' ?>
    </p>

    <?php if ($errorMsg !== ''): ?>
      <div class="mt-4 rounded-xl bg-rose-500/15 border border-rose-500/40 px-4 py-3 text-xs sm:text-sm text-rose-300">
        <?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>

    <?php if ($hasGoogleOAuth): ?>
      <div class="mt-5">
        <div id="g_id_onload"
             data-client_id="<?= htmlspecialchars($googleClientId, ENT_QUOTES, 'UTF-8') ?>"
             data-login_uri="https://dginfotech.ai/login"
             data-auto_prompt="false">
        </div>
        <div class="g_id_signin"
             data-type="standard"
             data-size="large"
             data-theme="filled_black"
             data-text="<?= $mode === 'signup' ? 'signup_with' : 'signin_with' ?>"
             data-shape="pill"
             data-width="340">
        </div>
      </div>

      <div class="relative my-5 flex items-center justify-center">
        <span class="border-t border-slate-800 w-full"></span>
        <span class="px-3 text-[11px] uppercase tracking-wider text-slate-500 bg-slate-900">or</span>
        <span class="border-t border-slate-800 w-full"></span>
      </div>
    <?php endif; ?>

    <form method="POST" action="/login<?= $mode === 'signup' ? '?mode=signup' : '' ?>" class="mt-5 space-y-4">
      <input type="hidden" name="auth_action" value="<?= $mode ?>">

      <?php if ($mode === 'signup'): ?>
        <div>
          <label for="auth-name" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Full Name</label>
          <input type="text" id="auth-name" name="full_name" value="<?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>" required placeholder="e.g. Deepak Ghule" class="w-full rounded-xl bg-slate-950 border border-slate-700/80 px-4 py-3 text-sm text-white placeholder-slate-500 outline-none focus:border-indigo-500">
        </div>
      <?php endif; ?>

      <div>
        <label for="auth-email" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Email Address</label>
        <input type="email" id="auth-email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required placeholder="you@example.com" class="w-full rounded-xl bg-slate-950 border border-slate-700/80 px-4 py-3 text-sm text-white placeholder-slate-500 outline-none focus:border-indigo-500">
      </div>

      <div>
        <label for="auth-password" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Password</label>
        <input type="password" id="auth-password" name="password" required minlength="6" placeholder="••••••••" class="w-full rounded-xl bg-slate-950 border border-slate-700/80 px-4 py-3 text-sm text-white placeholder-slate-500 outline-none focus:border-indigo-500">
      </div>

      <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white font-bold text-sm shadow-lg shadow-indigo-600/25 transition">
        <?= $mode === 'signup' ? 'Create Free Account' : 'Sign In' ?>
      </button>
    </form>
  </div>
</section>

<?php if ($hasGoogleOAuth): ?>
  <script src="https://accounts.google.com/gsi/client" async defer></script>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
