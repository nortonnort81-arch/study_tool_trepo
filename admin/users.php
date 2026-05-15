<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$pageTitle  = 'User Management';
$activePage = 'admin-users';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <div class="page-toolbar-left">
        <div class="search-bar">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input class="form-control" type="search" id="searchInput"
                   placeholder="Search users…" oninput="searchUsers(this.value)">
        </div>
    </div>
    <div class="page-toolbar-right">
        <span class="badge badge-primary" id="userCount" style="padding:8px 14px;font-size:13px;">Loading…</span>
    </div>
</div>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>User</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Registered</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="usersBody">
                <tr><td colspan="6" style="text-align:center;padding:32px;">
                    <div class="loading">Loading users…</div>
                </td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal-backdrop" id="resetPwModal" style="display:none;">
    <div class="modal" style="max-width:400px;">
        <div class="modal-header">
            <h3 class="modal-title">Reset Password</h3>
            <button class="modal-close" onclick="closeModal('resetPwModal')">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="resetUserId">
            <div class="form-group">
                <label class="form-label">New Password (min 6 characters)</label>
                <input class="form-control" type="password" id="newPassword" placeholder="Enter new password">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('resetPwModal')">Cancel</button>
            <button class="btn btn-primary" onclick="doResetPassword()">Reset Password</button>
        </div>
    </div>
</div>

<script>
const API = `${BASE_URL}/admin/api/users.php`;
const ME  = <?= currentUserId() ?>;
let allUsers = [];

function escHtml(s) {
    const d = document.createElement('div'); d.textContent = s; return d.innerHTML;
}

async function loadUsers(search = '') {
    const url = search
        ? `${API}?action=list&search=${encodeURIComponent(search)}`
        : `${API}?action=list`;
    try {
        const res = await apiFetch(url);
        allUsers  = res.data || [];
        renderUsers(allUsers);
    } catch (e) {
        showToast('Failed to load users.', 'error');
    }
}

function renderUsers(list) {
    const tbody = document.getElementById('usersBody');
    const count = document.getElementById('userCount');
    if (count) count.textContent = `${list.length} users`;

    if (!list.length) {
        tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-muted);">No users found.</td></tr>`;
        return;
    }

    tbody.innerHTML = list.map(u => `
        <tr class="fade-in">
            <td>
                <div style="display:flex;align-items:center;gap:10px;">
                    <div class="user-avatar" style="width:32px;height:32px;font-size:12px;">
                        ${escHtml(u.username.charAt(0).toUpperCase())}
                    </div>
                    <span style="font-weight:500;">${escHtml(u.username)}</span>
                    ${u.id == ME ? '<span class="badge badge-info" style="margin-left:4px;">You</span>' : ''}
                </div>
            </td>
            <td style="color:var(--text-muted);font-size:13px;">${escHtml(u.email)}</td>
            <td>
                <span class="badge ${u.role === 'admin' ? 'badge-primary' : 'badge-info'}">
                    ${u.role}
                </span>
            </td>
            <td>
                <span class="badge ${u.status === 'active' ? 'badge-success' : 'badge-danger'}">
                    ${u.status}
                </span>
            </td>
            <td style="font-size:13px;color:var(--text-muted);white-space:nowrap;">
                ${formatDate(u.created_at)}
            </td>
            <td>
                <div style="display:flex;gap:4px;flex-wrap:wrap;">
                    ${u.id != ME ? `
                        ${u.status === 'active'
                            ? `<button class="btn btn-warning btn-sm" onclick="suspendUser(${u.id})">Suspend</button>`
                            : `<button class="btn btn-success btn-sm" onclick="activateUser(${u.id})">Activate</button>`
                        }
                        <button class="btn btn-sm btn-secondary" onclick="changeRole(${u.id}, '${u.role}')">
                            ${u.role === 'admin' ? 'Make User' : 'Make Admin'}
                        </button>
                        <button class="btn btn-sm btn-info" onclick="openResetPw(${u.id}, '${escHtml(u.username)}')">
                            Reset PW
                        </button>
                        <button class="btn btn-danger btn-sm" onclick="deleteUser(${u.id}, '${escHtml(u.username)}')">
                            Delete
                        </button>
                    ` : '<span style="color:var(--text-faint);font-size:12px;">—</span>'}
                </div>
            </td>
        </tr>
    `).join('');
}

function searchUsers(q) {
    if (!q) { renderUsers(allUsers); return; }
    const lower = q.toLowerCase();
    renderUsers(allUsers.filter(u =>
        u.username.toLowerCase().includes(lower) ||
        u.email.toLowerCase().includes(lower)
    ));
}

function formatDate(str) {
    const d = new Date(str);
    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}

async function suspendUser(id) {
    showConfirm('Suspend this user account?', async () => {
        try {
            await apiPost(`${API}?action=suspend`, { id });
            showToast('User suspended.', 'success');
            loadUsers();
        } catch (e) { showToast(e.message, 'error'); }
    }, 'Suspend User', 'Suspend');
}

async function activateUser(id) {
    try {
        await apiPost(`${API}?action=activate`, { id });
        showToast('User activated.', 'success');
        loadUsers();
    } catch (e) { showToast(e.message, 'error'); }
}

async function changeRole(id, currentRole) {
    const newRole = currentRole === 'admin' ? 'user' : 'admin';
    showConfirm(
        `Change this user's role to "${newRole}"?`,
        async () => {
            try {
                await apiPost(`${API}?action=change_role`, { id, role: newRole });
                showToast('Role updated.', 'success');
                loadUsers();
            } catch (e) { showToast(e.message, 'error'); }
        },
        'Change Role',
        'Confirm'
    );
}

function openResetPw(id, username) {
    document.getElementById('resetUserId').value = id;
    document.getElementById('newPassword').value  = '';
    document.querySelector('#resetPwModal .modal-title').textContent = `Reset Password — ${username}`;
    openModal('resetPwModal');
    setTimeout(() => document.getElementById('newPassword').focus(), 100);
}

async function doResetPassword() {
    const id  = parseInt(document.getElementById('resetUserId').value);
    const pwd = document.getElementById('newPassword').value.trim();
    if (pwd.length < 6) { showToast('Password must be at least 6 characters.', 'error'); return; }
    try {
        await apiPost(`${API}?action=reset_password`, { id, new_password: pwd });
        closeModal('resetPwModal');
        showToast('Password reset successfully.', 'success');
    } catch (e) { showToast(e.message, 'error'); }
}

function deleteUser(id, username) {
    showConfirm(
        `Permanently delete user "${username}"? All their data will be deleted.`,
        async () => {
            try {
                await apiPost(`${API}?action=delete`, { id });
                showToast('User deleted.', 'success');
                loadUsers();
            } catch (e) { showToast(e.message, 'error'); }
        }
    );
}

loadUsers();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
