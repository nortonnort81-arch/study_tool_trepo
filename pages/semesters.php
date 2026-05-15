<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$pageTitle  = 'Semesters';
$activePage = 'semesters';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <div class="page-toolbar-left">
        <h2 style="font-size:15px;color:var(--text-muted);">Manage your semesters</h2>
    </div>
    <div class="page-toolbar-right">
        <button class="btn btn-primary" onclick="openCreateModal()">
            <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            New Semester
        </button>
    </div>
</div>

<div id="semesterGrid" class="item-grid fade-in">
    <div class="empty-state" style="grid-column:1/-1;">
        <div class="loading">Loading…</div>
    </div>
</div>

<!-- Create / Edit Modal -->
<div class="modal-backdrop" id="semesterModal" style="display:none;">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">New Semester</h3>
            <button class="modal-close" onclick="closeModal('semesterModal')">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="editId" value="">
            <div class="form-group">
                <label class="form-label" for="semesterName">Semester Name</label>
                <input class="form-control" type="text" id="semesterName"
                       placeholder="e.g. 1st Semester, Summer Term" maxlength="255">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('semesterModal')">Cancel</button>
            <button class="btn btn-primary" id="saveBtn" onclick="saveSemester()">Save</button>
        </div>
    </div>
</div>

<script>
const API = `${BASE_URL}/api/semesters.php`;
let semesters = [];

async function loadSemesters() {
    const res  = await apiFetch(`${API}?action=list`);
    semesters  = res.data || [];
    renderGrid();
}

function renderGrid() {
    const grid = document.getElementById('semesterGrid');
    if (!semesters.length) {
        grid.innerHTML = `<div class="empty-state" style="grid-column:1/-1;">
            <div class="empty-state-icon">&#128197;</div>
            <h3>No semesters yet</h3>
            <p>Create your first semester to get started.</p>
            <button class="btn btn-primary" onclick="openCreateModal()">Create Semester</button>
        </div>`;
        return;
    }

    grid.innerHTML = semesters.map(s => `
        <div class="item-card fade-in" data-id="${s.id}">
            <div class="item-card-name">${escHtml(s.semester_name)}</div>
            <div class="item-card-meta">${s.subject_count} subject${s.subject_count != 1 ? 's' : ''}</div>
            <div class="item-card-actions">
                <a href="${BASE_URL}/pages/subjects.php?semester_id=${s.id}" class="btn btn-primary btn-sm" style="flex:1;justify-content:center;">
                    View Subjects
                </a>
                <button class="btn btn-ghost btn-sm btn-icon" onclick="openEditModal(${s.id})" title="Edit">
                    <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </button>
                <button class="btn btn-ghost btn-sm btn-icon" style="color:var(--color-danger);" onclick="deleteSemester(${s.id}, '${escHtml(s.semester_name)}')" title="Delete">
                    <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                </button>
            </div>
        </div>
    `).join('');
}

function openCreateModal() {
    document.getElementById('modalTitle').textContent = 'New Semester';
    document.getElementById('editId').value = '';
    document.getElementById('semesterName').value = '';
    openModal('semesterModal');
    setTimeout(() => document.getElementById('semesterName').focus(), 100);
}

function openEditModal(id) {
    const s = semesters.find(x => x.id == id);
    if (!s) return;
    document.getElementById('modalTitle').textContent  = 'Edit Semester';
    document.getElementById('editId').value            = s.id;
    document.getElementById('semesterName').value      = s.semester_name;
    openModal('semesterModal');
    setTimeout(() => document.getElementById('semesterName').focus(), 100);
}

async function saveSemester() {
    const id   = document.getElementById('editId').value;
    const name = document.getElementById('semesterName').value.trim();
    if (!name) { showToast('Please enter a semester name.', 'error'); return; }

    const btn = document.getElementById('saveBtn');
    btn.disabled = true;

    try {
        const action = id ? 'update' : 'create';
        const body   = id ? { id: parseInt(id), semester_name: name }
                          : { semester_name: name };
        await apiPost(`${API}?action=${action}`, body);
        closeModal('semesterModal');
        showToast(id ? 'Semester updated!' : 'Semester created!', 'success');
        await loadSemesters();
    } catch (e) {
        showToast(e.message, 'error');
    } finally {
        btn.disabled = false;
    }
}

function deleteSemester(id, name) {
    showConfirm(
        `Delete "${name}"? All subjects and topics inside will also be deleted.`,
        async () => {
            try {
                await apiPost(`${API}?action=delete`, { id });
                showToast('Semester deleted.', 'success');
                semesters = semesters.filter(s => s.id != id);
                renderGrid();
            } catch (e) {
                showToast(e.message, 'error');
            }
        }
    );
}

function escHtml(s) {
    const d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
}

// Enter key submits form
document.getElementById('semesterName').addEventListener('keydown', e => {
    if (e.key === 'Enter') saveSemester();
});

loadSemesters();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
