import './bootstrap';
import './features';
import './theme';
import './motion';

document.documentElement.classList.add('js');

// Menu samping di mobile
const burger = document.querySelector('[data-burger]');
const side = document.querySelector('[data-side]');
if (burger && side) {
    const setOpen = (open) => {
        side.classList.toggle('is-open', open);
        burger.setAttribute('aria-expanded', String(open));
    };
    burger.addEventListener('click', () => setOpen(!side.classList.contains('is-open')));
    document.addEventListener('keydown', (e) => e.key === 'Escape' && setOpen(false));
    document.addEventListener('click', (e) => {
        if (side.classList.contains('is-open') && !side.contains(e.target) && !burger.contains(e.target)) setOpen(false);
    });
}

// Konfirmasi sebelum menghapus
document.addEventListener('submit', (e) => {
    const message = e.target.dataset?.confirm;
    if (message && !window.confirm(message)) e.preventDefault();
});

// Pesan sukses hilang sendiri
document.querySelectorAll('[data-flash]').forEach((el) => {
    setTimeout(() => { el.style.transition = 'opacity .4s'; el.style.opacity = '0'; setTimeout(() => el.remove(), 450); }, 4500);
});

// Filter otomatis: pilihan langsung diterapkan, pencarian menunggu berhenti mengetik
document.querySelectorAll('form[data-autosubmit]').forEach((form) => {
    let timer;
    form.querySelectorAll('select').forEach((s) => s.addEventListener('change', () => form.submit()));
    const search = form.querySelector('input[type="search"]');
    if (search) {
        search.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => form.submit(), 450);
        });
        // Kembalikan fokus ke kotak pencarian setelah halaman dimuat ulang
        if (new URLSearchParams(location.search).has('q') && search.value) {
            search.focus();
            search.setSelectionRange(search.value.length, search.value.length);
        }
    }
});

// Form mutasi: tampilkan stok tersedia dan sesuaikan input sesuai jenis
document.querySelectorAll('[data-movement-form]').forEach((form) => {
    const select = form.querySelector('[data-item-select]');
    const fixed = form.querySelector('[data-stock-fixed]');
    const qty = form.querySelector('[data-qty]');
    const hint = form.querySelector('[data-stock-hint]');
    const supplier = form.querySelector('[data-supplier-field]');
    const types = form.querySelectorAll('input[name="type"]');

    const type = () => form.querySelector('input[name="type"]:checked')?.value;
    const available = () => {
        if (fixed) return { stock: Number(fixed.value), unit: '' };
        const opt = select?.selectedOptions[0];
        return opt && opt.dataset.stock !== undefined ? { stock: Number(opt.dataset.stock), unit: opt.dataset.unit || '' } : null;
    };

    function sync() {
        supplier.hidden = type() !== 'in';
        const a = available();
        if (a && hint && !fixed) {
            hint.hidden = false;
            hint.textContent = `Stok tersedia: ${a.stock} ${a.unit}`.trim();
        }
        if (qty) {
            if (type() === 'out' && a) qty.max = Math.max(a.stock, 1);
            else qty.removeAttribute('max');
        }
    }

    select?.addEventListener('change', sync);
    types.forEach((t) => t.addEventListener('change', sync));
    sync();
});

// Ganti peran: kirim saat pilihan berubah (setelah konfirmasi); batalkan bila ditolak
document.querySelectorAll('select[data-autosubmit-select]').forEach((select) => {
    const initial = select.value;
    select.addEventListener('change', () => {
        const form = select.form;
        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
            select.value = initial;
            return;
        }
        form.dataset.confirm = '';
        form.submit();
    });
});
