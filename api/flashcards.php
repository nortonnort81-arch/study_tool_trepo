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
            if (!$subjectId) jsonError('subject_id required.');
            if (!ownsRecord($pdo, 'subjects', $subjectId, $uid)) jsonError('Not found', 404);

            $stmt = $pdo->prepare(
                'SELECT id, question, answer, created_at
                 FROM flashcards
                 WHERE user_id = ? AND subject_id = ?
                 ORDER BY created_at DESC'
            );
            $stmt->execute([$uid, $subjectId]);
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
            $question  = trim($body['question']   ?? '');
            $answer    = trim($body['answer']     ?? '');
            $subjectId = (int)($body['subject_id'] ?? 0);
            if (!$question)  jsonError('Question is required.');
            if (!$answer)    jsonError('Answer is required.');
            if (!$subjectId) jsonError('Subject is required.');
            if (!ownsRecord($pdo, 'subjects', $subjectId, $uid)) jsonError('Invalid subject.', 403);

            $stmt = $pdo->prepare(
                'INSERT INTO flashcards (user_id, subject_id, question, answer) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$uid, $subjectId, $question, $answer]);
            logActivity($pdo, $uid, 'create_flashcard', "Created flashcard for subject $subjectId");
            jsonSuccess([
                'id'       => (int)$pdo->lastInsertId(),
                'question' => $question,
                'answer'   => $answer,
            ]);

        case 'update':
            $id       = (int)($body['id']       ?? 0);
            $question = trim($body['question']  ?? '');
            $answer   = trim($body['answer']    ?? '');
            if (!$question) jsonError('Question is required.');
            if (!$answer)   jsonError('Answer is required.');
            if (!ownsRecord($pdo, 'flashcards', $id, $uid)) jsonError('Not found', 404);

            $stmt = $pdo->prepare(
                'UPDATE flashcards SET question = ?, answer = ? WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([$question, $answer, $id, $uid]);
            logActivity($pdo, $uid, 'update_flashcard', "Updated flashcard id $id");
            jsonSuccess(['question' => $question, 'answer' => $answer]);

        case 'delete':
            $id = (int)($body['id'] ?? 0);
            if (!ownsRecord($pdo, 'flashcards', $id, $uid)) jsonError('Not found', 404);

            $stmt = $pdo->prepare('DELETE FROM flashcards WHERE id = ? AND user_id = ?');
            $stmt->execute([$id, $uid]);
            logActivity($pdo, $uid, 'delete_flashcard', "Deleted flashcard id $id");
            jsonSuccess();

        default:
            jsonError('Invalid action');
    }
}
