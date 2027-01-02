/* HRZPLAY — centered living dot matrix */
function mountMatrix(area) {
    if (area.dataset.matrixMounted) return;
    const canvas = area.querySelector('.hfp-matrix');
    const ctx = canvas?.getContext('2d');
    const background = document.createElement('canvas');
    const bg = background.getContext('2d');
    const mask = document.createElement('canvas');
    const ink = mask.getContext('2d', { willReadFrequently: true });
    if (!ctx || !ink || !bg) return;
    area.dataset.matrixMounted = 'true';
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    let w = 0, h = 0, points = [], raf = 0, visible = false;
    let pixelRatio = 0;
    const compact = matchMedia('(max-width: 960px)');
    let mx = -10000, my = -10000, last = -Infinity;
    function draw(t) {
        ctx.clearRect(0, 0, w, h);
        ctx.drawImage(background, 0, 0, w, h);
        const interactive = mx >= 0 && my >= 0 && !motion.matches;
        const scanX = t * .08 % (w + 200) - 100;
        for (const p of points) {
            // Background dots are cached; only lettering and nearby interactive dots animate.
            if (!p.on && !interactive && Math.abs(p.dx) + Math.abs(p.dy) < .05) continue;
            if (!p.on && interactive && Math.abs(p.x - mx) > 85 && Math.abs(p.dx) + Math.abs(p.dy) < .05) continue;
            const dx = p.x - mx, dy = p.y - my;
            const d = Math.hypot(dx, dy);
            if (!p.on && d >= 85 && Math.abs(p.dx) + Math.abs(p.dy) < .05) continue;
            const a = motion.matches ? 0 : Math.max(0, 1 - d / 85);
            const wave = !p.on || motion.matches ? .5 : (Math.sin(p.x * .025 + p.y * .018 - t * .002) + 1) / 2;
            const scan = !p.on || motion.matches ? 0 : Math.exp(-Math.pow((p.x - scanX) / 55, 2));
            p.dx += (dx / (d || 1) * a * a * 12 - p.dx) * .18;
            p.dy += (dy / (d || 1) * a * a * 12 - p.dy) * .18;
            const alpha = p.on ? .8 + wave * .7 + scan * .10 + a * .15 : .012 + a * .05;
            ctx.fillStyle = `rgba(75,115,130,${Math.min(1, alpha)})`;
            ctx.beginPath();
            ctx.arc(p.x + p.dx, p.y + p.dy, p.on ? 1 + wave * .4 + scan * .3 : .5 + a * .5, 0, Math.PI * 2);
            ctx.fill();
        }
    }
    function resize() {
        const nextW = Math.round(area.clientWidth), nextH = Math.round(area.clientHeight);
        if (!nextW || !nextH) return;
        const dpr = Math.min(devicePixelRatio || 1, compact.matches ? 1.5 : 2,
            Math.sqrt(1800000 / (nextW * nextH)));
        if (w === nextW && h === nextH && pixelRatio === dpr) return;
        w = nextW; h = nextH; pixelRatio = dpr;
        canvas.width = Math.round(w * dpr); canvas.height = Math.round(h * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        background.width = canvas.width; background.height = canvas.height;
        bg.setTransform(dpr, 0, 0, dpr, 0, 0);
        mask.width = w; mask.height = h;
        const word = 'HRZPLAY';
        ink.font = '900 100px Arial, sans-serif';
        const base = ink.measureText(word);
        const size = Math.min(w * .94 / base.width * 100, h * .76 / (base.actualBoundingBoxAscent + base.actualBoundingBoxDescent || 100) * 100);
        ink.font = `900 ${size}px Arial, sans-serif`;
        ink.textAlign = 'left'; ink.textBaseline = 'alphabetic';
        const m = ink.measureText(word);
        ink.fillStyle = '#fff';
        ink.fillText(word, w / 2 + (m.actualBoundingBoxLeft - m.actualBoundingBoxRight) / 2, h / 2 + (m.actualBoundingBoxAscent - m.actualBoundingBoxDescent) / 2);
        const data = ink.getImageData(0, 0, w, h).data;
        points = [];
        const step = Math.max(w < 500 ? 4 : 5, Math.ceil(Math.sqrt(w * h / 8500)));
        for (let y = Math.floor(step / 2); y < h; y += step) {
            for (let x = Math.floor(step / 2); x < w; x += step) {
                points.push({ x, y, on: data[(y * w + x) * 4 + 3] > 128, dx: 0, dy: 0 });
            }
        }
        bg.fillStyle = 'rgba(75,115,130,.012)';
        bg.beginPath();
        for (const p of points) {
            if (p.on) continue;
            bg.moveTo(p.x + .5, p.y);
            bg.arc(p.x, p.y, .5, 0, Math.PI * 2);
        }
        bg.fill();
        draw(performance.now());
    }
    function loop(t) {
        raf = 0;
        if (!visible || document.hidden || motion.matches) return;
        if (t - last >= (compact.matches ? 50 : 32)) { draw(t); last = t; }
        raf = requestAnimationFrame(loop);
    }
    function sync() {
        if (raf) cancelAnimationFrame(raf);
        raf = 0;
        if (visible && !document.hidden && !motion.matches) raf = requestAnimationFrame(loop);
        else if (motion.matches) { points.forEach(p => { p.dx = p.dy = 0; }); draw(0); }
    }
    area.addEventListener('pointermove', e => {
        if (motion.matches || e.pointerType === 'touch') return;
        const rect = area.getBoundingClientRect(); mx = e.clientX - rect.left; my = e.clientY - rect.top;
    }, { passive: true });
    area.addEventListener('pointerleave', () => { mx = my = -10000; });
    new ResizeObserver(resize).observe(area);
    new IntersectionObserver(entries => { visible = entries[0].isIntersecting; sync(); }).observe(area);
    document.addEventListener('visibilitychange', sync);
    motion.addEventListener('change', sync);
    compact.addEventListener('change', resize);
    window.addEventListener('resize', resize, { passive: true });
    resize();
}
export function initFooterMatrix() {
    document.querySelectorAll('[data-footer-matrix]').forEach(mountMatrix);
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initFooterMatrix, { once: true });
else initFooterMatrix();
