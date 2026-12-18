/**
 * Sofra Hairline Isometric Figure Engine
 * Inspired by @lucasmarkes/hairline — built on the 10 Hairline craft rules:
 * 01 Fixed rest-pose hit bands (zero flicker)
 * 02 Distance-staggered discrete lift: delay = |i - active| * 45ms
 * 03 Clamped reach & camera fit inside 400x320 viewBox
 * 04 Stroke is the only highlight (.hl-sil.hi)
 * 05 Composed rest pose (gentle staggered explode, top tier highlighted)
 * 06 Honest back-to-front opaque construction with dashed guides behind solids
 * 07 Offscreen sleep via IntersectionObserver + idle loop stop
 * 08 Two clocks: spring (k=100, c=18, m=1) for continuous tilt; 700ms cubic-bezier(.32,.72,0,1) for discrete tier choice
 * 09 Rounded prisms via convex hull of top/bottom rounded rings + single front inner crease
 * 10 Quiet: zero text inside the SVG; terse status readout outside
 */

const NS = 'http://www.w3.org/2000/svg';
const r2 = (n) => Math.round(n * 100) / 100;
const clamp = (v, a, b) => Math.max(a, Math.min(b, v));

function bezier(x1, y1, x2, y2) {
    const cx = 3 * x1;
    const bx = 3 * (x2 - x1) - cx;
    const ax = 1 - cx - bx;
    const cy = 3 * y1;
    const by = 3 * (y2 - y1) - cy;
    const ay = 1 - cy - by;
    const sampleX = (t) => ((ax * t + bx) * t + cx) * t;
    const sampleY = (t) => ((ay * t + by) * t + cy) * t;
    const slopeX = (t) => (3 * ax * t + 2 * bx) * t + cx;
    return (x) => {
        if (x <= 0) return 0;
        if (x >= 1) return 1;
        let t = x;
        for (let i = 0; i < 6; i++) {
            const dx = sampleX(t) - x;
            const d = slopeX(t);
            if (Math.abs(d) < 1e-6) break;
            t -= dx / d;
        }
        return sampleY(clamp(t, 0, 1));
    };
}

const EASE_LIFT = bezier(0.32, 0.72, 0, 1);

function makeSpring(x, opts = {}) {
    return {
        x,
        v: 0,
        t: x,
        k: opts.k ?? 100,
        c: opts.c ?? 18,
        m: opts.m ?? 1,
        eps: opts.eps ?? 0.002,
    };
}

function stepSpring(sp, dt, reduced) {
    if (reduced) {
        sp.x = sp.t;
        sp.v = 0;
        return false;
    }
    const f = -sp.k * (sp.x - sp.t) - sp.c * sp.v;
    sp.v += (f / sp.m) * dt;
    sp.x += sp.v * dt;
    if (Math.abs(sp.x - sp.t) < sp.eps && Math.abs(sp.v) < sp.eps) {
        sp.x = sp.t;
        sp.v = 0;
        return false;
    }
    return true;
}

function makeTween(v, dur = 700) {
    return { from: v, to: v, start: 0, dur };
}

function setTween(tw, to, now, delay = 0, reduced = false) {
    if (tw.to === to) return;
    if (reduced) {
        tw.from = to;
        tw.to = to;
        tw.start = now;
        return;
    }
    tw.from = evalTween(tw, now);
    tw.to = to;
    tw.start = now + delay;
}

function evalTween(tw, now) {
    if (now <= tw.start) return tw.from;
    const p = clamp((now - tw.start) / tw.dur, 0, 1);
    return tw.from + (tw.to - tw.from) * EASE_LIFT(p);
}

function tweenActive(tw, now) {
    return tw.from !== tw.to && now < tw.start + tw.dur;
}

// Isometric camera
function createCamera(azDeg, k, S, ox = 200, oy = 178) {
    const az = (azDeg * Math.PI) / 180;
    const ca = Math.cos(az);
    const sa = Math.sin(az);
    return {
        P(x, y, z) {
            const rx = x * ca - y * sa;
            const ry = x * sa + y * ca;
            return [ox + rx * S, oy + (ry * k - z * Math.sqrt(1 - k * k)) * S];
        },
        front(sample) {
            // Camera looks from (+x, +y) toward origin
            const nrx = sample.nu * ca - sample.nv * sa;
            const nry = sample.nu * sa + sample.nv * ca;
            return nry > -0.15 || nrx > 0.72;
        },
    };
}

// Rounded rectangle ring in world XY
function rrect(u0, v0, u1, v1, r, steps = 5) {
    const cr = Math.min(r, (u1 - u0) / 2, (v1 - v0) / 2);
    const corners = [
        { cx: u1 - cr, cy: v1 - cr, a0: 0, a1: Math.PI / 2 },
        { cx: u0 + cr, cy: v1 - cr, a0: Math.PI / 2, a1: Math.PI },
        { cx: u0 + cr, cy: v0 + cr, a0: Math.PI, a1: (3 * Math.PI) / 2 },
        { cx: u1 - cr, cy: v0 + cr, a0: (3 * Math.PI) / 2, a1: Math.PI * 2 },
    ];
    const pts = [];
    for (const c of corners) {
        for (let i = 0; i <= steps; i++) {
            const a = c.a0 + ((c.a1 - c.a0) * i) / steps;
            pts.push({
                u: c.cx + Math.cos(a) * cr,
                v: c.cy + Math.sin(a) * cr,
                nu: Math.cos(a),
                nv: Math.sin(a),
            });
        }
    }
    return pts;
}

// Monotone chain 2D convex hull
function convexHull(points) {
    const pts = points.slice().sort((a, b) => (a[0] === b[0] ? a[1] - b[1] : a[0] - b[0]));
    if (pts.length <= 2) return pts;
    const cross = (o, a, b) => (a[0] - o[0]) * (b[1] - o[1]) - (a[1] - o[1]) * (b[0] - o[0]);
    const lower = [];
    for (const p of pts) {
        while (lower.length >= 2 && cross(lower[lower.length - 2], lower[lower.length - 1], p) <= 0) lower.pop();
        lower.push(p);
    }
    const upper = [];
    for (let i = pts.length - 1; i >= 0; i--) {
        const p = pts[i];
        while (upper.length >= 2 && cross(upper[upper.length - 2], upper[upper.length - 1], p) <= 0) upper.pop();
        upper.push(p);
    }
    lower.pop();
    upper.pop();
    return lower.concat(upper);
}

function polyPath(pts) {
    if (!pts.length) return '';
    return `M${r2(pts[0][0])},${r2(pts[0][1])}` + pts.slice(1).map((p) => `L${r2(p[0])},${r2(p[1])}`).join('') + 'Z';
}

function openPath(pts) {
    if (pts.length < 2) return '';
    return `M${r2(pts[0][0])},${r2(pts[0][1])}` + pts.slice(1).map((p) => `L${r2(p[0])},${r2(p[1])}`).join('');
}

function prismPaths(P, ring, inner, z0, z1) {
    const bot = ring.map((s) => P(s.u, s.v, z0));
    const top = ring.map((s) => P(s.u, s.v, z1));
    const sil = polyPath(convexHull(bot.concat(top)));
    // Front-facing inner crease on the top face (bottom-front arc from right to left)
    const frontSamples = [];
    for (const s of inner) {
        if (s.nu + s.nv > -0.1) frontSamples.push(P(s.u, s.v, z1));
    }
    const crease = openPath(frontSamples);
    return { sil, crease };
}

function mk(tag, attrs, parent) {
    const el = document.createElementNS(NS, tag);
    for (const [k, v] of Object.entries(attrs || {})) {
        el.setAttribute(k, String(v));
    }
    if (parent) parent.appendChild(el);
    return el;
}

export function mountSofraHairline(container) {
    if (!container || container.dataset.hlMounted) return null;
    container.dataset.hlMounted = '1';

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const readEl = container.querySelector('[data-hl-read]');
    const tourBtn = container.querySelector('[data-hl-tour]');
    const stageEl = container.querySelector('[data-hl-stage]') || container;

    const svg = mk('svg', {
        viewBox: '0 0 400 320',
        role: 'img',
        'aria-label': 'Interactive isometric Sofra 3-tier surplus meal carrier',
    }, stageEl);

    // 3 Tiers + Baseplate (back-to-front vertical stack)
    const TIERS = [
        { id: 'base', label: '01 · kitchen prep', half: 54, r: 13, h: 15, restZ: 6, dotCount: 1 },
        { id: 'mid', label: '02 · live route', half: 50, r: 12, h: 15, restZ: 28, dotCount: 2 },
        { id: 'top', label: '03 · 6-digit handoff', half: 46, r: 11, h: 14, restZ: 51, dotCount: 3 },
    ];

    // Static ground plate + dashed alignment guides behind tiers
    const groundGroup = mk('g', {}, svg);
    const groundSil = mk('path', { class: 'hl-sil' }, groundGroup);
    const groundCr = mk('path', { class: 'hl-cr' }, groundGroup);
    const guidesGroup = mk('g', {}, svg);
    const guidePaths = [0, 1, 2, 3].map(() => mk('path', { class: 'hl-dash' }, guidesGroup));

    const tierNodes = TIERS.map((t) => {
        const g = mk('g', {}, svg);
        const sil = mk('path', { class: 'hl-sil' }, g);
        const cr = mk('path', { class: 'hl-cr' }, g);
        const dots = Array.from({ length: t.dotCount }, () => mk('circle', { r: 2.1, class: 'hl-dot' }, g));
        return { g, sil, cr, dots };
    });

    // Top handle arch (drawn on top of tier 3)
    const handleGroup = mk('g', {}, svg);
    const handleOuter = mk('path', { class: 'hl-cr' }, handleGroup);

    // State: two clocks (spring for continuous camera azimuth/tilt, tween for discrete tier lift)
    const azSpring = makeSpring(45, { k: 100, c: 18, m: 1 });
    const elevSpring = makeSpring(0.5, { k: 100, c: 18, m: 1 });
    const zTweens = TIERS.map((t) => makeTween(t.restZ, 700));
    const groundRing = rrect(-66, -66, 66, 66, 16, 5);
    const groundInner = rrect(-63.8, -63.8, 63.8, 63.8, 13.8, 5);
    const tierRings = TIERS.map((t) => ({
        ring: rrect(-t.half, -t.half, t.half, t.half, t.r, 5),
        inner: rrect(-t.half + 2.1, -t.half + 2.1, t.half - 2.1, t.half - 2.1, t.r - 2.1, 5),
    }));

    let activeIdx = -1; // -1 = rest (top tier carries the rest highlight)
    let visible = true;
    let rafId = null;
    let lastTs = 0;
    let tourTimer = null;

    // Fixed rest-pose vertical bands in viewBox Y (Rule 01: hit areas never move)
    const HIT_BANDS = [
        { idx: 2, yMin: 50, yMax: 132 }, // Top tier
        { idx: 1, yMin: 132, yMax: 190 }, // Middle tier
        { idx: 0, yMin: 190, yMax: 256 }, // Bottom tier
    ];

    function setActive(idx, now) {
        if (activeIdx === idx) return;
        activeIdx = idx;
        if (readEl) {
            readEl.textContent = idx === -1 ? 'rest · 3 tiers' : TIERS[idx].label;
        }
        TIERS.forEach((t, i) => {
            let targetZ = t.restZ;
            if (idx !== -1) {
                if (i === idx) targetZ = t.restZ + 14;
                else if (i > idx) targetZ = t.restZ + 22;
                else targetZ = Math.max(4, t.restZ - 2);
            }
            const delay = idx === -1 ? Math.abs(i - 1) * 40 : Math.abs(i - idx) * 45;
            setTween(zTweens[i], targetZ, now, delay, reduced);
        });
        wake();
    }

    function render(now) {
        const C = createCamera(azSpring.x, elevSpring.x, 1.56, 200, 212);
        const P = C.P;

        // Ground plate
        const gp = prismPaths(P, groundRing, groundInner, -6, 0);
        groundSil.setAttribute('d', gp.sil);
        groundCr.setAttribute('d', gp.crease);

        const zs = zTweens.map((tw) => evalTween(tw, now));
        const topZ = zs[2] + TIERS[2].h;

        // Vertical dashed alignment guides behind tiers
        const corners = [
            [-42, -42],
            [42, -42],
            [-42, 42],
            [42, 42],
        ];
        corners.forEach(([cx, cy], idx) => {
            const p0 = P(cx, cy, 0);
            const p1 = P(cx, cy, topZ);
            guidePaths[idx].setAttribute('d', `M${r2(p0[0])},${r2(p0[1])}L${r2(p1[0])},${r2(p1[1])}`);
        });

        // Paint 3 tiers strictly bottom-to-top (back-to-front)
        const hiIdx = activeIdx === -1 ? 2 : activeIdx;
        TIERS.forEach((t, i) => {
            const z0 = zs[i];
            const z1 = z0 + t.h;
            const paths = prismPaths(P, tierRings[i].ring, tierRings[i].inner, z0, z1);
            const node = tierNodes[i];
            node.sil.setAttribute('d', paths.sil);
            node.cr.setAttribute('d', paths.crease);
            const isHi = i === hiIdx;
            node.sil.classList.toggle('hi', isHi);

            // Quiet dot code on top lid surface (Rule 10: geometry instead of text)
            const span = (t.dotCount - 1) * 10;
            node.dots.forEach((dot, dIdx) => {
                const offset = -span / 2 + dIdx * 10;
                const [dx, dy] = P(offset, offset * 0.25, z1);
                dot.setAttribute('cx', r2(dx));
                dot.setAttribute('cy', r2(dy));
                dot.classList.toggle('hi', isHi);
            });
        });

        // Carrier handle arch over the top tier
        const hBase = zs[2] + TIERS[2].h;
        const hPts = [];
        for (let s = 0; s <= 12; s++) {
            const u = -22 + (44 * s) / 12;
            const archZ = hBase + Math.sin((s / 12) * Math.PI) * 18;
            hPts.push(P(u, -u * 0.15, archZ));
        }
        handleOuter.setAttribute('d', openPath(hPts));
    }

    function tick(ts) {
        rafId = null;
        if (!visible) return;
        const dt = lastTs ? Math.min((ts - lastTs) / 1000, 0.05) : 0.016;
        lastTs = ts;

        const m1 = stepSpring(azSpring, dt, reduced);
        const m2 = stepSpring(elevSpring, dt, reduced);
        const m3 = zTweens.some((tw) => tweenActive(tw, ts));

        render(ts);

        if (m1 || m2 || m3) {
            rafId = requestAnimationFrame(tick);
        } else {
            lastTs = 0;
        }
    }

    function wake() {
        if (!visible || rafId) return;
        rafId = requestAnimationFrame(tick);
    }

    function toViewBox(clientX, clientY) {
        const rect = svg.getBoundingClientRect();
        if (!rect.width || !rect.height) return [200, 160];
        return [
            ((clientX - rect.left) / rect.width) * 400,
            ((clientY - rect.top) / rect.height) * 320,
        ];
    }

    function onPointerMove(e) {
        if (tourTimer) stopTour();
        const [vx, vy] = toViewBox(e.clientX, e.clientY);
        // Subtle clamped camera orbit following pointer
        azSpring.t = clamp(45 + ((vx - 200) / 200) * 9, 36, 54);
        elevSpring.t = clamp(0.5 + ((vy - 160) / 160) * 0.06, 0.44, 0.56);

        let hit = -1;
        if (vx >= 70 && vx <= 330) {
            for (const b of HIT_BANDS) {
                if (vy >= b.yMin && vy < b.yMax) {
                    hit = b.idx;
                    break;
                }
            }
        }
        setActive(hit, performance.now());
        wake();
    }

    function onPointerLeave() {
        if (tourTimer) return;
        azSpring.t = 45;
        elevSpring.t = 0.5;
        setActive(-1, performance.now());
        wake();
    }

    function stopTour() {
        if (tourTimer) {
            clearTimeout(tourTimer);
            tourTimer = null;
        }
        if (tourBtn) tourBtn.setAttribute('aria-pressed', 'false');
    }

    function playTour() {
        stopTour();
        if (tourBtn) tourBtn.setAttribute('aria-pressed', 'true');
        const stops = [
            { idx: 0, az: 39, el: 0.53, wait: 1050 },
            { idx: 1, az: 46, el: 0.49, wait: 1050 },
            { idx: 2, az: 52, el: 0.46, wait: 1150 },
            { idx: -1, az: 45, el: 0.5, wait: 0 },
        ];
        let step = 0;
        const run = () => {
            const s = stops[step];
            azSpring.t = s.az;
            elevSpring.t = s.el;
            setActive(s.idx, performance.now());
            wake();
            step++;
            if (step < stops.length) {
                tourTimer = setTimeout(run, s.wait);
            } else {
                tourTimer = null;
                if (tourBtn) tourBtn.setAttribute('aria-pressed', 'false');
            }
        };
        run();
    }

    svg.addEventListener('pointermove', onPointerMove);
    svg.addEventListener('pointerleave', onPointerLeave);
    if (tourBtn) {
        tourBtn.addEventListener('click', () => {
            if (tourTimer) stopTour();
            else playTour();
        });
    }

    // Rule 07: Sleep offscreen
    const io = new IntersectionObserver(
        (entries) => {
            visible = entries[0]?.isIntersecting ?? true;
            if (visible) wake();
        },
        { threshold: 0.05 }
    );
    io.observe(container);

    // Initial composed rest frame
    render(performance.now());

    return {
        playTour,
        destroy() {
            stopTour();
            io.disconnect();
            if (rafId) cancelAnimationFrame(rafId);
            svg.removeEventListener('pointermove', onPointerMove);
            svg.removeEventListener('pointerleave', onPointerLeave);
        },
    };
}

export function initSofraHairlines() {
    document.querySelectorAll('[data-hairline-sofra]').forEach((el) => {
        mountSofraHairline(el);
    });
}
