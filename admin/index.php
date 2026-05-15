<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$pageTitle  = 'Admin Dashboard';
$activePage = 'admin-dashboard';

// Direct stats for server-side render (no AJAX on page load)
$stats = [
    'total_users'     => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'active_users'    => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status='active'")->fetchColumn(),
    'admin_users'     => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn(),
    'total_subjects'  => (int)$pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn(),
    'total_topics'    => (int)$pdo->query('SELECT COUNT(*) FROM topics')->fetchColumn(),
    'total_flashcards'=> (int)$pdo->query('SELECT COUNT(*) FROM flashcards')->fetchColumn(),
    'total_spins'     => (int)$pdo->query('SELECT COUNT(*) FROM roulette_history')->fetchColumn(),
];

// Recent activity (last 10)
$actStmt = $pdo->query(
    'SELECT a.activity_type, a.activity_description, a.created_at, u.username
     FROM activity_logs a
     JOIN users u ON u.id = a.user_id
     ORDER BY a.created_at DESC LIMIT 10'
);
$recentActivity = $actStmt->fetchAll();

// Most active users (by action count)
$activeUsers = $pdo->query(
    'SELECT u.username, COUNT(a.id) AS action_count
     FROM users u
     LEFT JOIN activity_logs a ON a.user_id = u.id
     GROUP BY u.id
     ORDER BY action_count DESC LIMIT 5'
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="stat-grid fade-in">
    <div class="stat-card">
        <div class="stat-icon blue">&#128101;</div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['total_users'] ?></div>
            <div class="stat-label">Total Users</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon emerald">&#9989;</div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['active_users'] ?></div>
            <div class="stat-label">Active Users</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon violet">&#128218;</div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['total_subjects'] ?></div>
            <div class="stat-label">Total Subjects</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon indigo">&#128196;</div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['total_topics'] ?></div>
            <div class="stat-label">Total Topics</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber">&#127183;</div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['total_flashcards'] ?></div>
            <div class="stat-label">Flashcards</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red">&#9654;</div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['total_spins'] ?></div>
            <div class="stat-label">Roulette Spins</div>
        </div>
    </div>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">

    <!-- Recent Activity -->
    <div class="card fade-in">
        <div class="card-header">
            <span class="card-title">Recent Activity</span>
            <a href="<?= BASE_URL ?>/admin/activity.php" class="btn btn-ghost btn-sm">View All</a>
        </div>
        <div style="padding:0;">
            <?php if ($recentActivity): ?>
            <ul style="list-style:none;">
                <?php foreach ($recentActivity as $a): ?>
                <li style="padding:12px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;gap:12px;">
                    <div>
                        <span style="font-size:13px;font-weight:600;"><?= h($a['username']) ?></span>
                        <span style="font-size:13px;color:var(--text-muted);"> — <?= h($a['activity_description']) ?></span>
                    </div>
                    <span style="font-size:11px;color:var(--text-faint);white-space:nowrap;">
                        <?= date('M j, g:i a', strtotime($a['created_at'])) ?>
                    </span>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php else: ?>
            <div class="empty-state" style="padding:28px;"><p>No activity yet.</p></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Most Active Users -->
    <div class="card fade-in">
        <div class="card-header">
            <span class="card-title">Most Active Users</span>
            <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-ghost btn-sm">Manage Users</a>
        </div>
        <div style="padding:20px;display:flex;flex-direction:column;gap:12px;">
            <?php foreach ($activeUsers as $u): ?>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <div class="user-avatar" style="width:32px;height:32px;font-size:12px;">
                        <?= strtoupper(substr(h($u['username']), 0, 1)) ?>
                    </div>
                    <span style="font-size:14px;font-weight:500;"><?= h($u['username']) ?></span>
                </div>
                <span class="badge badge-primary"><?= $u['action_count'] ?> actions</span>
            </div>
            <?php endforeach; ?>
            <?php if (!$activeUsers): ?>
            <div style="text-align:center;color:var(--text-muted);padding:16px;">No data yet.</div>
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
