<?php
// auth.php — Handles Email/Password Sign Up, Sign In, and Google Sign-In
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$rawBody = file_get_contents('php://input');
$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$action = trim((string)($payload['action'] ?? ''));

function startUserSession(array $userRow): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$userRow['id'];
    $_SESSION['user_name'] = (string)$userRow['full_name'];
    $_SESSION['user_email'] = (string)$userRow['email'];
    $_SESSION['user_avatar'] = (string)($userRow['avatar_url'] ?? '');
    $_SESSION['user_provider'] = (string)$userRow['auth_provider'];
}

try {
    $pdo = getDb();

    // 1. EMAIL + PASSWORD SIGN UP
    if ($action === 'signup') {
        $fullName = trim((string)($payload['full_name'] ?? ''));
        $email = strtolower(trim((string)($payload['email'] ?? '')));
        $password = (string)($payload['password'] ?? '');

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['error' => 'Enter your full name and a valid email address.']);
            exit;
        }
        if (strlen($password) < 8) {
            http_response_code(400);
            echo json_encode(['error' => 'Password must be at least 8 characters long.']);
            exit;
        }

        $exists = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            http_response_code(409);
            echo json_encode(['error' => 'An account with this email already exists. Please sign in instead.']);
            exit;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $ins = $pdo->prepare('INSERT INTO users (full_name, email, password_hash, auth_provider) VALUES (?, ?, ?, ?)');
        $ins->execute([$fullName, $email, $hash, 'local']);
        $userId = (int)$pdo->lastInsertId();

        $userRow = [
            'id' => $userId,
            'full_name' => $fullName,
            'email' => $email,
            'avatar_url' => '',
            'auth_provider' => 'local',
        ];
        startUserSession($userRow);
        recordUserLogin($pdo, $userId, 'signup');

        echo json_encode(['ok' => true, 'redirect' => 'dashboard.php']);
        exit;
    }

    // 2. EMAIL + PASSWORD SIGN IN
    if ($action === 'login') {
        $email = strtolower(trim((string)($payload['email'] ?? '')));
        $password = (string)($payload['password'] ?? '');

        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || empty($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid email or password.']);
            exit;
        }

        startUserSession($user);
        recordUserLogin($pdo, (int)$user['id'], 'password');

        echo json_encode(['ok' => true, 'redirect' => 'dashboard.php']);
        exit;
    }

    // 3. LOGIN WITH GOOGLE (Verifies Google ID Token JWT)
    if ($action === 'google') {
        $credential = trim((string)($payload['credential'] ?? ''));
        if ($credential === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Missing Google credential token.']);
            exit;
        }

        $verifyUrl = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($credential);
        $ch = curl_init($verifyUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
        ]);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $claims = is_string($resp) ? json_decode($resp, true) : null;
        if ($httpCode !== 200 || !is_array($claims)) {
            http_response_code(401);
            echo json_encode(['error' => 'Google token verification failed.']);
            exit;
        }

        // Security checks: audience, issuer, expiry, and verified email
        $aud = (string)($claims['aud'] ?? '');
        $iss = (string)($claims['iss'] ?? '');
        $exp = (int)($claims['exp'] ?? 0);
        $emailVerified = (string)($claims['email_verified'] ?? '');
        $sub = (string)($claims['sub'] ?? '');
        $email = strtolower(trim((string)($claims['email'] ?? '')));
        $name = trim((string)($claims['name'] ?? 'Google User'));
        $picture = trim((string)($claims['picture'] ?? ''));

        if ($aud !== GOOGLE_CLIENT_ID) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid Google OAuth Client ID audience.']);
            exit;
        }
        if (!in_array($iss, ['accounts.google.com', 'https://accounts.google.com'], true)) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid Google token issuer.']);
            exit;
        }
        if ($exp <= time() || $emailVerified !== 'true' || $sub === '' || $email === '') {
            http_response_code(401);
            echo json_encode(['error' => 'Expired or unverified Google account token.']);
            exit;
        }

        // Look up user by permanent Google subject ID (sub) first, then email
        $stmt = $pdo->prepare('SELECT * FROM users WHERE google_sub = ? OR email = ? LIMIT 1');
        $stmt->execute([$sub, $email]);
        $user = $stmt->fetch();

        if ($user) {
            $newProvider = ($user['auth_provider'] === 'local') ? 'both' : $user['auth_provider'];
            $finalAvatar = ($picture !== '') ? $picture : (string)($user['avatar_url'] ?? '');

            $upd = $pdo->prepare('UPDATE users SET google_sub = ?, avatar_url = ?, auth_provider = ? WHERE id = ?');
            $upd->execute([$sub, $finalAvatar, $newProvider, (int)$user['id']]);

            $user['google_sub'] = $sub;
            $user['avatar_url'] = $finalAvatar;
            $user['auth_provider'] = $newProvider;
        } else {
            $ins = $pdo->prepare('INSERT INTO users (full_name, email, google_sub, avatar_url, auth_provider) VALUES (?, ?, ?, ?, ?)');
            $ins->execute([$name, $email, $sub, $picture, 'google']);
            $user = [
                'id' => (int)$pdo->lastInsertId(),
                'full_name' => $name,
                'email' => $email,
                'avatar_url' => $picture,
                'auth_provider' => 'google',
            ];
        }

        startUserSession($user);
        recordUserLogin($pdo, (int)$user['id'], 'google');

        echo json_encode(['ok' => true, 'redirect' => 'dashboard.php']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['error' => 'Unknown authentication action.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server authentication error: ' . $e->getMessage()]);
}
