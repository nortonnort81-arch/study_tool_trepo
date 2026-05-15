/* ============================================================
   timer.js — 60-second oral discussion countdown timer
   ============================================================ */

const Timer = (() => {
    const TOTAL      = 60;
    const CIRCUMF    = 2 * Math.PI * 90; // r = 90

    let remaining  = TOTAL;
    let interval   = null;
    let paused     = false;
    let running    = false;

    const els = {};

    function init() {
        els.count    = document.getElementById('timerCount');
        els.ring     = document.getElementById('timerRing');
        els.startBtn = document.getElementById('timerStart');
        els.pauseBtn = document.getElementById('timerPause');
        els.resetBtn = document.getElementById('timerReset');
        els.replayBtn= document.getElementById('timerReplay');

        if (!els.count) return;

        if (els.startBtn)  els.startBtn.addEventListener('click',  start);
        if (els.pauseBtn)  els.pauseBtn.addEventListener('click',  pause);
        if (els.resetBtn)  els.resetBtn.addEventListener('click',  reset);
        if (els.replayBtn) els.replayBtn.addEventListener('click', replay);

        updateDisplay();
    }

    function start() {
        if (running && !paused) return;

        running = true;
        paused  = false;
        updateButtonStates();

        interval = setInterval(tick, 1000);
    }

    function tick() {
        if (remaining <= 0) {
            clearInterval(interval);
            running = false;
            timeUp();
            return;
        }
        remaining--;
        updateDisplay();
    }

    function pause() {
        if (!running) return;
        if (paused) {
            paused = false;
            interval = setInterval(tick, 1000);
        } else {
            paused = true;
            clearInterval(interval);
        }
        updateButtonStates();
    }

    function reset() {
        clearInterval(interval);
        remaining = TOTAL;
        running   = false;
        paused    = false;
        updateDisplay();
        updateButtonStates();
        if (els.ring) {
            els.ring.style.stroke = 'var(--color-primary)';
        }
    }

    function replay() {
        reset();
        start();
    }

    function autoStart() {
        reset();
        start();
    }

    function updateDisplay() {
        if (els.count) els.count.textContent = String(remaining).padStart(2, '0');

        if (els.ring) {
            const frac   = remaining / TOTAL;
            const offset = CIRCUMF * (1 - frac);
            els.ring.style.strokeDashoffset = offset;

            // Color shift: green → yellow → red
            if (frac > 0.5)      els.ring.style.stroke = 'var(--color-primary)';
            else if (frac > 0.25) els.ring.style.stroke = 'var(--color-warning)';
            else                  els.ring.style.stroke = 'var(--color-danger)';
        }
    }

    function updateButtonStates() {
        if (els.startBtn)  els.startBtn.disabled  = running && !paused;
        if (els.pauseBtn)  els.pauseBtn.disabled  = !running;
        if (els.pauseBtn)  els.pauseBtn.textContent = paused ? 'Resume' : 'Pause';
    }

    function timeUp() {
        updateDisplay();
        updateButtonStates();
        playBeep();
        showToast('Time\'s up! 60 seconds elapsed.', 'info', 5000);
        const section = document.getElementById('timerSection');
        if (section) {
            section.classList.add('loading');
            setTimeout(() => section.classList.remove('loading'), 1000);
        }
    }

    function playBeep() {
        try {
            const ctx  = new (window.AudioContext || window.webkitAudioContext)();
            const gain = ctx.createGain();
            gain.connect(ctx.destination);
            gain.gain.setValueAtTime(0, ctx.currentTime);
            gain.gain.linearRampToValueAtTime(0.3, ctx.currentTime + 0.05);

            // Three short beeps
            [0, 0.35, 0.7].forEach(offset => {
                const osc = ctx.createOscillator();
                osc.connect(gain);
                osc.type = 'sine';
                osc.frequency.setValueAtTime(880, ctx.currentTime + offset);
                osc.start(ctx.currentTime + offset);
                osc.stop(ctx.currentTime + offset + 0.25);
            });

            gain.gain.setValueAtTime(0.3, ctx.currentTime + 0.95);
            gain.gain.linearRampToValueAtTime(0, ctx.currentTime + 1.2);
        } catch (e) {
            // Audio not supported, silently ignore
        }
    }

    return { init, start, pause, reset, replay, autoStart };
})();

document.addEventListener('DOMContentLoaded', () => Timer.init());
