<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$uid        = currentUserId();
$semesterId = (int)($_GET['semester_id'] ?? 0);
$pageTitle  = 'Subjects';
$activePage = 'subjects';

// Fetch semester context if provided
$semester = null;
if ($semesterId) {
    $s = $pdo->prepare('SELECT id, semester_name FROM semesters WHERE id = ? AND user_id = ?');
    $s->execute([$semesterId, $uid]);
    $semester = $s->fetch();
}

// Fetch all semesters for the selector
$semStmt = $pdo->prepare('SELECT id, semester_name FROM semesters WHERE user_id = ? ORDER BY id DESC');
$semStmt->execute([$uid]);
$allSemesters = $semStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($semester): ?>
<nav class="breadcrumb">
    <a href="<?= BASE_URL ?>/pages/semesters.php">Semesters</a>
    <span class="breadcrumb-sep">&#8250;</span>
    <span class="breadcrumb-current"><?= h($semester['semester_name']) ?></span>
</nav>
<?php endif; ?>

<div class="page-toolbar">
    <div class="page-toolbar-left">
        <div class="form-group" style="margin:0;min-width:220px;">
            <select class="form-control" id="semesterFilter" onchange="changeSemester(this.value)">
                <option value="">All Semesters</option>
                <?php foreach ($allSemesters as $sem): ?>
                    <option value="<?= $sem['id'] ?>" <?= $semesterId == $sem['id'] ? 'selected' : '' ?>>
                        <?= h($sem['semester_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="page-toolbar-right">
        <button class="btn btn-primary" onclick="openCreateModal()">
            <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            New Subject
        </button>
    </div>
</div>

<div id="subjectGrid" class="item-grid fade-in">
    <div class="empty-state" style="grid-column:1/-1;"><div class="loading">Loading…</div></div>
</div>

<!-- Create / Edit Modal -->
<div class="modal-backdrop" id="subjectModal" style="display:none;">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">New Subject</h3>
            <button class="modal-close" onclick="closeModal('subjectModal')">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="editId" value="">
            <div class="form-group">
                <label class="form-label">Semester</label>
                <select class="form-control" id="subjectSemester">
                    <?php foreach ($allSemesters as $sem): ?>
                        <option value="<?= $sem['id'] ?>" <?= $semesterId == $sem['id'] ? 'selected' : '' ?>>
                            <?= h($sem['semester_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="subjectName">Subject Name</label>
                <input class="form-control" type="text" id="subjectName"
                       placeholder="e.g. Mathematics, Programming" maxlength="255">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('subjectModal')">Cancel</button>
            <button class="btn btn-primary" id="saveBtn" onclick="saveSubject()">Save</button>
        </div>
    </div>
</div>

<script>
const API      = `${BASE_URL}/api/subjects.php`;
let subjects   = [];
let currentSemId = <?= $semesterId ?: 0 ?>;

async function loadSubjects() {
    const url = currentSemId
        ? `${API}?action=list&semester_id=${currentSemId}`
        : `${API}?action=list`;
    const res  = await apiFetch(url).catch(() => ({ data: [] }));
    subjects   = res.data || [];
    renderGrid();
}

function renderGrid() {
    const grid = document.getElementById('subjectGrid');
    if (!subjects.length) {
        grid.innerHTML = `<div class="empty-state" style="grid-column:1/-1;">
            <div class="empty-state-icon">&#128218;</div>
            <h3>No subjects yet</h3>
            <p>Add subjects to organize your study material.</p>
            <button class="btn btn-primary" onclick="openCreateModal()">Add Subject</button>
        </div>`;
        return;
    }

    grid.innerHTML = subjects.map(s => `
        <div class="item-card fade-in">
            <div style="font-size:11px;color:var(--text-faint);font-weight:500;text-transform:uppercase;letter-spacing:.05em;">
                ${escHtml(s.semester_name || '')}
            </div>
            <div class="item-card-name">${escHtml(s.subject_name)}</div>
            <div class="item-card-meta">
                ${s.topic_count} topic${s.topic_count != 1 ? 's' : ''} &bull;
                ${s.flashcard_count} flashcard${s.flashcard_count != 1 ? 's' : ''}
            </div>
            <div class="item-card-actions">
                <a href="${BASE_URL}/pages/topics.php?subject_id=${s.id}" class="btn btn-sm btn-outline-primary" style="flex:1;justify-content:center;">Topics</a>
                <a href="${BASE_URL}/pages/flashcards.php?subject_id=${s.id}" class="btn btn-sm btn-secondary" style="flex:1;justify-content:center;">Flashcards</a>
                <button class="btn btn-ghost btn-sm btn-icon" onclick="openEditModal(${s.id})" title="Edit">
                    <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </button>
                <button class="btn btn-ghost btn-sm btn-icon" style="color:var(--color-danger);" onclick="deleteSubject(${s.id}, '${escHtml(s.subject_name)}')" title="Delete">
                    <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                </button>
            </div>
        </div>
    `).join('');
}

function changeSemester(id) {
    currentSemId = parseInt(id) || 0;
    const url    = new URL(window.location);
    if (currentSemId) url.searchParams.set('semester_id', currentSemId);
    else url.searchParams.delete('semester_id');
    window.history.replaceState({}, '', url);
    loadSubjects();
}

function openCreateModal() {
    document.getElementById('modalTitle').textContent = 'New Subject';
    document.getElementById('editId').value = '';
    document.getElementById('subjectName').value = '';
    openModal('subjectModal');
    setTimeout(() => document.getElementById('subjectName').focus(), 100);
}

function openEditModal(id) {
    const s = subjects.find(x => x.id == id);
    if (!s) return;
    document.getElementById('modalTitle').textContent = 'Edit Subject';
    document.getElementById('editId').value           = s.id;
    document.getElementById('subjectName').value      = s.subject_name;
    const sel = document.getElementById('subjectSemester');
    if (sel) sel.value = s.semester_id;
    openModal('subjectModal');
    setTimeout(() => document.getElementById('subjectName').focus(), 100);
}

async function saveSubject() {
    const id    = document.getElementById('editId').value;
    const name  = document.getElementById('subjectName').value.trim();
    const semId = parseInt(document.getElementById('subjectSemester').value);
    if (!name)  { showToast('Subject name is required.', 'error'); return; }
    if (!semId) { showToast('Please select a semester.', 'error'); return; }

    const btn = document.getElementById('saveBtn');
    btn.disabled = true;
    try {
        const action = id ? 'update' : 'create';
        const body   = id ? { id: parseInt(id), subject_name: name }
                          : { subject_name: name, semester_id: semId };
        await apiPost(`${API}?action=${action}`, body);
        closeModal('subjectModal');
        showToast(id ? 'Subject updated!' : 'Subject created!', 'success');
        await loadSubjects();
    } catch (e) {
        showToast(e.message, 'error');
    } finally {
        btn.disabled = false;
    }
}

function deleteSubject(id, name) {
    showConfirm(
        `Delete "${name}"? All topics and flashcards inside will also be deleted.`,
        async () => {
            try {
                await apiPost(`${API}?action=delete`, { id });
                showToast('Subject deleted.', 'success');
                subjects = subjects.filter(s => s.id != id);
                renderGrid();
            } catch (e) {
                showToast(e.message, 'error');
            }
        }
    );
}

function escHtml(s) {
    const d = document.createElement('div'); d.textContent = s; return d.innerHTML;
}

document.getElementById('subjectName').addEventListener('keydown', e => {
    if (e.key === 'Enter') saveSubject();
});

loadSubjects();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
