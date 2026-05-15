<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($identifier && $password) {
        $stmt = $pdo->prepare(
            'SELECT id, username, email, password, role, status FROM users
             WHERE username = ? OR email = ?'
        );
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'suspended') {
                $error = 'Your account has been suspended. Please contact an administrator.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['user_role'] = $user['role'];

                logActivity($pdo, $user['id'], 'login', 'User logged in');

                header('Location: ' . BASE_URL . '/pages/dashboard.php');
                exit;
            }
        } else {
            $error = 'Invalid username/email or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}

$suspended = ($_GET['error'] ?? '') === 'suspended' ? 'Your account has been suspended.' : '';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login &mdash; <?= APP_NAME ?></title>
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
        <h2 class="auth-title">Welcome back</h2>
        <p class="auth-subtitle">Sign in to continue studying</p>

        <?php if ($error || $suspended): ?>
            <div class="alert alert-danger"><?= h($error ?: $suspended) ?></div>
        <?php endif; ?>

        <form method="post" action="">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <div class="form-group">
                <label class="form-label" for="identifier">Username or Email</label>
                <input class="form-control" type="text" id="identifier" name="identifier"
                       value="<?= h($_POST['identifier'] ?? '') ?>"
                       placeholder="Enter username or email" required autofocus>
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" type="password" id="password" name="password"
                       placeholder="Enter your password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center; padding:11px;">
                Sign In
            </button>
        </form>

        <div class="auth-footer">
            Don't have an account? <a href="<?= BASE_URL ?>/auth/register.php">Register here</a>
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
