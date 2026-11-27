{{-- Dipasang di <head> SEBELUM CSS: memasang tema (anti kilatan) dan kelas "anim".
     Tanpa JavaScript tidak ada atribut/kelas apa pun, jadi halaman tampil biasa (terang, tanpa animasi). --}}
<script>
(function () {
    var d = document.documentElement, t = null, quiet = false;
    try { t = localStorage.getItem('torque-theme'); } catch (e) {}
    if (t !== 'dark' && t !== 'light') {
        t = window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }
    d.setAttribute('data-theme', t);
    try {
        // muat ulang karena filter otomatis: jangan ulangi animasi masuk
        var q = Number(sessionStorage.getItem('torque-quiet')) || 0;
        sessionStorage.removeItem('torque-quiet');
        quiet = q > 0 && Date.now() - q < 6000;
    } catch (e) {}
    if (!quiet && !(window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches)) {
        d.classList.add('anim');
    }
})();
</script>
<noscript><style>[data-theme-toggle] { display: none !important; }</style></noscript>
