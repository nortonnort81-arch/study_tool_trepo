<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (isLoggedIn()) {
    logActivity($pdo, currentUserId(), 'logout', 'User logged out');
    session_unset();
    session_destroy();
}

header('Location: ' . BASE_URL . '/auth/login.php');
exit;
