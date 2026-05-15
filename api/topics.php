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
            $subjectId = (int)($_GET['subject_id'] ?? 0);

            if ($subjectId) {
                if (!ownsRecord($pdo, 'subjects', $subjectId, $uid)) jsonError('Not found', 404);
                $stmt = $pdo->prepare(
                    'SELECT t.id, t.topic_name, t.subject_id,
                            s.subject_name, sem.semester_name
                     FROM topics t
                     JOIN subjects s   ON s.id  = t.subject_id
                     JOIN semesters sem ON sem.id = s.semester_id
                     WHERE t.user_id = ? AND t.subject_id = ?
                     ORDER BY t.id ASC'
                );
                $stmt->execute([$uid, $subjectId]);
            } else {
                $stmt = $pdo->prepare(
                    'SELECT t.id, t.topic_name, t.subject_id,
                            s.subject_name, sem.semester_name
                     FROM topics t
                     JOIN subjects s   ON s.id  = t.subject_id
                     JOIN semesters sem ON sem.id = s.semester_id
                     WHERE t.user_id = ?
                     ORDER BY sem.id DESC, s.id DESC, t.id ASC'
                );
                $stmt->execute([$uid]);
            }
            jsonSuccess(['data' => $stmt->fetchAll()]);

        default:
            jsonError('Invalid action');
    }
}

if ($method === 'POST') {
    requireCsrf();
    $body = jsonBody();

    switch ($action) {
        case 'create':
            $name      = trim($body['topic_name'] ?? '');
            $subjectId = (int)($body['subject_id'] ?? 0);
            if (!$name)      jsonError('Topic name is required.');
            if (!$subjectId) jsonError('Subject is required.');
            if (!ownsRecord($pdo, 'subjects', $subjectId, $uid)) jsonError('Invalid subject.', 403);

            $stmt = $pdo->prepare(
                'INSERT INTO topics (user_id, subject_id, topic_name) VALUES (?, ?, ?)'
            );
            $stmt->execute([$uid, $subjectId, $name]);
            logActivity($pdo, $uid, 'create_topic', "Created topic: $name");
            jsonSuccess(['id' => (int)$pdo->lastInsertId(), 'topic_name' => $name]);

        case 'update':
            $id   = (int)($body['id'] ?? 0);
            $name = trim($body['topic_name'] ?? '');
            if (!$name) jsonError('Topic name is required.');
            if (!ownsRecord($pdo, 'topics', $id, $uid)) jsonError('Not found', 404);

            $stmt = $pdo->prepare('UPDATE topics SET topic_name = ? WHERE id = ? AND user_id = ?');
            $stmt->execute([$name, $id, $uid]);
            logActivity($pdo, $uid, 'update_topic', "Updated topic id $id to: $name");
            jsonSuccess(['topic_name' => $name]);

        case 'delete':
            $id = (int)($body['id'] ?? 0);
            if (!ownsRecord($pdo, 'topics', $id, $uid)) jsonError('Not found', 404);

            $stmt = $pdo->prepare('DELETE FROM topics WHERE id = ? AND user_id = ?');
            $stmt->execute([$id, $uid]);
            logActivity($pdo, $uid, 'delete_topic', "Deleted topic id $id");
            jsonSuccess();

        default:
            jsonError('Invalid action');
    }
}
