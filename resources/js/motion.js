/**
 * Sofra Motion Engine (Bangla-aware count-up, smooth scroll reveals, sticky header)
 */

const prefersReducedMotion = () =>
    window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const BN_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
export const toBn = (val) => String(val).replace(/\d/g, (d) => BN_DIGITS[Number(d)]);
window.toBn = toBn;

export function initReveals() {
    const els = document.querySelectorAll('[data-reveal]');
    if (!els.length) return;

    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        els.forEach((el) => el.classList.add('is-revealed'));
        return;
    }

    document.documentElement.classList.add('js-motion');

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    const el = entry.target;
                    const delay = el.getAttribute('data-reveal-delay');
                    if (delay) el.style.setProperty('--reveal-delay', `${delay}ms`);
                    el.classList.add('is-revealed');
                    observer.unobserve(el);
                }
            });
        },
        { threshold: 0.04 }
    );

    els.forEach((el) => observer.observe(el));

    // Safety net: ensure above-the-fold or missed elements never stay hidden
    setTimeout(() => {
        els.forEach((el) => {
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight * 1.1) {
                el.classList.add('is-revealed');
            }
        });
    }, 600);
}

export function initCounters() {
    const els = document.querySelectorAll('[data-count]');
    if (!els.length) return;

    const formatNumber = (val, decimals, suffix, prefix) => {
        const raw = decimals > 0 ? val.toFixed(decimals) : Math.round(val).toLocaleString('en-US');
        return `${prefix}${toBn(raw)}${suffix}`;
    };

    const animate = (el) => {
        const target = parseFloat(el.getAttribute('data-count'));
        if (Number.isNaN(target)) return;
        const decimals = parseInt(el.getAttribute('data-count-decimals') || '0', 10);
        const suffix = el.getAttribute('data-count-suffix') || '';
        const prefix = el.getAttribute('data-count-prefix') || '';

        if (prefersReducedMotion() || target === 0) {
            el.textContent = formatNumber(target, decimals, suffix, prefix);
            return;
        }

        const duration = 900;
        const start = performance.now();
        const easeOutQuart = (t) => 1 - Math.pow(1 - t, 4);

        const frame = (now) => {
            const p = Math.min((now - start) / duration, 1);
            el.textContent = formatNumber(target * easeOutQuart(p), decimals, suffix, prefix);
            if (p < 1) requestAnimationFrame(frame);
            else el.textContent = formatNumber(target, decimals, suffix, prefix);
        };
        requestAnimationFrame(frame);
    };

    if (!('IntersectionObserver' in window)) {
        els.forEach(animate);
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    animate(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.2 }
    );

    els.forEach((el) => observer.observe(el));
}

export function initScrollHeader() {
    const headers = document.querySelectorAll('[data-scroll-header]');
    if (!headers.length) return;

    const update = () => {
        const scrolled = window.scrollY > 8;
        headers.forEach((h) => h.classList.toggle('sofra-header-scrolled', scrolled));
    };

    window.addEventListener('scroll', update, { passive: true });
    update();
}

export function initMotion() {
    initReveals();
    initCounters();
    initScrollHeader();
}
