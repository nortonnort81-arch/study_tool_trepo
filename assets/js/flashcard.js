/* ============================================================
   flashcard.js — Flashcard study mode with flip animation
   ============================================================ */

const Flashcards = (() => {
    let cards       = [];
    let currentIdx  = 0;
    let shuffled    = false;
    let originalOrder = [];

    const els = {};

    function init(initialCards) {
        cards        = initialCards || [];
        originalOrder = [...cards];

        els.perspective = document.getElementById('flashcardPerspective');
        els.front       = document.getElementById('flashcardFront');
        els.back        = document.getElementById('flashcardBack');
        els.counter     = document.getElementById('flashcardCounter');
        els.progress    = document.getElementById('studyProgressBar');
        els.prevBtn     = document.getElementById('fcPrev');
        els.nextBtn     = document.getElementById('fcNext');
        els.shuffleBtn  = document.getElementById('fcShuffle');
        els.flipHint    = document.getElementById('fcFlipHint');

        if (!els.perspective) return;

        // Flip on click or space
        els.perspective.addEventListener('click', flip);
        document.addEventListener('keydown', handleKey);

        if (els.prevBtn)     els.prevBtn.addEventListener('click', prev);
        if (els.nextBtn)     els.nextBtn.addEventListener('click', next);
        if (els.shuffleBtn)  els.shuffleBtn.addEventListener('click', toggleShuffle);

        render();
    }

    function handleKey(e) {
        const active = document.activeElement;
        if (active && (active.tagName === 'INPUT' || active.tagName === 'TEXTAREA')) return;

        switch (e.key) {
            case ' ': e.preventDefault(); flip(); break;
            case 'ArrowLeft':  e.preventDefault(); prev(); break;
            case 'ArrowRight': e.preventDefault(); next(); break;
        }
    }

    function flip() {
        if (!els.perspective) return;
        els.perspective.classList.toggle('flipped');
    }

    function render() {
        if (!els.perspective) return;

        // Reset flip to front
        els.perspective.classList.remove('flipped');

        if (cards.length === 0) {
            if (els.front) els.front.querySelector('.flashcard-text').textContent = 'No flashcards';
            if (els.back)  els.back.querySelector('.flashcard-text').textContent  = '';
            if (els.counter) els.counter.textContent = '0 / 0';
            return;
        }

        const card = cards[currentIdx];
        if (els.front) els.front.querySelector('.flashcard-text').textContent = card.question;
        if (els.back)  els.back.querySelector('.flashcard-text').textContent  = card.answer;
        if (els.counter) els.counter.textContent = `${currentIdx + 1} / ${cards.length}`;

        // Progress bar
        const pct = cards.length > 1
            ? ((currentIdx) / (cards.length - 1)) * 100
            : 100;
        if (els.progress) els.progress.style.width = pct + '%';
    }

    function next() {
        if (cards.length === 0) return;
        currentIdx = (currentIdx + 1) % cards.length;
        render();
    }

    function prev() {
        if (cards.length === 0) return;
        currentIdx = (currentIdx - 1 + cards.length) % cards.length;
        render();
    }

    function toggleShuffle() {
        shuffled = !shuffled;
        if (shuffled) {
            cards = [...cards].sort(() => Math.random() - 0.5);
        } else {
            cards = [...originalOrder];
        }
        currentIdx = 0;
        render();
        if (els.shuffleBtn) {
            els.shuffleBtn.textContent = shuffled ? 'Unshuffle' : 'Shuffle';
            els.shuffleBtn.classList.toggle('btn-primary', shuffled);
            els.shuffleBtn.classList.toggle('btn-secondary', !shuffled);
        }
        showToast(shuffled ? 'Cards shuffled!' : 'Original order restored', 'info');
    }

    function updateCards(newCards) {
        cards        = newCards;
        originalOrder = [...newCards];
        currentIdx   = 0;
        shuffled     = false;
        render();
    }

    return { init, updateCards, next, prev, flip };
})();
