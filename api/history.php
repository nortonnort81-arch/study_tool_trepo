<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$uid    = currentUserId();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET' && $action === 'list') {
    $limit  = min((int)($_GET['limit'] ?? 50), 200);
    $offset = max((int)($_GET['offset'] ?? 0), 0);

    $stmt = $pdo->prepare(
        'SELECT id, semester_name, subject_name, topic_name, selected_at
         FROM roulette_history
         WHERE user_id = ?
         ORDER BY selected_at DESC
         LIMIT ? OFFSET ?'
    );
    $stmt->execute([$uid, $limit, $offset]);
    $rows = $stmt->fetchAll();

    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM roulette_history WHERE user_id = ?');
    $countStmt->execute([$uid]);

    jsonSuccess(['data' => $rows, 'total' => (int)$countStmt->fetchColumn()]);
}

if ($method === 'POST') {
    requireCsrf();
    $body = jsonBody();

    if ($action === 'clear') {
        $stmt = $pdo->prepare('DELETE FROM roulette_history WHERE user_id = ?');
        $stmt->execute([$uid]);
        logActivity($pdo, $uid, 'clear_history', 'Cleared roulette history');
        jsonSuccess();
    }

    if ($action === 'delete') {
        $id = (int)($body['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM roulette_history WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $uid]);
        jsonSuccess();
    }
}

jsonError('Invalid request', 400);
