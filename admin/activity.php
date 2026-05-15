<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$pageTitle  = 'Activity Log';
$activePage = 'admin-activity';

// Fetch activity log (last 200 entries)
$stmt = $pdo->query(
    'SELECT a.id, a.activity_type, a.activity_description, a.created_at, u.username, u.role
     FROM activity_logs a
     JOIN users u ON u.id = a.user_id
     ORDER BY a.created_at DESC
     LIMIT 200'
);
$logs = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <div class="page-toolbar-left">
        <div class="search-bar">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input class="form-control" type="search" id="searchInput"
                   placeholder="Search activity…" oninput="filterLog(this.value)">
        </div>
        <select class="form-control" id="typeFilter" onchange="filterLog()" style="max-width:200px;">
            <option value="">All Types</option>
            <?php
            $types = array_unique(array_column($logs, 'activity_type'));
            sort($types);
            foreach ($types as $t): ?>
            <option value="<?= h($t) ?>"><?= h(str_replace('_', ' ', $t)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="page-toolbar-right">
        <span class="badge badge-primary" id="logCount" style="padding:8px 14px;font-size:13px;">
            <?= count($logs) ?> entries
        </span>
    </div>
</div>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Time</th>
                    <th>User</th>
                    <th>Type</th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody id="logBody">
                <?php foreach ($logs as $log): ?>
                <tr data-type="<?= h($log['activity_type']) ?>"
                    data-text="<?= h(strtolower($log['username'] . ' ' . $log['activity_description'] . ' ' . $log['activity_type'])) ?>">
                    <td style="white-space:nowrap;font-size:12px;color:var(--text-muted);">
                        <?= date('M j, Y g:i a', strtotime($log['created_at'])) ?>
                    </td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div class="user-avatar" style="width:28px;height:28px;font-size:11px;">
                                <?= strtoupper(substr(h($log['username']), 0, 1)) ?>
                            </div>
                            <div>
                                <div style="font-size:13px;font-weight:500;"><?= h($log['username']) ?></div>
                                <span class="badge <?= $log['role'] === 'admin' ? 'badge-primary' : 'badge-info' ?>" style="font-size:10px;">
                                    <?= $log['role'] ?>
                                </span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="badge <?= getActivityBadge($log['activity_type']) ?>">
                            <?= h(str_replace('_', ' ', $log['activity_type'])) ?>
                        </span>
                    </td>
                    <td style="font-size:13px;color:var(--text-muted);">
                        <?= h($log['activity_description']) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$logs): ?>
                <tr><td colspan="4">
                    <div class="empty-state"><div class="empty-state-icon">&#128195;</div><p>No activity logged yet.</p></div>
                </td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer">Showing up to 200 most recent entries.</div>
</div>

<script>
function filterLog(search) {
    const q    = (document.getElementById('searchInput').value || '').toLowerCase();
    const type = document.getElementById('typeFilter').value;
    const rows = document.querySelectorAll('#logBody tr[data-text]');
    let shown  = 0;

    rows.forEach(row => {
        const text    = row.getAttribute('data-text') || '';
        const rowType = row.getAttribute('data-type') || '';
        const match   = (!q || text.includes(q)) && (!type || rowType === type);
        row.style.display = match ? '' : 'none';
        if (match) shown++;
    });

    const count = document.getElementById('logCount');
    if (count) count.textContent = `${shown} entries`;
}
</script>

<?php
function getActivityBadge(string $type): string {
    if (strpos($type, 'login')    !== false) return 'badge-success';
    if (strpos($type, 'logout')   !== false) return 'badge-info';
    if (strpos($type, 'delete')   !== false) return 'badge-danger';
    if (strpos($type, 'register') !== false) return 'badge-primary';
    if (strpos($type, 'admin')    !== false) return 'badge-warning';
    return 'badge-info';
}
?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
