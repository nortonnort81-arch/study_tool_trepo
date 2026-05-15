<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$uid       = currentUserId();
$subjectId = (int)($_GET['subject_id'] ?? 0);
$pageTitle = 'Roulette Study';
$activePage = 'roulette';
$extraScripts = ['roulette.js', 'timer.js'];

$subStmt = $pdo->prepare(
    'SELECT s.id, s.subject_name, sem.semester_name, sem.id AS semester_id
     FROM subjects s JOIN semesters sem ON sem.id = s.semester_id
     WHERE s.user_id = ?
     ORDER BY sem.id DESC, s.id DESC'
);
$subStmt->execute([$uid]);
$allSubjects = $subStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="roulette-section">

    <!-- Selectors -->
    <div class="roulette-selectors" style="max-width:640px;width:100%;">
        <div class="form-group" style="margin:0;">
            <label class="form-label">Subject</label>
            <select class="form-control" id="subjectSelect" onchange="onSubjectChange(this.value)">
                <option value="">-- Select Subject --</option>
                <?php foreach ($allSubjects as $sub): ?>
                    <option value="<?= $sub['id'] ?>"
                            data-semester="<?= h($sub['semester_name']) ?>"
                            data-subject="<?= h($sub['subject_name']) ?>"
                            <?= $subjectId == $sub['id'] ? 'selected' : '' ?>>
                        <?= h($sub['semester_name']) ?> &rsaquo; <?= h($sub['subject_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="display:flex;align-items:flex-end;">
            <span id="topicCountBadge" class="badge badge-primary" style="padding:8px 14px;font-size:13px;">
                0 topics
            </span>
        </div>
    </div>

    <!-- Wheel -->
    <div class="roulette-canvas-wrapper">
        <div class="roulette-pointer"></div>
        <canvas id="rouletteCanvas" width="480" height="480"></canvas>
    </div>

    <!-- Spin Button -->
    <button class="btn btn-primary btn-xl" id="spinBtn" onclick="doSpin()" style="min-width:220px;justify-content:center;" disabled>
        &#9654;&nbsp; Spin the Roulette!
    </button>

    <!-- Selected Topic -->
    <div id="selectedTopicDisplay" style="display:none;max-width:540px;width:100%;">
        <div class="selected-topic-display">
            <div class="selected-topic-label">&#127381; Your Topic</div>
            <div class="selected-topic-name" id="selectedTopicName"></div>
        </div>
    </div>

    <!-- Timer Section -->
    <div id="timerSection" style="display:none;max-width:540px;width:100%;" class="card">
        <div class="card-header" style="justify-content:center;">
            <span class="card-title">Oral Discussion Timer</span>
        </div>
        <div class="card-body timer-section">
            <div class="timer-ring-wrapper">
                <svg class="timer-svg" width="200" height="200" viewBox="0 0 200 200">
                    <circle class="timer-ring-bg" cx="100" cy="100" r="90"/>
                    <circle class="timer-ring-progress" id="timerRing" cx="100" cy="100" r="90"
                            style="stroke-dasharray:565.49; stroke-dashoffset:0;"/>
                </svg>
                <div class="timer-text">
                    <span class="timer-count" id="timerCount">60</span>
                    <span class="timer-label">seconds</span>
                </div>
            </div>

            <div class="timer-controls">
                <button class="btn btn-success btn-lg" id="timerStart">&#9654; Start</button>
                <button class="btn btn-warning btn-lg" id="timerPause" disabled>&#9646;&#9646; Pause</button>
                <button class="btn btn-secondary btn-lg" id="timerReset">&#8635; Reset</button>
                <button class="btn btn-info btn-lg" id="timerReplay">&#8634; Replay</button>
            </div>
        </div>
    </div>

</div>

<script>
const ROULETTE_API = `${BASE_URL}/api/roulette.php`;
const TOPICS_API   = `${BASE_URL}/api/topics.php`;

let currentSubjectId   = <?= $subjectId ?: 0 ?>;
let currentSubjectName = '';
let currentSemesterName= '';

function escHtml(s) {
    const d = document.createElement('div'); d.textContent = s; return d.innerHTML;
}

// Init roulette
Roulette.init('rouletteCanvas', onSpinComplete);

async function loadTopics(subjectId) {
    if (!subjectId) {
        Roulette.setTopics([]);
        updateBadge(0);
        document.getElementById('spinBtn').disabled = true;
        return;
    }
    try {
        const res = await apiFetch(`${TOPICS_API}?action=list&subject_id=${subjectId}`);
        const topics = res.data || [];
        Roulette.setTopics(topics);
        updateBadge(topics.length);
        document.getElementById('spinBtn').disabled = topics.length < 2;
        if (topics.length === 0) showToast('No topics in this subject. Add some first!', 'info');
        else if (topics.length === 1) showToast('Add at least 2 topics to spin!', 'info');
    } catch (e) {
        showToast('Failed to load topics.', 'error');
    }
}

function updateBadge(n) {
    const b = document.getElementById('topicCountBadge');
    if (b) b.textContent = `${n} topic${n !== 1 ? 's' : ''}`;
}

function onSubjectChange(id) {
    currentSubjectId = parseInt(id) || 0;

    const sel = document.getElementById('subjectSelect');
    const opt = sel.options[sel.selectedIndex];
    currentSubjectName  = opt.getAttribute('data-subject')  || '';
    currentSemesterName = opt.getAttribute('data-semester') || '';

    const url = new URL(window.location);
    if (currentSubjectId) url.searchParams.set('subject_id', currentSubjectId);
    else url.searchParams.delete('subject_id');
    window.history.replaceState({}, '', url);

    // Hide results when subject changes
    document.getElementById('selectedTopicDisplay').style.display = 'none';
    document.getElementById('timerSection').style.display = 'none';

    loadTopics(currentSubjectId);
}

function doSpin() {
    if (Roulette.isSpinning()) return;
    document.getElementById('selectedTopicDisplay').style.display = 'none';
    document.getElementById('timerSection').style.display = 'none';
    document.getElementById('spinBtn').disabled = true;
    Roulette.spin();
}

async function onSpinComplete(topic) {
    document.getElementById('spinBtn').disabled = false;

    // Show selected topic
    document.getElementById('selectedTopicName').textContent = topic.topic_name;
    document.getElementById('selectedTopicDisplay').style.display = 'block';

    // Show and auto-start timer
    document.getElementById('timerSection').style.display = 'block';
    document.getElementById('timerSection').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    setTimeout(() => Timer.autoStart(), 400);

    // Save to history
    try {
        await apiPost(ROULETTE_API, {
            topic_name:    topic.topic_name,
            subject_name:  currentSubjectName,
            semester_name: currentSemesterName,
        });
    } catch (e) {
        // Non-critical
    }
}

// Load topics if subject pre-selected
if (currentSubjectId) {
    const sel = document.getElementById('subjectSelect');
    const opt = sel ? sel.options[sel.selectedIndex] : null;
    if (opt) {
        currentSubjectName  = opt.getAttribute('data-subject')  || '';
        currentSemesterName = opt.getAttribute('data-semester') || '';
    }
    loadTopics(currentSubjectId);
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
