<?php
// php/auth.php  — Register / Login / Logout
// Users table columns: id, username, email, password_hash, created_at

// Must be FIRST: suppress PHP notices/warnings from polluting JSON
ini_set('display_errors', '0');
error_reporting(0);

// Catch fatal errors too
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        if (!headers_sent()) header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Server error: ' . $err['message']]);
    }
});

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$db     = get_db();

function ok(array $d = []): void  { echo json_encode(['success' => true]  + $d); exit; }
function err(string $m, int $c = 400): void {
    http_response_code($c);
    echo json_encode(['success' => false, 'message' => $m]);
    exit;
}

switch ($action) {

    /* ── REGISTER ── */
    case 'register':
        if ($method !== 'POST') err('Method not allowed.', 405);
        $b        = json_decode(file_get_contents('php://input'), true) ?? [];
        $username = trim($b['username'] ?? '');
        $email    = trim($b['email']    ?? '');
        $password = $b['password'] ?? '';
        $confirm  = $b['confirm']  ?? '';

        if (!$username || !$email || !$password) err('All fields are required.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) err('Invalid email address.');
        if (strlen($password) < 8) err('Password must be at least 8 characters.');
        if ($password !== $confirm) err('Passwords do not match.');

        $chk = $db->prepare('SELECT id FROM users WHERE username=:u OR email=:e LIMIT 1');
        $chk->execute([':u' => $username, ':e' => $email]);
        if ($chk->fetch()) err('Username or email already registered.');

        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $ins  = $db->prepare('INSERT INTO users (username, email, password_hash) VALUES (:u,:e,:p)');
        $ins->execute([':u' => $username, ':e' => $email, ':p' => $hash]);

        $user = ['id' => (int)$db->lastInsertId(), 'username' => $username, 'email' => $email];
        login_user($user);
        ok(['user' => $user, 'redirect' => '../index.php']);

    /* ── LOGIN ── */
    case 'login':
        if ($method !== 'POST') err('Method not allowed.', 405);
        $b        = json_decode(file_get_contents('php://input'), true) ?? [];
        $login    = trim($b['login']    ?? '');
        $password = $b['password'] ?? '';

        if (!$login || !$password) err('Credentials are required.');

        $stmt = $db->prepare('SELECT * FROM users WHERE username=:l1 OR email=:l2 LIMIT 1');
$stmt->execute([':l1' => $login, ':l2' => $login]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash']))
            err('Invalid username/email or password.', 401);

        login_user($user);
        ok([
            'user'     => ['id' => $user['id'], 'username' => $user['username'], 'email' => $user['email']],
            'redirect' => '../index.php'
        ]);
    /* ── LOGOUT ── */
    case 'logout':
        logout_user();
        ok(['redirect' => '../login.php']);

    /* ── ME ── */
    case 'me':
        if (!is_logged_in()) err('Not authenticated.', 401);
        ok(['user' => current_user()]);

    default:
        err('Unknown action.', 400);
}
