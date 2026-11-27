/* Fitur halaman: form servis, stok opname, salin teks, pindai barcode. */

const rupiah = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

function flash(message, kind = 'err') {
    const main = document.querySelector('main') || document.body;
    const el = document.createElement('div');
    el.className = `flash flash--${kind}`;
    el.setAttribute('role', 'alert');
    el.textContent = message;
    main.prepend(el);
    setTimeout(() => el.remove(), 5000);
}

/* ---------- Form servis: baris barang dinamis + total ---------- */
function initServiceForm() {
    const form = document.querySelector('[data-service-form]');
    if (!form) return;

    const wrap = form.querySelector('[data-lines]');
    const tpl = form.querySelector('[data-line-template]');
    const empty = form.querySelector('[data-lines-empty]');
    const sumParts = form.querySelector('[data-sum-parts]');
    const sumTotal = form.querySelector('[data-sum-total]');
    const labor = form.querySelector('[data-labor]');
    let index = wrap.querySelectorAll('[data-line]').length + 100; // indeks unik untuk nama input

    function recalc() {
        let parts = 0;
        wrap.querySelectorAll('[data-line]').forEach((line) => {
            const opt = line.querySelector('[data-line-item]').selectedOptions[0];
            const qtyEl = line.querySelector('[data-line-qty]');
            const price = Number(opt?.dataset.price || 0);
            const stock = opt?.dataset.stock !== undefined ? Number(opt.dataset.stock) : null;
            let qty = Math.max(0, Number(qtyEl.value) || 0);

            if (stock !== null && opt.value) {
                qtyEl.max = Math.max(stock, 1);
                if (qty > stock) {
                    qtyEl.setCustomValidity(`Stok hanya ${stock} ${opt.dataset.unit || ''}`.trim());
                } else {
                    qtyEl.setCustomValidity('');
                }
            }

            const sub = price * qty;
            parts += sub;
            line.querySelector('[data-line-sub]').textContent = rupiah(sub);
        });

        sumParts.textContent = rupiah(parts);
        sumTotal.textContent = rupiah(parts + (Number(labor.value) || 0));
        empty.hidden = wrap.querySelectorAll('[data-line]').length > 0;
    }

    form.querySelector('[data-add-line]').addEventListener('click', () => {
        const html = tpl.innerHTML.replaceAll('__i__', String(index++));
        wrap.insertAdjacentHTML('beforeend', html);
        wrap.lastElementChild.querySelector('select').focus();
        recalc();
    });

    wrap.addEventListener('click', (e) => {
        if (e.target.closest('[data-remove-line]')) {
            e.target.closest('[data-line]').remove();
            recalc();
        }
    });
    form.addEventListener('input', recalc);
    form.addEventListener('change', recalc);

    // Plat yang pernah servis mengisi data pelanggan otomatis.
    const plate = form.querySelector('[data-plate]');
    plate.addEventListener('change', () => {
        const match = [...document.querySelectorAll('#plates option')].find((o) => o.value.toUpperCase() === plate.value.trim().toUpperCase());
        if (!match) return;
        form.querySelectorAll('input[data-fill]').forEach((input) => {
            if (!input.value) input.value = match.dataset[input.dataset.fill] || '';
        });
    });

    recalc();
}

/* ---------- Stok opname: selisih langsung terlihat ---------- */
function initStocktake() {
    const form = document.querySelector('[data-stocktake]');
    if (!form) return;
    const summary = form.querySelector('[data-summary]');

    function update() {
        let filled = 0;
        let changed = 0;
        form.querySelectorAll('tbody tr').forEach((row) => {
            const input = row.querySelector('[data-count]');
            const out = row.querySelector('[data-diff]');
            if (!input) return;
            if (input.value === '') {
                out.textContent = '—';
                out.className = 'num mono';
                return;
            }
            filled++;
            const diff = Number(input.value) - Number(row.querySelector('[data-system]').dataset.system);
            out.textContent = diff > 0 ? `+${diff}` : String(diff);
            out.className = 'num mono ' + (diff === 0 ? 'muted' : diff > 0 ? 'qty--in' : 'diff--neg');
            if (diff !== 0) changed++;
        });
        summary.textContent = filled ? `${filled} barang dihitung · ${changed} berselisih` : 'Kosongkan kolom jika barang tidak dihitung.';
    }

    form.addEventListener('input', update);
    update();
}

/* ---------- Salin teks pesanan ---------- */
function initCopy() {
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-copy]');
        if (!btn) return;
        try {
            await navigator.clipboard.writeText(btn.dataset.copy);
            const old = btn.textContent;
            btn.textContent = 'Tersalin ✓';
            setTimeout(() => (btn.textContent = old), 1800);
        } catch {
            flash('Tidak bisa menyalin otomatis. Salin teksnya secara manual.');
        }
    });
}

/* ---------- Pindai barcode (BarcodeDetector + kamera) ---------- */
function initScan() {
    const buttons = document.querySelectorAll('[data-scan]');
    if (!buttons.length) return;

    const supported = 'BarcodeDetector' in window && navigator.mediaDevices?.getUserMedia;
    let overlay;
    let stream;
    let timer;

    function stop() {
        clearInterval(timer);
        stream?.getTracks().forEach((t) => t.stop());
        overlay?.remove();
        overlay = stream = null;
    }

    function apply(target, code) {
        const el = document.querySelector(target);
        if (!el) return;
        if (el.tagName === 'SELECT') {
            const opt = [...el.options].find((o) => (o.dataset.sku || '').toUpperCase() === code.toUpperCase());
            if (!opt) return flash(`Kode "${code}" tidak ditemukan di daftar barang.`);
            el.value = opt.value;
            el.dispatchEvent(new Event('change', { bubbles: true }));
        } else {
            el.value = code;
            el.dispatchEvent(new Event('input', { bubbles: true }));
        }
    }

    async function open(target) {
        overlay = document.createElement('div');
        overlay.className = 'scan';
        overlay.innerHTML = '<div class="scan__box"><video class="scan__video" playsinline muted></video><p class="mono muted">Arahkan kamera ke barcode barang…</p><button class="btn btn--ghost btn--small" type="button">Tutup</button></div>';
        document.body.appendChild(overlay);
        overlay.querySelector('button').addEventListener('click', stop);

        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
        } catch {
            stop();
            return flash('Kamera tidak bisa diakses. Izinkan akses kamera di browser, atau ketik kodenya manual.');
        }

        const video = overlay.querySelector('video');
        video.srcObject = stream;
        await video.play();

        const detector = new BarcodeDetector({ formats: ['code_128', 'code_39', 'ean_13', 'ean_8', 'upc_a', 'qr_code'] });
        timer = setInterval(async () => {
            try {
                const found = await detector.detect(video);
                if (found.length) {
                    const code = found[0].rawValue;
                    stop();
                    apply(target, code);
                }
            } catch { /* abaikan frame yang gagal */ }
        }, 350);
    }

    buttons.forEach((b) => b.addEventListener('click', () => {
        if (!supported) return flash('Browser ini belum mendukung pemindaian barcode. Gunakan Chrome terbaru di HP, atau ketik kode barang secara manual.');
        open(b.dataset.scan);
    }));
    document.addEventListener('keydown', (e) => e.key === 'Escape' && overlay && stop());
}

initServiceForm();
initStocktake();
initCopy();
initScan();
