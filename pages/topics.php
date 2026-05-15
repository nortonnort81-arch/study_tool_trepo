<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$uid       = currentUserId();
$subjectId = (int)($_GET['subject_id'] ?? 0);
$pageTitle = 'Topics';
$activePage = 'topics';

// Fetch all subjects for selector
$subStmt = $pdo->prepare(
    'SELECT s.id, s.subject_name, sem.semester_name
     FROM subjects s JOIN semesters sem ON sem.id = s.semester_id
     WHERE s.user_id = ?
     ORDER BY sem.id DESC, s.id DESC'
);
$subStmt->execute([$uid]);
$allSubjects = $subStmt->fetchAll();

// Current subject context
$currentSubject = null;
if ($subjectId) {
    $cs = $pdo->prepare(
        'SELECT s.id, s.subject_name, sem.semester_name
         FROM subjects s JOIN semesters sem ON sem.id = s.semester_id
         WHERE s.id = ? AND s.user_id = ?'
    );
    $cs->execute([$subjectId, $uid]);
    $currentSubject = $cs->fetch();
}

require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($currentSubject): ?>
<nav class="breadcrumb">
    <a href="<?= BASE_URL ?>/pages/semesters.php">Semesters</a>
    <span class="breadcrumb-sep">&#8250;</span>
    <span><?= h($currentSubject['semester_name']) ?></span>
    <span class="breadcrumb-sep">&#8250;</span>
    <span class="breadcrumb-current"><?= h($currentSubject['subject_name']) ?></span>
</nav>
<?php endif; ?>

<div class="page-toolbar">
    <div class="page-toolbar-left">
        <div style="min-width:260px;">
            <select class="form-control" id="subjectFilter" onchange="changeSubject(this.value)">
                <option value="">-- Select a Subject --</option>
                <?php foreach ($allSubjects as $sub): ?>
                    <option value="<?= $sub['id'] ?>" <?= $subjectId == $sub['id'] ? 'selected' : '' ?>>
                        <?= h($sub['semester_name']) ?> &rsaquo; <?= h($sub['subject_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="page-toolbar-right">
        <div class="search-bar">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input class="form-control" type="search" id="searchInput"
                   placeholder="Search topics…" oninput="filterTopics(this.value)">
        </div>
        <button class="btn btn-primary" onclick="openCreateModal()" id="addTopicBtn" <?= !$subjectId ? 'disabled' : '' ?>>
            <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Add Topic
        </button>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title" id="topicCount">Topics</span>
        <?php if ($subjectId): ?>
        <a href="<?= BASE_URL ?>/pages/roulette.php?subject_id=<?= $subjectId ?>" class="btn btn-primary btn-sm">
            &#9654; Spin Roulette
        </a>
        <?php endif; ?>
    </div>
    <ul class="topic-list" id="topicList">
        <li style="padding:32px;text-align:center;color:var(--text-muted);" id="loadingRow">
            Loading…
        </li>
    </ul>
</div>

<!-- Create / Edit Modal -->
<div class="modal-backdrop" id="topicModal" style="display:none;">
    <div class="modal" style="max-width:440px;">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">Add Topic</h3>
            <button class="modal-close" onclick="closeModal('topicModal')">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="editId" value="">
            <input type="hidden" id="editSubjectId" value="">
            <div class="form-group">
                <label class="form-label" for="topicName">Topic Name</label>
                <input class="form-control" type="text" id="topicName"
                       placeholder="e.g. Binary Search, OSI Model" maxlength="255">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('topicModal')">Cancel</button>
            <button class="btn btn-primary" id="saveBtn" onclick="saveTopic()">Save</button>
        </div>
    </div>
</div>

<script>
const API      = `${BASE_URL}/api/topics.php`;
let topics     = [];
let currentSubjectId = <?= $subjectId ?: 0 ?>;

function escHtml(s) {
    const d = document.createElement('div'); d.textContent = s; return d.innerHTML;
}

async function loadTopics() {
    try {
        const url = currentSubjectId
            ? `${API}?action=list&subject_id=${currentSubjectId}`
            : `${API}?action=list`;
        const res = await apiFetch(url);
        topics = res.data || [];
        renderTopics(topics);
    } catch (e) {
        showToast('Failed to load topics.', 'error');
    }
}

function renderTopics(list) {
    const ul = document.getElementById('topicList');
    const countEl = document.getElementById('topicCount');
    if (countEl) countEl.textContent = `Topics (${list.length})`;

    if (!list.length) {
        ul.innerHTML = `<li style="padding:32px;text-align:center;color:var(--text-muted);">
            <div style="font-size:32px;margin-bottom:8px;">&#128196;</div>
            ${currentSubjectId ? 'No topics yet. Add your first topic!' : 'No topics found.'}
        </li>`;
        return;
    }

    const showContext = !currentSubjectId;

    ul.innerHTML = list.map(t => `
        <li class="topic-item fade-in">
            <div style="display:flex;flex-direction:column;gap:2px;flex:1;min-width:0;">
                ${showContext ? `<span style="font-size:11px;color:var(--text-faint);font-weight:500;text-transform:uppercase;letter-spacing:.05em;">${escHtml(t.semester_name)} &rsaquo; ${escHtml(t.subject_name)}</span>` : ''}
                <span class="topic-item-name">${escHtml(t.topic_name)}</span>
            </div>
            <div class="topic-item-actions">
                <button class="btn btn-ghost btn-sm btn-icon" onclick="openEditModal(${t.id})" title="Edit">
                    <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </button>
                <button class="btn btn-ghost btn-sm btn-icon" style="color:var(--color-danger);" onclick="deleteTopic(${t.id}, '${escHtml(t.topic_name)}')" title="Delete">
                    <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                </button>
            </div>
        </li>
    `).join('');
}

function filterTopics(query) {
    const q = query.toLowerCase();
    const filtered = topics.filter(t => t.topic_name.toLowerCase().includes(q));
    renderTopics(filtered);
}

function changeSubject(id) {
    currentSubjectId = parseInt(id) || 0;
    const url = new URL(window.location);
    if (currentSubjectId) url.searchParams.set('subject_id', currentSubjectId);
    else url.searchParams.delete('subject_id');
    window.history.replaceState({}, '', url);

    const addBtn = document.getElementById('addTopicBtn');
    if (addBtn) addBtn.disabled = !currentSubjectId;

    loadTopics();
}

function openCreateModal() {
    if (!currentSubjectId) { showToast('Select a subject above to add a topic.', 'error'); return; }
    document.getElementById('modalTitle').textContent = 'Add Topic';
    document.getElementById('editId').value           = '';
    document.getElementById('editSubjectId').value    = currentSubjectId;
    document.getElementById('topicName').value        = '';
    openModal('topicModal');
    setTimeout(() => document.getElementById('topicName').focus(), 100);
}

function openEditModal(id) {
    const t = topics.find(x => x.id == id);
    if (!t) return;
    document.getElementById('modalTitle').textContent  = 'Edit Topic';
    document.getElementById('editId').value            = t.id;
    document.getElementById('editSubjectId').value     = t.subject_id;
    document.getElementById('topicName').value         = t.topic_name;
    openModal('topicModal');
    setTimeout(() => document.getElementById('topicName').focus(), 100);
}

async function saveTopic() {
    const id        = document.getElementById('editId').value;
    const subjectId = parseInt(document.getElementById('editSubjectId').value) || currentSubjectId;
    const name      = document.getElementById('topicName').value.trim();
    if (!name)      { showToast('Topic name is required.', 'error'); return; }
    if (!subjectId) { showToast('Select a subject first.', 'error'); return; }

    const btn = document.getElementById('saveBtn');
    btn.disabled = true;
    try {
        const action = id ? 'update' : 'create';
        const body   = id ? { id: parseInt(id), topic_name: name }
                          : { topic_name: name, subject_id: subjectId };
        const res = await apiPost(`${API}?action=${action}`, body);

        if (!id) topics.unshift({ id: res.id, topic_name: name });
        else {
            const i = topics.findIndex(x => x.id == id);
            if (i >= 0) topics[i].topic_name = name;
        }
        closeModal('topicModal');
        renderTopics(topics);
        showToast(id ? 'Topic updated!' : 'Topic added!', 'success');
    } catch (e) {
        showToast(e.message, 'error');
    } finally {
        btn.disabled = false;
    }
}

function deleteTopic(id, name) {
    showConfirm(`Delete topic "${name}"?`, async () => {
        try {
            await apiPost(`${API}?action=delete`, { id });
            topics = topics.filter(t => t.id != id);
            renderTopics(topics);
            showToast('Topic deleted.', 'success');
        } catch (e) {
            showToast(e.message, 'error');
        }
    });
}

document.getElementById('topicName').addEventListener('keydown', e => {
    if (e.key === 'Enter') saveTopic();
});

loadTopics();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
