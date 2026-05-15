<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$uid       = currentUserId();
$pageTitle = 'Dashboard';
$activePage = 'dashboard';

// Stats
$stats = [];
foreach (['semesters','subjects','topics','flashcards'] as $t) {
    $s = $pdo->prepare("SELECT COUNT(*) FROM `{$t}` WHERE user_id = ?");
    $s->execute([$uid]);
    $stats[$t] = (int)$s->fetchColumn();
}

// Recent history (last 5)
$histStmt = $pdo->prepare(
    'SELECT topic_name, subject_name, semester_name, selected_at
     FROM roulette_history WHERE user_id = ?
     ORDER BY selected_at DESC LIMIT 5'
);
$histStmt->execute([$uid]);
$recentHistory = $histStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="stat-grid fade-in">
    <div class="stat-card">
        <div class="stat-icon indigo">&#128197;</div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['semesters'] ?></div>
            <div class="stat-label">Semesters</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon violet">&#128218;</div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['subjects'] ?></div>
            <div class="stat-label">Subjects</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon emerald">&#128196;</div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['topics'] ?></div>
            <div class="stat-label">Topics</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber">&#127183;</div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['flashcards'] ?></div>
            <div class="stat-label">Flashcards</div>
        </div>
    </div>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; flex-wrap:wrap;">

    <!-- Quick Actions -->
    <div class="card fade-in">
        <div class="card-header">
            <span class="card-title">Quick Actions</span>
        </div>
        <div class="card-body" style="display:flex; flex-direction:column; gap:10px;">
            <a href="<?= BASE_URL ?>/pages/semesters.php" class="btn btn-outline-primary">
                &#128197; Manage Semesters
            </a>
            <a href="<?= BASE_URL ?>/pages/subjects.php" class="btn btn-outline-primary">
                &#128218; Manage Subjects
            </a>
            <a href="<?= BASE_URL ?>/pages/topics.php" class="btn btn-outline-primary">
                &#128196; Manage Topics
            </a>
            <a href="<?= BASE_URL ?>/pages/flashcards.php" class="btn btn-outline-primary">
                &#127183; Study Flashcards
            </a>
            <a href="<?= BASE_URL ?>/pages/roulette.php" class="btn btn-primary btn-lg" style="justify-content:center; margin-top:4px;">
                &#9654; Spin the Roulette
            </a>
        </div>
    </div>

    <!-- Recent History -->
    <div class="card fade-in">
        <div class="card-header">
            <span class="card-title">Recent Study Sessions</span>
            <a href="<?= BASE_URL ?>/pages/history.php" class="btn btn-ghost btn-sm">View All</a>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if ($recentHistory): ?>
                <ul style="list-style:none;">
                    <?php foreach ($recentHistory as $h): ?>
                    <li style="display:flex;justify-content:space-between;align-items:center;padding:12px 20px;border-bottom:1px solid var(--border);gap:12px;">
                        <div>
                            <div style="font-weight:600;font-size:14px;"><?= h($h['topic_name']) ?></div>
                            <div style="font-size:12px;color:var(--text-muted);">
                                <?= h($h['subject_name']) ?>
                                <?php if ($h['semester_name']): ?> &mdash; <?= h($h['semester_name']) ?><?php endif; ?>
                            </div>
                        </div>
                        <span style="font-size:11px;color:var(--text-faint);white-space:nowrap;">
                            <?= date('M j, g:i a', strtotime($h['selected_at'])) ?>
                        </span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="empty-state" style="padding:32px;">
                    <div class="empty-state-icon">&#9654;</div>
                    <p>No study sessions yet.<br>Spin the roulette to get started!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<style>
@media (max-width: 768px) {
    div[style*="grid-template-columns:1fr 1fr"] {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
