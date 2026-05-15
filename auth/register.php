<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username  = trim($_POST['username']  ?? '');
    $email     = trim($_POST['email']     ?? '');
    $password  = $_POST['password']  ?? '';
    $password2 = $_POST['password2'] ?? '';

    if (!$username || !$email || !$password || !$password2) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $error = 'Username must be between 3 and 50 characters.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $error = 'Username may only contain letters, numbers, and underscores.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $password2) {
        $error = 'Passwords do not match.';
    } else {
        // Check for duplicates
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $error = 'Username or email is already taken.';
        } else {
            // First user becomes admin
            $countStmt = $pdo->query('SELECT COUNT(*) FROM users');
            $role      = ($countStmt->fetchColumn() == 0) ? 'admin' : 'user';

            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $insert = $pdo->prepare(
                'INSERT INTO users (username, email, password, role, status) VALUES (?, ?, ?, ?, ?)'
            );
            $insert->execute([$username, $email, $hashed, $role, 'active']);
            $newId = (int)$pdo->lastInsertId();

            logActivity($pdo, $newId, 'register', 'New account registered');

            $success = 'Account created successfully' .
                ($role === 'admin' ? ' (Admin)' : '') .
                '. You can now log in.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register &mdash; <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <a href="<?= BASE_URL ?>/" class="auth-logo">
            <span class="logo-icon">&#9654;</span>
            <span class="logo-text"><?= APP_NAME ?></span>
        </a>
        <h2 class="auth-title">Create an account</h2>
        <p class="auth-subtitle">Start your study journey today</p>

        <?php if ($error):   ?><div class="alert alert-danger" ><?= h($error)   ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>

        <?php if (!$success): ?>
        <form method="post" action="">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <input class="form-control" type="text" id="username" name="username"
                       value="<?= h($_POST['username'] ?? '') ?>"
                       placeholder="e.g. john_doe" required autofocus>
                <span class="form-hint">Letters, numbers, and underscores only.</span>
            </div>
            <div class="form-group">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" type="email" id="email" name="email"
                       value="<?= h($_POST['email'] ?? '') ?>"
                       placeholder="you@example.com" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" type="password" id="password" name="password"
                       placeholder="At least 6 characters" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="password2">Confirm Password</label>
                <input class="form-control" type="password" id="password2" name="password2"
                       placeholder="Repeat your password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center; padding:11px;">
                Create Account
            </button>
        </form>
        <?php endif; ?>

        <div class="auth-footer">
            Already have an account? <a href="<?= BASE_URL ?>/auth/login.php">Sign in</a>
        </div>
    </div>
</div>
<script>
(function() {
    const saved = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-theme', saved);
})();
</script>
</body>
</html>
