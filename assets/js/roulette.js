/* ============================================================
   roulette.js — Animated roulette wheel with Canvas API
   ============================================================ */

const Roulette = (() => {
    const COLORS = [
        '#6366f1','#8b5cf6','#ec4899','#ef4444','#f97316',
        '#eab308','#22c55e','#14b8a6','#3b82f6','#06b6d4',
        '#a855f7','#f43f5e','#10b981','#f59e0b','#84cc16',
    ];

    let canvas, ctx;
    let topics       = [];
    let rotationDeg  = 0;
    let spinning     = false;
    let animFrame    = null;
    let onComplete   = null;

    function init(canvasId, completeCb) {
        canvas     = document.getElementById(canvasId);
        if (!canvas) return;
        ctx        = canvas.getContext('2d');
        onComplete = completeCb;
        draw();
    }

    function setTopics(newTopics) {
        topics = newTopics;
        draw();
    }

    function draw() {
        if (!canvas) return;
        const size = canvas.width;
        const cx   = size / 2;
        const cy   = size / 2;
        const r    = size / 2 - 4;

        ctx.clearRect(0, 0, size, size);

        if (topics.length === 0) {
            ctx.fillStyle = getComputedStyle(document.documentElement)
                .getPropertyValue('--border').trim() || '#e2e8f0';
            ctx.beginPath();
            ctx.arc(cx, cy, r, 0, 2 * Math.PI);
            ctx.fill();
            ctx.fillStyle = getComputedStyle(document.documentElement)
                .getPropertyValue('--text-muted').trim() || '#64748b';
            ctx.font = `bold 16px Inter, sans-serif`;
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText('No topics yet', cx, cy);
            return;
        }

        const n        = topics.length;
        const segAngle = (2 * Math.PI) / n;
        const offset   = -Math.PI / 2; // Start from top

        ctx.save();
        ctx.translate(cx, cy);
        ctx.rotate(toRad(rotationDeg));

        for (let i = 0; i < n; i++) {
            const start = offset + i * segAngle;
            const end   = start + segAngle;
            const color = COLORS[i % COLORS.length];

            // Segment fill
            ctx.beginPath();
            ctx.moveTo(0, 0);
            ctx.arc(0, 0, r, start, end);
            ctx.closePath();
            ctx.fillStyle = color;
            ctx.fill();

            // Segment border
            ctx.strokeStyle = 'rgba(255,255,255,0.6)';
            ctx.lineWidth   = 2;
            ctx.stroke();

            // Text
            ctx.save();
            ctx.rotate(start + segAngle / 2);

            const maxLen  = 18;
            const label   = topics[i].topic_name.length > maxLen
                ? topics[i].topic_name.substring(0, maxLen - 1) + '…'
                : topics[i].topic_name;

            const fontSize = n <= 8 ? 13 : n <= 16 ? 11 : 9;
            ctx.font        = `600 ${fontSize}px Inter, sans-serif`;
            ctx.fillStyle   = '#fff';
            ctx.textAlign   = 'right';
            ctx.textBaseline = 'middle';
            ctx.shadowColor = 'rgba(0,0,0,0.4)';
            ctx.shadowBlur  = 3;
            ctx.fillText(label, r - 10, 0);
            ctx.restore();
        }

        ctx.restore();

        // Centre circle
        ctx.beginPath();
        ctx.arc(cx, cy, 22, 0, 2 * Math.PI);
        ctx.fillStyle   = '#fff';
        ctx.shadowColor = 'rgba(0,0,0,.2)';
        ctx.shadowBlur  = 8;
        ctx.fill();
        ctx.shadowBlur  = 0;

        ctx.beginPath();
        ctx.arc(cx, cy, 14, 0, 2 * Math.PI);
        ctx.fillStyle = COLORS[0];
        ctx.fill();
    }

    function easeOut(t) {
        return 1 - Math.pow(1 - t, 4);
    }

    function spin() {
        if (spinning || topics.length < 2) return;

        spinning = true;

        // Pre-select winner
        const winnerIdx  = Math.floor(Math.random() * topics.length);
        const segDeg     = 360 / topics.length;
        const winnerCenter = winnerIdx * segDeg + segDeg / 2;

        // targetRotMod: wheel rotation mod 360 that places winner at top
        const targetRotMod = (360 - winnerCenter % 360) % 360;
        const currentMod   = ((rotationDeg % 360) + 360) % 360;

        let extra = targetRotMod - currentMod;
        if (extra <= 0) extra += 360;

        const fullSpins  = (Math.floor(Math.random() * 5) + 8) * 360;
        const finalAngle = rotationDeg + fullSpins + extra;
        const startAngle = rotationDeg;
        const duration   = 5000 + Math.random() * 2000; // 5–7 s
        const startTime  = performance.now();

        function frame(now) {
            const elapsed = now - startTime;
            const t       = Math.min(elapsed / duration, 1);
            rotationDeg   = startAngle + (finalAngle - startAngle) * easeOut(t);
            draw();

            if (t < 1) {
                animFrame = requestAnimationFrame(frame);
            } else {
                rotationDeg = finalAngle;
                draw();
                spinning = false;
                if (onComplete) onComplete(topics[winnerIdx]);
            }
        }

        animFrame = requestAnimationFrame(frame);
    }

    function reset() {
        if (animFrame) cancelAnimationFrame(animFrame);
        spinning    = false;
        rotationDeg = 0;
        draw();
    }

    function isSpinning() { return spinning; }

    function toRad(deg) { return (deg * Math.PI) / 180; }

    return { init, setTopics, spin, reset, isSpinning };
})();
