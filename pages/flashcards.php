<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$uid       = currentUserId();
$subjectId = (int)($_GET['subject_id'] ?? 0);
$pageTitle = 'Flashcards';
$activePage = 'flashcards';
$extraScripts = ['flashcard.js'];

$subStmt = $pdo->prepare(
    'SELECT s.id, s.subject_name, sem.semester_name
     FROM subjects s JOIN semesters sem ON sem.id = s.semester_id
     WHERE s.user_id = ?
     ORDER BY sem.id DESC, s.id DESC'
);
$subStmt->execute([$uid]);
$allSubjects = $subStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <div class="page-toolbar-left">
        <select class="form-control" id="subjectFilter" onchange="changeSubject(this.value)" style="min-width:260px;">
            <option value="">-- Select a Subject --</option>
            <?php foreach ($allSubjects as $sub): ?>
                <option value="<?= $sub['id'] ?>" <?= $subjectId == $sub['id'] ? 'selected' : '' ?>>
                    <?= h($sub['semester_name']) ?> &rsaquo; <?= h($sub['subject_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="page-toolbar-right">
        <button class="btn btn-secondary" id="studyModeBtn" onclick="toggleStudyMode()" style="display:none;">
            &#127183; Study Mode
        </button>
        <button class="btn btn-primary" id="addCardBtn" onclick="openCreateModal()" <?= !$subjectId ? 'disabled' : '' ?>>
            <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Add Flashcard
        </button>
    </div>
</div>

<!-- Study Mode Panel -->
<div id="studyPanel" style="display:none;" class="fade-in">
    <div style="text-align:center;margin-bottom:16px;">
        <h3 id="studySubjectName" style="color:var(--text-muted);font-size:14px;font-weight:500;"></h3>
    </div>

    <!-- Flashcard -->
    <div class="flashcard-perspective" id="flashcardPerspective">
        <div class="flashcard-inner">
            <div class="flashcard-front" id="flashcardFront">
                <div class="flashcard-side-label">Question</div>
                <div class="flashcard-text">Loading…</div>
                <div class="flashcard-hint">Click to reveal answer</div>
            </div>
            <div class="flashcard-back" id="flashcardBack">
                <div class="flashcard-side-label">Answer</div>
                <div class="flashcard-text"></div>
                <div class="flashcard-hint">Click to flip back</div>
            </div>
        </div>
    </div>

    <!-- Progress -->
    <div class="study-progress" style="margin-top:16px;">
        <div class="study-progress-bar" id="studyProgressBar" style="width:0%;"></div>
    </div>

    <!-- Navigation -->
    <div class="flashcard-nav" style="margin-top:12px;">
        <button class="btn btn-secondary" id="fcPrev">&#8592; Prev</button>
        <span class="flashcard-counter" id="flashcardCounter">0 / 0</span>
        <button class="btn btn-secondary" id="fcNext">Next &#8594;</button>
    </div>

    <div style="display:flex;justify-content:center;gap:10px;margin-top:12px;">
        <button class="btn btn-secondary" id="fcShuffle">Shuffle</button>
        <button class="btn btn-ghost" onclick="toggleStudyMode()">&#10005; Exit Study Mode</button>
    </div>
</div>

<!-- Manage Cards Panel -->
<div id="managePanel">
    <div class="card">
        <div class="card-header">
            <span class="card-title" id="cardCount">Flashcards</span>
        </div>
        <div id="cardList" style="padding:8px;">
            <?php if (!$subjectId): ?>
            <div class="empty-state">
                <div class="empty-state-icon">&#127183;</div>
                <p>Select a subject to view or add flashcards.</p>
            </div>
            <?php else: ?>
            <div class="empty-state"><div class="loading">Loading…</div></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Create / Edit Modal -->
<div class="modal-backdrop" id="cardModal" style="display:none;">
    <div class="modal" style="max-width:540px;">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">New Flashcard</h3>
            <button class="modal-close" onclick="closeModal('cardModal')">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="editId" value="">
            <div class="form-group">
                <label class="form-label" for="cardQuestion">Question (Front)</label>
                <textarea class="form-control" id="cardQuestion" rows="3"
                          placeholder="Enter the question or term…"></textarea>
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label" for="cardAnswer">Answer (Back)</label>
                <textarea class="form-control" id="cardAnswer" rows="3"
                          placeholder="Enter the answer or definition…"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('cardModal')">Cancel</button>
            <button class="btn btn-primary" id="saveBtn" onclick="saveCard()">Save</button>
        </div>
    </div>
</div>

<script>
const API         = `${BASE_URL}/api/flashcards.php`;
let cards         = [];
let studyMode     = false;
let currentSubjectId = <?= $subjectId ?: 0 ?>;

function escHtml(s) {
    const d = document.createElement('div'); d.textContent = s; return d.innerHTML;
}

async function loadCards() {
    if (!currentSubjectId) return;
    try {
        const res = await apiFetch(`${API}?action=list&subject_id=${currentSubjectId}`);
        cards     = res.data || [];
        renderCards();

        const studyBtn = document.getElementById('studyModeBtn');
        if (studyBtn) studyBtn.style.display = cards.length ? 'inline-flex' : 'none';

        if (studyMode) Flashcards.updateCards(cards);
    } catch (e) {
        showToast('Failed to load flashcards.', 'error');
    }
}

function renderCards() {
    const list    = document.getElementById('cardList');
    const countEl = document.getElementById('cardCount');
    if (countEl) countEl.textContent = `Flashcards (${cards.length})`;

    if (!cards.length) {
        list.innerHTML = `<div class="empty-state">
            <div class="empty-state-icon">&#127183;</div>
            <h3>No flashcards yet</h3>
            <p>Create your first flashcard for this subject.</p>
            <button class="btn btn-primary" onclick="openCreateModal()">Add Flashcard</button>
        </div>`;
        return;
    }

    list.innerHTML = `<div style="display:grid;gap:10px;padding:8px;">` +
        cards.map(c => `
        <div class="card" style="box-shadow:none;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;padding:16px;">
                <div style="flex:1;min-width:0;">
                    <div style="font-size:12px;font-weight:600;color:var(--color-primary);text-transform:uppercase;letter-spacing:.05em;margin-bottom:4px;">Q</div>
                    <div style="font-size:14px;font-weight:500;margin-bottom:8px;">${escHtml(c.question)}</div>
                    <div style="font-size:12px;font-weight:600;color:var(--color-secondary);text-transform:uppercase;letter-spacing:.05em;margin-bottom:4px;">A</div>
                    <div style="font-size:14px;color:var(--text-muted);">${escHtml(c.answer)}</div>
                </div>
                <div style="display:flex;gap:4px;flex-shrink:0;">
                    <button class="btn btn-ghost btn-sm btn-icon" onclick="openEditModal(${c.id})" title="Edit">
                        <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    </button>
                    <button class="btn btn-ghost btn-sm btn-icon" style="color:var(--color-danger);" onclick="deleteCard(${c.id})" title="Delete">
                        <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                    </button>
                </div>
            </div>
        </div>
    `).join('') + '</div>';
}

function changeSubject(id) {
    currentSubjectId = parseInt(id) || 0;
    const url = new URL(window.location);
    if (currentSubjectId) url.searchParams.set('subject_id', currentSubjectId);
    else url.searchParams.delete('subject_id');
    window.history.replaceState({}, '', url);

    const addBtn = document.getElementById('addCardBtn');
    if (addBtn) addBtn.disabled = !currentSubjectId;

    if (currentSubjectId) loadCards();
    else {
        cards = [];
        renderCards();
        document.getElementById('studyModeBtn').style.display = 'none';
    }
}

function toggleStudyMode() {
    if (!cards.length) { showToast('No flashcards to study.', 'error'); return; }
    studyMode = !studyMode;

    document.getElementById('studyPanel').style.display = studyMode ? 'block' : 'none';
    document.getElementById('managePanel').style.display = studyMode ? 'none' : 'block';

    const btn = document.getElementById('studyModeBtn');
    btn.textContent = studyMode ? '&#10005; Exit Study Mode' : '&#127183; Study Mode';
    btn.className   = studyMode ? 'btn btn-danger' : 'btn btn-secondary';

    if (studyMode) {
        Flashcards.init(cards);
    }
}

function openCreateModal() {
    if (!currentSubjectId) { showToast('Select a subject first.', 'error'); return; }
    document.getElementById('modalTitle').textContent = 'New Flashcard';
    document.getElementById('editId').value = '';
    document.getElementById('cardQuestion').value = '';
    document.getElementById('cardAnswer').value   = '';
    openModal('cardModal');
    setTimeout(() => document.getElementById('cardQuestion').focus(), 100);
}

function openEditModal(id) {
    const c = cards.find(x => x.id == id);
    if (!c) return;
    document.getElementById('modalTitle').textContent = 'Edit Flashcard';
    document.getElementById('editId').value           = c.id;
    document.getElementById('cardQuestion').value     = c.question;
    document.getElementById('cardAnswer').value       = c.answer;
    openModal('cardModal');
    setTimeout(() => document.getElementById('cardQuestion').focus(), 100);
}

async function saveCard() {
    const id       = document.getElementById('editId').value;
    const question = document.getElementById('cardQuestion').value.trim();
    const answer   = document.getElementById('cardAnswer').value.trim();
    if (!question) { showToast('Question is required.', 'error'); return; }
    if (!answer)   { showToast('Answer is required.',   'error'); return; }

    const btn = document.getElementById('saveBtn');
    btn.disabled = true;
    try {
        const action = id ? 'update' : 'create';
        const body   = id ? { id: parseInt(id), question, answer }
                          : { question, answer, subject_id: currentSubjectId };
        const res = await apiPost(`${API}?action=${action}`, body);

        if (!id) cards.unshift({ id: res.id, question, answer });
        else {
            const i = cards.findIndex(x => x.id == id);
            if (i >= 0) Object.assign(cards[i], { question, answer });
        }
        closeModal('cardModal');
        renderCards();
        document.getElementById('studyModeBtn').style.display = cards.length ? 'inline-flex' : 'none';
        showToast(id ? 'Flashcard updated!' : 'Flashcard created!', 'success');
    } catch (e) {
        showToast(e.message, 'error');
    } finally {
        btn.disabled = false;
    }
}

function deleteCard(id) {
    showConfirm('Delete this flashcard?', async () => {
        try {
            await apiPost(`${API}?action=delete`, { id });
            cards = cards.filter(c => c.id != id);
            renderCards();
            document.getElementById('studyModeBtn').style.display = cards.length ? 'inline-flex' : 'none';
            showToast('Flashcard deleted.', 'success');
        } catch (e) {
            showToast(e.message, 'error');
        }
    });
}

if (currentSubjectId) loadCards();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
