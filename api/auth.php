<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    if ($action === 'csrf') {
        jsonSuccess(['csrf_token' => csrfToken()]);
    }

    if ($action === 'me') {
        if (!isLoggedIn()) {
            jsonError('Unauthorized', 401);
        }

        $stmt = $pdo->prepare('SELECT id, username, email, role, status FROM users WHERE id = ?');
        $stmt->execute([currentUserId()]);
        $user = $stmt->fetch();

        if (!$user || $user['status'] !== 'active') {
            session_unset();
            session_destroy();
            jsonError('Unauthorized', 401);
        }

        jsonSuccess(['data' => $user]);
    }
}

if ($method === 'POST') {
    $body = jsonBody();

    if ($action === 'login') {
        $identifier = trim($body['identifier'] ?? '');
        $password   = (string)($body['password'] ?? '');

        if (!$identifier || !$password) {
            jsonError('Username/email and password are required.');
        }

        $stmt = $pdo->prepare(
            'SELECT id, username, email, password, role, status FROM users
             WHERE username = ? OR email = ?'
        );
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            jsonError('Invalid username/email or password.', 401);
        }

        if ($user['status'] !== 'active') {
            jsonError('Your account has been suspended.', 403);
        }

        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['user_role'] = $user['role'];
        csrfToken();

        logActivity($pdo, (int)$user['id'], 'login_mobile', 'User logged in from mobile API');

        jsonSuccess([
            'csrf_token' => $_SESSION['csrf_token'],
            'user'       => [
                'id'       => (int)$user['id'],
                'username' => $user['username'],
                'email'    => $user['email'],
                'role'     => $user['role'],
                'status'   => $user['status'],
            ],
        ]);
    }

    if ($action === 'register') {
        $username  = trim($body['username'] ?? '');
        $email     = trim($body['email'] ?? '');
        $password  = (string)($body['password'] ?? '');
        $password2 = (string)($body['password2'] ?? '');

        if (!$username || !$email || !$password || !$password2) {
            jsonError('All fields are required.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonError('Invalid email address.');
        }
        if (strlen($username) < 3 || strlen($username) > 50) {
            jsonError('Username must be between 3 and 50 characters.');
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            jsonError('Username may only contain letters, numbers, and underscores.');
        }
        if (strlen($password) < 6) {
            jsonError('Password must be at least 6 characters.');
        }
        if ($password !== $password2) {
            jsonError('Passwords do not match.');
        }

        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            jsonError('Username or email is already taken.');
        }

        $countStmt = $pdo->query('SELECT COUNT(*) FROM users');
        $role      = ((int)$countStmt->fetchColumn() === 0) ? 'admin' : 'user';
        $hashed    = password_hash($password, PASSWORD_BCRYPT);

        $insert = $pdo->prepare(
            'INSERT INTO users (username, email, password, role, status) VALUES (?, ?, ?, ?, ?)'
        );
        $insert->execute([$username, $email, $hashed, $role, 'active']);
        $newId = (int)$pdo->lastInsertId();

        logActivity($pdo, $newId, 'register_mobile', 'New account registered via mobile API');

        jsonSuccess([
            'message' => 'Account created successfully.',
            'data'    => ['id' => $newId, 'username' => $username, 'email' => $email, 'role' => $role],
        ]);
    }

    if ($action === 'logout') {
        if (isLoggedIn()) {
            logActivity($pdo, currentUserId(), 'logout_mobile', 'User logged out from mobile API');
        }
        session_unset();
        session_destroy();
        jsonSuccess();
    }
}

jsonError('Invalid request', 400);
