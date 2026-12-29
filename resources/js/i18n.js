import rawDict from './i18n-dict.json';

const BN_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
const BN_CHAR_RE = /[\u0980-\u09FF]/;

const originalTextNodes = new WeakMap();
const originalAttrs = new WeakMap();
let originalTitle = null;

// Build sorted entries (longest first) for reliable phrase replacement
const exactMap = new Map();
const sortedEntries = [];

for (const [bn, en] of Object.entries(rawDict)) {
    if (!bn || !en) continue;
    const cleanBn = bn.trim();
    exactMap.set(cleanBn, en);
    sortedEntries.push([cleanBn, en]);
}
sortedEntries.sort((a, b) => b[0].length - a[0].length);

// Build a single compiled RegExp for fast single-pass multi-phrase replacement
function escapeRegex(s) {
    return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

const phraseEntries = sortedEntries.filter(([bn]) => bn.length >= 2);
const phraseRegex = phraseEntries.length
    ? new RegExp(phraseEntries.map(([bn]) => escapeRegex(bn)).join('|'), 'g')
    : null;

function bnDigitsToEn(str) {
    return str.replace(/[০-৯]/g, (d) => String(BN_DIGITS.indexOf(d)));
}

function translateToEn(text) {
    if (!text || !BN_CHAR_RE.test(text)) return text;

    const leading = text.match(/^\s*/)?.[0] ?? '';
    const trailing = text.match(/\s*$/)?.[0] ?? '';
    const core = text.trim();

    if (exactMap.has(core)) {
        return leading + exactMap.get(core) + trailing;
    }

    let out = core;
    if (phraseRegex) {
        out = out.replace(phraseRegex, (match) => exactMap.get(match) ?? match);
    }

    // Also normalize Bangla punctuation (dari -> period) & Bangla digits
    out = bnDigitsToEn(out).replace(/।/g, '.');
    return leading + out + trailing;
}

const ATTRS = ['placeholder', 'title', 'aria-label'];
const SKIP_TAGS = new Set(['SCRIPT', 'STYLE', 'NOSCRIPT', 'CODE', 'PRE']);

function translateElementAttrs(el, lang) {
    if (el.hasAttribute('data-no-i18n')) return;
    let saved = originalAttrs.get(el);
    if (!saved) {
        saved = {};
        for (const attr of ATTRS) {
            const val = el.getAttribute(attr);
            if (val && BN_CHAR_RE.test(val)) {
                saved[attr] = val;
            }
        }
        if (el.tagName === 'INPUT' && (el.type === 'submit' || el.type === 'button') && el.value && BN_CHAR_RE.test(el.value)) {
            saved.value = el.value;
        }
        if (Object.keys(saved).length > 0) {
            originalAttrs.set(el, saved);
        }
    }
    if (!saved) return;

    for (const [attr, origVal] of Object.entries(saved)) {
        const nextVal = lang === 'en' ? translateToEn(origVal) : origVal;
        if (attr === 'value') {
            if (el.value !== nextVal) el.value = nextVal;
        } else if (el.getAttribute(attr) !== nextVal) {
            el.setAttribute(attr, nextVal);
        }
    }
}

function translateTextNode(node, lang) {
    const parent = node.parentElement;
    if (!parent || SKIP_TAGS.has(parent.tagName) || parent.closest('[data-no-i18n]')) return;

    const current = node.nodeValue;
    if (!current || !current.trim()) return;

    if (!originalTextNodes.has(node)) {
        if (!BN_CHAR_RE.test(current)) return;
        originalTextNodes.set(node, current);
    }

    const orig = originalTextNodes.get(node);
    const target = lang === 'en' ? translateToEn(orig) : orig;
    if (node.nodeValue !== target) {
        node.nodeValue = target;
    }
}

function walkAndTranslate(root, lang) {
    if (!root) return;
    if (root.nodeType === Node.TEXT_NODE) {
        translateTextNode(root, lang);
        return;
    }
    if (root.nodeType !== Node.ELEMENT_NODE && root.nodeType !== Node.DOCUMENT_NODE) return;

    if (root.nodeType === Node.ELEMENT_NODE) {
        if (SKIP_TAGS.has(root.tagName) || root.hasAttribute('data-no-i18n')) return;
        translateElementAttrs(root, lang);
    }

    const walker = document.createTreeWalker(
        root,
        NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT,
        null
    );

    let node;
    while ((node = walker.nextNode())) {
        if (node.nodeType === Node.TEXT_NODE) {
            translateTextNode(node, lang);
        } else if (node.nodeType === Node.ELEMENT_NODE) {
            translateElementAttrs(node, lang);
        }
    }
}

let currentLocale = 'bn';
let observer = null;
let isApplying = false;

function updateToggleButtons(lang) {
    document.querySelectorAll('[data-lang-toggle]').forEach((btn) => {
        btn.setAttribute('data-locale', lang);
        const bnSpan = btn.querySelector('[data-lang-pill="bn"]');
        const enSpan = btn.querySelector('[data-lang-pill="en"]');
        if (bnSpan && enSpan) {
            if (lang === 'en') {
                bnSpan.className = 'px-2 py-0.5 rounded-full text-xs font-bold text-gray-500 transition-colors';
                enSpan.className = 'px-2 py-0.5 rounded-full text-xs font-bold bg-tgtg-teal text-white shadow-sm transition-colors';
            } else {
                bnSpan.className = 'px-2 py-0.5 rounded-full text-xs font-bold bg-tgtg-teal text-white shadow-sm transition-colors';
                enSpan.className = 'px-2 py-0.5 rounded-full text-xs font-bold text-gray-500 transition-colors';
            }
        }
    });
}

export function applyLocale(lang, persist = false) {
    const next = lang === 'en' ? 'en' : 'bn';
    currentLocale = next;
    window.__SOFRA_LOCALE = next;
    document.documentElement.lang = next;

    if (originalTitle === null) {
        originalTitle = document.title;
    }
    document.title = next === 'en' ? translateToEn(originalTitle) : originalTitle;

    isApplying = true;
    try {
        walkAndTranslate(document.body, next);
    } finally {
        isApplying = false;
    }

    updateToggleButtons(next);

    if (persist) {
        try {
            localStorage.setItem('sofra_locale', next);
        } catch {}
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        fetch(`/locale/${next}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token || '',
                'Accept': 'application/json',
            },
        }).catch(() => {});
    }

    window.dispatchEvent(new CustomEvent('sofra:locale-changed', { detail: { locale: next } }));
}

export function toggleLocale() {
    applyLocale(currentLocale === 'en' ? 'bn' : 'en', true);
}

export function initI18n() {
    let initial = window.__SOFRA_LOCALE || 'bn';
    try {
        const stored = localStorage.getItem('sofra_locale');
        if (stored === 'en' || stored === 'bn') {
            initial = stored;
        }
    } catch {}

    window.sofraToggleLocale = toggleLocale;
    window.sofraSetLocale = (l) => applyLocale(l, true);
    window.sofraTranslate = (str) => (currentLocale === 'en' ? translateToEn(String(str ?? '')) : String(str ?? ''));

    // Override toBn helper so dynamic counters/map pins respect active language!
    const origToBn = window.toBn;
    window.toBn = (val) => {
        if (currentLocale === 'en') {
            return bnDigitsToEn(String(val ?? ''));
        }
        return origToBn ? origToBn(val) : String(val ?? '');
    };

    applyLocale(initial, false);

    // Observe dynamic DOM additions (Alpine filters, Leaflet popups, modals, drawers)
    if (!observer && document.body) {
        observer = new MutationObserver((mutations) => {
            if (isApplying || currentLocale !== 'en') return;
            isApplying = true;
            try {
                for (const m of mutations) {
                    if (m.type === 'childList') {
                        for (const added of m.addedNodes) {
                            walkAndTranslate(added, 'en');
                        }
                    } else if (m.type === 'characterData' && m.target.nodeType === Node.TEXT_NODE) {
                        const val = m.target.nodeValue;
                        if (val && BN_CHAR_RE.test(val)) {
                            originalTextNodes.set(m.target, val);
                            translateTextNode(m.target, 'en');
                        }
                    }
                }
            } finally {
                isApplying = false;
            }
        });
        observer.observe(document.body, { childList: true, subtree: true, characterData: true });
    }
}
