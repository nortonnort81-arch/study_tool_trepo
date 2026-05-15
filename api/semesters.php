<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$uid    = currentUserId();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    switch ($action) {
        case 'list':
            $stmt = $pdo->prepare(
                'SELECT s.id, s.semester_name,
                        COUNT(DISTINCT sub.id) AS subject_count
                 FROM semesters s
                 LEFT JOIN subjects sub ON sub.semester_id = s.id AND sub.user_id = ?
                 WHERE s.user_id = ?
                 GROUP BY s.id
                 ORDER BY s.id DESC'
            );
            $stmt->execute([$uid, $uid]);
            jsonSuccess(['data' => $stmt->fetchAll()]);

        case 'get':
            $id = (int)($_GET['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT id, semester_name FROM semesters WHERE id = ? AND user_id = ?');
            $stmt->execute([$id, $uid]);
            $row = $stmt->fetch();
            $row ? jsonSuccess(['data' => $row]) : jsonError('Not found', 404);

        default:
            jsonError('Invalid action');
    }
}

if ($method === 'POST') {
    requireCsrf();
    $body = jsonBody();

    switch ($action) {
        case 'create':
            $name = trim($body['semester_name'] ?? '');
            if (!$name) jsonError('Semester name is required.');
            if (strlen($name) > 255) jsonError('Name too long.');

            $stmt = $pdo->prepare('INSERT INTO semesters (user_id, semester_name) VALUES (?, ?)');
            $stmt->execute([$uid, $name]);
            logActivity($pdo, $uid, 'create_semester', "Created semester: $name");
            jsonSuccess(['id' => (int)$pdo->lastInsertId(), 'semester_name' => $name]);

        case 'update':
            $id   = (int)($body['id'] ?? 0);
            $name = trim($body['semester_name'] ?? '');
            if (!$name) jsonError('Semester name is required.');
            if (!ownsRecord($pdo, 'semesters', $id, $uid)) jsonError('Not found', 404);

            $stmt = $pdo->prepare('UPDATE semesters SET semester_name = ? WHERE id = ? AND user_id = ?');
            $stmt->execute([$name, $id, $uid]);
            logActivity($pdo, $uid, 'update_semester', "Updated semester id $id to: $name");
            jsonSuccess(['semester_name' => $name]);

        case 'delete':
            $id = (int)($body['id'] ?? 0);
            if (!ownsRecord($pdo, 'semesters', $id, $uid)) jsonError('Not found', 404);

            $stmt = $pdo->prepare('DELETE FROM semesters WHERE id = ? AND user_id = ?');
            $stmt->execute([$id, $uid]);
            logActivity($pdo, $uid, 'delete_semester', "Deleted semester id $id");
            jsonSuccess();

        default:
            jsonError('Invalid action');
    }
}
