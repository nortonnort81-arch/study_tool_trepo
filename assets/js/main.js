/* ============================================================
   main.js — Shared utilities, theme toggle, sidebar, toast
   ============================================================ */

// ── Theme ──────────────────────────────────────────────────
(function initTheme() {
    const saved = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-theme', saved);
})();

function toggleTheme() {
    const current = document.documentElement.getAttribute('data-theme');
    const next    = current === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
}

// ── Sidebar ────────────────────────────────────────────────
function openSidebar() {
    document.getElementById('sidebar').classList.add('open');
    document.getElementById('sidebarOverlay').classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('show');
    document.body.style.overflow = '';
}

// ── Toast ──────────────────────────────────────────────────
let _toastTimer = null;

function showToast(message, type = 'info', duration = 3000) {
    const el = document.getElementById('toast');
    if (!el) return;
    el.textContent = message;
    el.className   = `toast show ${type}`;
    clearTimeout(_toastTimer);
    _toastTimer = setTimeout(() => {
        el.classList.remove('show');
    }, duration);
}

// ── Confirm Modal ──────────────────────────────────────────
let _confirmCallback = null;

function showConfirm(message, onConfirm, title = 'Confirm Action', btnText = 'Delete') {
    document.getElementById('confirmMessage').textContent = message;
    document.getElementById('confirmTitle').textContent   = title;
    const btn = document.getElementById('confirmBtn');
    btn.textContent = btnText;
    _confirmCallback = onConfirm;
    document.getElementById('confirmModal').style.display = 'flex';
}

function closeConfirmModal() {
    document.getElementById('confirmModal').style.display = 'none';
    _confirmCallback = null;
}

document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('confirmBtn');
    if (btn) {
        btn.addEventListener('click', () => {
            if (_confirmCallback) _confirmCallback();
            closeConfirmModal();
        });
    }

    // Close modal on backdrop click
    const backdrop = document.getElementById('confirmModal');
    if (backdrop) {
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) closeConfirmModal();
        });
    }
});

// ── AJAX helpers ────────────────────────────────────────────
async function apiFetch(url, options = {}) {
    const defaults = {
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
    };
    const merged = Object.assign({}, defaults, options);
    if (merged.body && typeof merged.body === 'object') {
        if (!(merged.body instanceof FormData)) {
            merged.body = JSON.stringify(
                Object.assign({ csrf_token: CSRF_TOKEN }, merged.body)
            );
        }
    }
    const res  = await fetch(url, merged);
    const data = await res.json().catch(() => ({ error: 'Invalid response' }));
    if (!res.ok) throw new Error(data.error || 'Request failed');
    return data;
}

// POST helper
async function apiPost(url, body) {
    return apiFetch(url, { method: 'POST', body });
}

// ── Modal utilities ─────────────────────────────────────────
function openModal(id) {
    const el = document.getElementById(id);
    if (el) { el.style.display = 'flex'; el.classList.add('fade-in'); }
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = 'none';
}

// Close modals on backdrop click
document.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal-backdrop') && e.target.id !== 'confirmModal') {
        e.target.style.display = 'none';
    }
});

// ── Escape key closes top modal ─────────────────────────────
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-backdrop[style*="flex"]').forEach(el => {
            if (el.id !== 'confirmModal') el.style.display = 'none';
        });
        closeConfirmModal();
    }
});
