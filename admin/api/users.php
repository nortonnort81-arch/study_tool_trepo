<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    switch ($action) {
        case 'list':
            $search = '%' . trim($_GET['search'] ?? '') . '%';
            $stmt = $pdo->prepare(
                'SELECT id, username, email, role, status, created_at
                 FROM users
                 WHERE username LIKE ? OR email LIKE ?
                 ORDER BY created_at DESC'
            );
            $stmt->execute([$search, $search]);
            jsonSuccess(['data' => $stmt->fetchAll()]);

        case 'stats':
            $stats = [];
            $stats['total_users']    = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            $stats['active_users']   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status='active'")->fetchColumn();
            $stats['admin_users']    = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
            $stats['total_semesters'] = (int)$pdo->query('SELECT COUNT(*) FROM semesters')->fetchColumn();
            $stats['total_subjects']  = (int)$pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
            $stats['total_topics']    = (int)$pdo->query('SELECT COUNT(*) FROM topics')->fetchColumn();
            $stats['total_flashcards']= (int)$pdo->query('SELECT COUNT(*) FROM flashcards')->fetchColumn();
            $stats['total_spins']     = (int)$pdo->query('SELECT COUNT(*) FROM roulette_history')->fetchColumn();
            jsonSuccess(['data' => $stats]);

        default:
            jsonError('Invalid action');
    }
}

if ($method === 'POST') {
    requireCsrf();
    $body = jsonBody();

    switch ($action) {
        case 'suspend':
            $id = (int)($body['id'] ?? 0);
            if ($id === currentUserId()) jsonError('Cannot suspend yourself.', 403);
            $stmt = $pdo->prepare("UPDATE users SET status = 'suspended' WHERE id = ?");
            $stmt->execute([$id]);
            logActivity($pdo, currentUserId(), 'admin_suspend', "Suspended user id $id");
            jsonSuccess();

        case 'activate':
            $id = (int)($body['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?");
            $stmt->execute([$id]);
            logActivity($pdo, currentUserId(), 'admin_activate', "Activated user id $id");
            jsonSuccess();

        case 'delete':
            $id = (int)($body['id'] ?? 0);
            if ($id === currentUserId()) jsonError('Cannot delete yourself.', 403);
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$id]);
            logActivity($pdo, currentUserId(), 'admin_delete_user', "Deleted user id $id");
            jsonSuccess();

        case 'change_role':
            $id   = (int)($body['id'] ?? 0);
            $role = $body['role'] ?? '';
            if (!in_array($role, ['admin', 'user'])) jsonError('Invalid role.');
            if ($id === currentUserId()) jsonError('Cannot change your own role.', 403);
            $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->execute([$role, $id]);
            logActivity($pdo, currentUserId(), 'admin_change_role', "Changed user $id role to $role");
            jsonSuccess();

        case 'reset_password':
            $id          = (int)($body['id'] ?? 0);
            $newPassword = trim($body['new_password'] ?? '');
            if (strlen($newPassword) < 6) jsonError('Password must be at least 6 characters.');
            $hashed = password_hash($newPassword, PASSWORD_BCRYPT);
            $stmt   = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([$hashed, $id]);
            logActivity($pdo, currentUserId(), 'admin_reset_password', "Reset password for user id $id");
            jsonSuccess();

        default:
            jsonError('Invalid action');
    }
}
