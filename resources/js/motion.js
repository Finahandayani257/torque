/* Animasi saat halaman dibuka: count-up angka. (Stagger, grafik batang, kilau, dan transisi
   antarhalaman murni CSS; lihat bagian "Animasi saat halaman dibuka" di app.css.)
   Hanya berjalan bila <html> punya kelas "anim" (dipasang skrip di <head>, tidak ada bila
   pengguna memilih "kurangi gerakan"). Tanpa kelas itu angka tetap apa adanya dari server. */

const root = document.documentElement;
const SLOW = parseFloat(getComputedStyle(root).getPropertyValue('--slow')) || 1;

/* ---------- Halaman dimuat ulang oleh filter otomatis: tanpa animasi masuk ---------- */
const markQuiet = () => {
    try { sessionStorage.setItem('torque-quiet', String(Date.now())); } catch { /* abaikan */ }
};
document.querySelectorAll('form[data-autosubmit]').forEach((form) => {
    form.addEventListener('input', markQuiet);
    form.addEventListener('change', markQuiet);
});
document.querySelectorAll('select[data-autosubmit-select]').forEach((s) => s.addEventListener('change', markQuiet));

// Transisi antarhalaman (Chrome/Edge) juga dilewati untuk muat ulang seperti itu.
window.addEventListener('pageswap', (e) => {
    try {
        const t = Number(sessionStorage.getItem('torque-quiet')) || 0;
        if (e.viewTransition && t && Date.now() - t < 6000) e.viewTransition.skipTransition();
    } catch { /* abaikan */ }
});

/* ---------- Count-up ---------- */
// Angka berformat Indonesia: 18.420.000 (titik = pemisah ribuan) atau bilangan polos.
const NUMBER = /-?\d{1,3}(?:\.\d{3})+(?![\d])|-?\d+(?![\d])/;
const group = (n) => String(Math.abs(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
const easeOut = (t) => 1 - Math.pow(1 - t, 3);

function prepare(el) {
    // Cari simpul teks pertama yang memuat angka (satuan di <small> dan sejenisnya dibiarkan).
    for (const node of el.childNodes) {
        if (node.nodeType !== Node.TEXT_NODE) continue;
        const text = node.data;
        const m = NUMBER.exec(text);
        if (!m) continue;
        const after = text.slice(m.index + m[0].length);
        if (/^[.,]\d/.test(after)) return null; // pecahan desimal: biarkan apa adanya
        const target = Number(m[0].replace(/\./g, ''));
        if (!Number.isFinite(target) || target === 0) return null;
        return {
            node,
            original: text,
            before: text.slice(0, m.index),
            after,
            target,
            grouped: m[0].includes('.'),
            negative: m[0].startsWith('-'),
        };
    }
    return null;
}

function render(job, value) {
    const abs = group(value);
    const body = job.grouped ? abs : String(Math.abs(value));
    job.node.data = job.before + (job.negative && value !== 0 ? '-' : '') + body + job.after;
}

function startDelay(el) {
    // Mulai bersamaan dengan kartu yang memuatnya (jeda animasi CSS-nya).
    const host = el.closest('.stat, .promo') || el;
    const raw = getComputedStyle(host).animationDelay || '0s';
    const first = raw.split(',')[0].trim();
    const ms = first.endsWith('ms') ? parseFloat(first) : parseFloat(first) * 1000;
    return Number.isFinite(ms) ? Math.max(0, ms) : 0;
}

function countUp(el) {
    const job = prepare(el);
    if (!job) return;

    const delay = startDelay(el);
    // Durasi dasar 380-620 ms dikalikan --slow, sama seperti animasi CSS-nya.
    const duration = Math.max(380, Math.min(620, 720 - delay / SLOW)) * SLOW;
    render(job, 0);

    let done = false;
    const finish = () => {
        if (done) return;
        done = true;
        job.node.data = job.original; // pulihkan teks persis seperti dari server
    };

    setTimeout(() => {
        const t0 = performance.now();
        const frame = (now) => {
            if (done) return;
            const t = Math.min(1, (now - t0) / duration);
            if (t >= 1) return finish();
            render(job, Math.round(job.target * easeOut(t)));
            requestAnimationFrame(frame);
        };
        requestAnimationFrame(frame);
    }, delay);

    setTimeout(finish, delay + duration + 400); // jaring pengaman bila rAF tertahan (tab latar belakang)
}

if (root.classList.contains('anim')) {
    document.querySelectorAll('[data-count], .stat__value, .promo__num').forEach(countUp);
}
