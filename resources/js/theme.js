/* Mode gelap + animasi perpindahan "cairan".
   - Pilihan disimpan di localStorage (kunci "torque-theme"); belum memilih = ikut sistem.
   - Atribut data-theme pertama kali dipasang skrip inline di <head> (anti kilatan).
   - Perpindahan: warna mode tujuan menyebar dari tombol yang diklik dengan tepi bergelombang.
     Memakai document.startViewTransition() + clip-path pada ::view-transition-new(root);
     tanpa View Transitions dipakai lapisan (overlay) dengan animasi yang sama. */

const KEY = 'torque-theme';
const DURATION = 1250; // ms; samakan dengan html.theme-vt::view-transition-group(root) di CSS (1350ms, sedikit lebih panjang)
const root = document.documentElement;
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const systemDark = window.matchMedia('(prefers-color-scheme: dark)');
const buttons = () => document.querySelectorAll('[data-theme-toggle]');

const current = () => (root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light');

function stored() {
    try {
        const v = localStorage.getItem(KEY);
        return v === 'dark' || v === 'light' ? v : null;
    } catch {
        return null;
    }
}

function save(theme) {
    try { localStorage.setItem(KEY, theme); } catch { /* mode privat / penyimpanan penuh: abaikan */ }
}

function apply(theme) {
    root.setAttribute('data-theme', theme);
    sync();
}

function sync() {
    const isDark = current() === 'dark';
    buttons().forEach((b) => b.setAttribute('aria-pressed', String(isDark)));
}

/* ---------- Bentuk cairan ---------- */

const easeInOutCubic = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);

/* Kumpulan bingkai polygon(): lingkaran yang membesar dari (cx, cy) dengan tepi
   bergelombang (tiga gelombang bertumpuk yang bergeser fasenya), sampai menutup layar. */
function liquidFrames(cx, cy, w, h, steps = 44, points = 96) {
    const far = Math.max(Math.hypot(cx, cy), Math.hypot(w - cx, cy), Math.hypot(cx, h - cy), Math.hypot(w - cx, h - cy));
    const frames = [];
    for (let i = 0; i <= steps; i++) {
        const t = i / steps;
        const radius = far * 1.03 * easeInOutCubic(t);
        const amp = 0.15 * Math.pow(Math.sin(Math.PI * t), 0.85); // 0 di awal dan akhir -> berakhir sebagai lingkaran penuh
        const ph = t * Math.PI * 2.4;
        const pts = [];
        for (let k = 0; k < points; k++) {
            const a = (k / points) * Math.PI * 2;
            const wobble = 0.55 * Math.sin(3 * a + ph) + 0.3 * Math.sin(5 * a - 1.7 * ph + 1) + 0.15 * Math.sin(8 * a + 2.3 * ph + 2);
            const r = radius * (1 + amp * wobble);
            pts.push(`${(cx + r * Math.cos(a)).toFixed(1)}px ${(cy + r * Math.sin(a)).toFixed(1)}px`);
        }
        frames.push({ clipPath: `polygon(${pts.join(',')})` });
    }
    return frames;
}

/* ---------- Jalur 1: View Transitions ---------- */
async function viaViewTransition(next, x, y) {
    root.classList.add('theme-vt');
    const transition = document.startViewTransition(() => apply(next));
    try {
        await transition.ready;
        root.animate(
            { clipPath: liquidFrames(x, y, window.innerWidth, window.innerHeight).map((f) => f.clipPath) },
            { duration: DURATION, easing: 'linear', pseudoElement: '::view-transition-new(root)' },
        );
    } catch {
        /* transisi dilewati browser: tema tetap berganti lewat callback */
    }
    try { await transition.finished; } catch { /* abaikan */ }
    root.classList.remove('theme-vt');
}

/* ---------- Jalur 2: lapisan cadangan ---------- */
async function viaOverlay(next, x, y) {
    const frames = liquidFrames(x, y, window.innerWidth, window.innerHeight);
    const veil = document.createElement('div');
    veil.className = 'theme-veil';
    veil.setAttribute('data-theme', next); // memakai token warna mode tujuan
    veil.setAttribute('aria-hidden', 'true');
    veil.style.clipPath = frames[0].clipPath;
    document.body.appendChild(veil);
    try {
        await veil.animate(frames, { duration: DURATION, easing: 'linear', fill: 'forwards' }).finished;
        apply(next);
        await veil.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 240, easing: 'ease-out', fill: 'forwards' }).finished;
    } catch {
        apply(next);
    } finally {
        veil.remove();
    }
}

let busy = false;

async function toggle(button) {
    if (busy) return; // satu perpindahan pada satu waktu
    const next = current() === 'dark' ? 'light' : 'dark';
    save(next);

    if (reduceMotion.matches) {
        apply(next);
        return;
    }

    busy = true;
    buttons().forEach((b) => b.setAttribute('aria-busy', 'true'));
    const rect = button.getBoundingClientRect();
    const x = rect.left + rect.width / 2;
    const y = rect.top + rect.height / 2;
    try {
        if (typeof document.startViewTransition === 'function') await viaViewTransition(next, x, y);
        else await viaOverlay(next, x, y);
    } finally {
        if (current() !== next) apply(next); // jaring pengaman
        buttons().forEach((b) => b.removeAttribute('aria-busy'));
        busy = false;
    }
}

document.addEventListener('click', (e) => {
    const button = e.target.closest('[data-theme-toggle]');
    if (button) toggle(button);
});

// Belum pernah memilih: ikuti perubahan tema sistem.
systemDark.addEventListener?.('change', (e) => {
    if (!stored() && !busy) apply(e.matches ? 'dark' : 'light');
});

// Tab lain mengganti tema: ikuti.
window.addEventListener('storage', (e) => {
    if (e.key === KEY && (e.newValue === 'dark' || e.newValue === 'light') && !busy) apply(e.newValue);
});

sync();
