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
            $semId = (int)($_GET['semester_id'] ?? 0);
            if ($semId) {
                $stmt = $pdo->prepare(
                    'SELECT s.id, s.subject_name, s.semester_id,
                            COUNT(DISTINCT t.id)  AS topic_count,
                            COUNT(DISTINCT f.id)  AS flashcard_count
                     FROM subjects s
                     LEFT JOIN topics t     ON t.subject_id = s.id
                     LEFT JOIN flashcards f ON f.subject_id = s.id
                     WHERE s.user_id = ? AND s.semester_id = ?
                     GROUP BY s.id
                     ORDER BY s.id DESC'
                );
                $stmt->execute([$uid, $semId]);
            } else {
                $stmt = $pdo->prepare(
                    'SELECT s.id, s.subject_name, s.semester_id,
                            sem.semester_name,
                            COUNT(DISTINCT t.id)  AS topic_count,
                            COUNT(DISTINCT f.id)  AS flashcard_count
                     FROM subjects s
                     JOIN semesters sem ON sem.id = s.semester_id
                     LEFT JOIN topics t     ON t.subject_id = s.id
                     LEFT JOIN flashcards f ON f.subject_id = s.id
                     WHERE s.user_id = ?
                     GROUP BY s.id
                     ORDER BY s.id DESC'
                );
                $stmt->execute([$uid]);
            }
            jsonSuccess(['data' => $stmt->fetchAll()]);

        case 'get':
            $id = (int)($_GET['id'] ?? 0);
            $stmt = $pdo->prepare(
                'SELECT s.id, s.subject_name, s.semester_id, sem.semester_name
                 FROM subjects s
                 JOIN semesters sem ON sem.id = s.semester_id
                 WHERE s.id = ? AND s.user_id = ?'
            );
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
            $name  = trim($body['subject_name'] ?? '');
            $semId = (int)($body['semester_id'] ?? 0);
            if (!$name)  jsonError('Subject name is required.');
            if (!$semId) jsonError('Semester is required.');
            if (!ownsRecord($pdo, 'semesters', $semId, $uid)) jsonError('Invalid semester.', 403);

            $stmt = $pdo->prepare(
                'INSERT INTO subjects (user_id, semester_id, subject_name) VALUES (?, ?, ?)'
            );
            $stmt->execute([$uid, $semId, $name]);
            logActivity($pdo, $uid, 'create_subject', "Created subject: $name");
            jsonSuccess(['id' => (int)$pdo->lastInsertId(), 'subject_name' => $name]);

        case 'update':
            $id   = (int)($body['id'] ?? 0);
            $name = trim($body['subject_name'] ?? '');
            if (!$name) jsonError('Subject name is required.');
            if (!ownsRecord($pdo, 'subjects', $id, $uid)) jsonError('Not found', 404);

            $stmt = $pdo->prepare('UPDATE subjects SET subject_name = ? WHERE id = ? AND user_id = ?');
            $stmt->execute([$name, $id, $uid]);
            logActivity($pdo, $uid, 'update_subject', "Updated subject id $id to: $name");
            jsonSuccess(['subject_name' => $name]);

        case 'delete':
            $id = (int)($body['id'] ?? 0);
            if (!ownsRecord($pdo, 'subjects', $id, $uid)) jsonError('Not found', 404);

            $stmt = $pdo->prepare('DELETE FROM subjects WHERE id = ? AND user_id = ?');
            $stmt->execute([$id, $uid]);
            logActivity($pdo, $uid, 'delete_subject', "Deleted subject id $id");
            jsonSuccess();

        default:
            jsonError('Invalid action');
    }
}
