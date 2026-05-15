<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$pageTitle  = 'Study History';
$activePage = 'history';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <div class="page-toolbar-left">
        <h2 style="font-size:15px;color:var(--text-muted);">Your roulette study sessions</h2>
    </div>
    <div class="page-toolbar-right">
        <button class="btn btn-danger" onclick="clearHistory()" id="clearBtn">
            &#128465; Clear All History
        </button>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title" id="historyCount">History</span>
        <div class="search-bar" style="max-width:260px;">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input class="form-control" type="search" id="searchInput"
                   placeholder="Search history…" oninput="filterHistory(this.value)">
        </div>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Topic</th>
                    <th>Subject</th>
                    <th>Semester</th>
                    <th>Date &amp; Time</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="historyBody">
                <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-muted);">
                    <div class="loading">Loading…</div>
                </td></tr>
            </tbody>
        </table>
    </div>
    <div class="card-footer" id="historyFooter"></div>
</div>

<script>
const API = `${BASE_URL}/api/history.php`;
let allHistory = [];
let page = 1;
const PER_PAGE = 50;

function escHtml(s) {
    const d = document.createElement('div'); d.textContent = s; return d.innerHTML;
}

async function loadHistory() {
    try {
        const res  = await apiFetch(`${API}?action=list&limit=200`);
        allHistory = res.data || [];
        renderHistory(allHistory);
    } catch (e) {
        showToast('Failed to load history.', 'error');
    }
}

function renderHistory(list) {
    const tbody = document.getElementById('historyBody');
    const count = document.getElementById('historyCount');
    const footer = document.getElementById('historyFooter');

    if (count) count.textContent = `History (${list.length} sessions)`;

    if (!list.length) {
        tbody.innerHTML = `<tr><td colspan="6">
            <div class="empty-state">
                <div class="empty-state-icon">&#9654;</div>
                <h3>No history yet</h3>
                <p>Use the Roulette Study tool to start tracking your sessions.</p>
            </div>
        </td></tr>`;
        if (footer) footer.textContent = '';
        return;
    }

    tbody.innerHTML = list.map((h, i) => `
        <tr class="fade-in">
            <td style="color:var(--text-faint);font-size:12px;">${i + 1}</td>
            <td><strong>${escHtml(h.topic_name)}</strong></td>
            <td>${escHtml(h.subject_name || '—')}</td>
            <td>${escHtml(h.semester_name || '—')}</td>
            <td style="white-space:nowrap;font-size:13px;color:var(--text-muted);">
                ${formatDate(h.selected_at)}
            </td>
            <td>
                <button class="btn btn-ghost btn-sm btn-icon" style="color:var(--color-danger);"
                        onclick="deleteEntry(${h.id})" title="Delete">
                    <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                </button>
            </td>
        </tr>
    `).join('');

    if (footer) footer.textContent = `Showing ${list.length} session${list.length !== 1 ? 's' : ''}`;
}

function filterHistory(q) {
    const lower = q.toLowerCase();
    const filtered = allHistory.filter(h =>
        (h.topic_name    || '').toLowerCase().includes(lower) ||
        (h.subject_name  || '').toLowerCase().includes(lower) ||
        (h.semester_name || '').toLowerCase().includes(lower)
    );
    renderHistory(filtered);
}

function formatDate(str) {
    if (!str) return '—';
    const d = new Date(str);
    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
         + ', ' + d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
}

function deleteEntry(id) {
    showConfirm('Remove this history entry?', async () => {
        try {
            await apiPost(`${API}?action=delete`, { id });
            allHistory = allHistory.filter(h => h.id != id);
            renderHistory(allHistory);
            showToast('Entry removed.', 'success');
        } catch (e) {
            showToast(e.message, 'error');
        }
    }, 'Remove Entry', 'Remove');
}

function clearHistory() {
    if (!allHistory.length) { showToast('History is already empty.', 'info'); return; }
    showConfirm(
        `Delete all ${allHistory.length} history entries? This cannot be undone.`,
        async () => {
            try {
                await apiPost(`${API}?action=clear`, {});
                allHistory = [];
                renderHistory([]);
                showToast('History cleared.', 'success');
            } catch (e) {
                showToast(e.message, 'error');
            }
        },
        'Clear All History',
        'Clear All'
    );
}

loadHistory();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
