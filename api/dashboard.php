<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$uid = currentUserId();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Method not allowed', 405);
}

$stats = [];
foreach (['semesters', 'subjects', 'topics', 'flashcards'] as $table) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM `{$table}` WHERE user_id = ?");
    $stmt->execute([$uid]);
    $stats[$table] = (int)$stmt->fetchColumn();
}

$histStmt = $pdo->prepare(
    'SELECT id, topic_name, subject_name, semester_name, selected_at
     FROM roulette_history
     WHERE user_id = ?
     ORDER BY selected_at DESC
     LIMIT 5'
);
$histStmt->execute([$uid]);

jsonSuccess([
    'stats'   => $stats,
    'history' => $histStmt->fetchAll(),
]);
