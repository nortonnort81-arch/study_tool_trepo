<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$uid    = currentUserId();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    requireCsrf();
    $body = jsonBody();

    $topicName    = trim($body['topic_name']    ?? '');
    $subjectName  = trim($body['subject_name']  ?? '');
    $semesterName = trim($body['semester_name'] ?? '');

    if (!$topicName) jsonError('topic_name is required.');

    $stmt = $pdo->prepare(
        'INSERT INTO roulette_history (user_id, semester_name, subject_name, topic_name)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$uid, $semesterName, $subjectName, $topicName]);

    logActivity($pdo, $uid, 'spin_roulette', "Spun roulette — selected topic: $topicName");

    jsonSuccess(['id' => (int)$pdo->lastInsertId()]);
}

jsonError('Method not allowed', 405);
