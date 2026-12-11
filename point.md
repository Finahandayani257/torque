# TORQUE — catatan lanjut proyek (point.md)

Terakhir diperbarui: 2026-12-11 (tema aurora glass, periode grafik, status & pembayaran servis).

Dibuat supaya proyek bisa dilanjutkan di akun/sesi lain. Bahasa kerja: Indonesia, ringkas.

## Proyek
- Aplikasi Laravel "TORQUE" (stok + servis bengkel). Repo: https://github.com/Finahandayani257/torque.git
- Frontend: Blade + Vite + Tailwind 4, **satu stylesheet tulisan tangan** `resources/css/app.css`.
- Pemilik: Fina (pelajar web dev). Ini web showcase, jadi animasi sengaja lambat.

## Yang sudah selesai
1. Animasi lebih lambat: satu angka `--slow: 2.4` di `:root` (app.css) mengalikan semua durasi/jeda. `resources/js/motion.js` + `theme.js` (DURATION 1250) ikut.
2. Tombol "Ubah" di Supplier rapi (`.actions__box`).
3. Dashboard: tabel/kartu sama tinggi, tidak ada ruang kosong beda-beda (`.split--even`, `.card__rest`).
4. 100 data servis contoh: `database/seeders/ServiceDemoSeeder.php` (`php artisan db:seed --class=ServiceDemoSeeder`, aman diulang).
5. Bug tombol muncul lalu hilang: kelas `js` dipasang di `<head>` (`partials/theme-init.blade.php`), aturan `.js .toolbar[data-autosubmit] [type=submit]`.
6. Mode terang & gelap sudah ada sejak awal (gelap dominan hitam).
7. **Tema final saat ini — "aurora glass" (acuan: dashboard Afterwork, gambar dari Fina; sebelumnya merah/Roboto/tabel kapital dianggap "jadul" dan DIBUANG):**
   - Palet: hitam-navy #02070c, teal #0b6b7a, cyan #19c3d4, mint #5eead4. TANPA biru (biru/pita neon di gambar acuan cuma efek foto, sudah dibuang atas permintaan Fina). Nama token `--c1..--c5`, `--crimson`, `--hot` dipertahankan tapi nilainya sekarang teal/cyan (jangan kaget namanya masih "crimson"). Merah hanya untuk bahaya/stok habis; "menipis" = ungu-biru (`--warn`).
   - Font Inter (400-700), kalimat biasa (BUKAN kapital), judul 600. Link font di 3 layout (`layouts/app|guest|public.blade.php`), `theme-color` #02070c.
   - Liquid glass: token `--glass-a/--glass-b/--glass-blur/--rim/--spec`; kartu/stat/form/sidebar `backdrop-filter`, sudut besar (`--radius: 18px`, sidebar 22px, tombol 12px), garis rambut, blur 34px + saturate 190%, tepi terang atas-kiri/redup bawah-kanan, `--inner-glow`, highlight spekular radial `::before`. Bila berat di HP, kecilkan `--glass-blur`.
   - Latar: hanya `body::before` (`--ambient`): blob teal besar yang bergeser pelan; kaca membiaskannya. Tidak ada pita neon.
   - Tabel bersih: kepala kaca halus abu, garis rambut antar baris, tanpa garis kolom/belang, hover teal lembut. Batang grafik gradasi teal-mint.
   - Blok "Kulit aurora glass" ada di `resources/css/app.css` SEBELUM bagian animasi; token ada di paling atas file. Animasi, mode gelap/terang, transisi tema tidak diubah.

8. **Grafik dashboard punya pilihan periode** (tab "14 hari / Bulan lalu / Tahun lalu", lewat `?periode=14-hari|bulan-lalu|tahun-lalu`, tanpa JS): logika di `DashboardController` (bulan lalu = per hari, tahun lalu = kalender tahun sebelumnya per bulan, 12 batang; selain 14 hari yang disorot batang tertinggi), markup di `dashboard.blade.php`, gaya `.tabs`/`.chart-meta` di app.css (kolom grafik dinamis via `--cols`/`--gap`).
   - Catatan: data contoh `ServiceDemoSeeder` hanya mencakup ~4 minggu terakhir, jadi "Tahun lalu" kosong. Ide: seeder tambahan untuk data setahun lalu (perhatikan stok: `ServiceDesk::record` mengurangi stok).

9. **Status servis bertahap + pembayaran (2026-12-11):**
   - Status: `waiting` (Menunggu) → `working` (Dikerjakan) → `done` (Selesai), `canceled` oleh pemilik. Hanya maju (tidak mundur). Servis baru default Menunggu (form punya pilihan "Status awal"). Stok tetap berkurang saat servis dicatat; batal = stok kembali.
   - Pembayaran: tabel baru `service_payments` (boleh dicicil/uang muka; tunai/transfer/QRIS). Migration `2026_12_11_100000_...` otomatis menganggap servis lama yang `done` sudah lunas tunai. Sisa tagihan tidak boleh dilampaui; servis yang sudah ada pembayaran tidak bisa dibatalkan (hapus pembayaran dulu, hanya pemilik).
   - Kode: `Service` (STATUSES, scope `unpaid`, accessor paid_total/balance/payment_state), `ServicePayment`, `ServiceDesk` (record/pay/advance/cancel), `ServiceController` (status, pay, unpay), route `services.status|pay|payments.destroy`, komponen `x-service-status` & `x-payment-badge`, halaman Servis (filter status/antrian/belum lunas), detail servis (langkah status + kartu pembayaran), nota cetak (dibayar/sisa), dashboard (kartu "Dalam antrian" dan "Belum lunas" khusus pemilik).
   - Pemasukan di grafik/laporan tetap menghitung servis berstatus `done` (belum dibedakan lunas/belum).
   - Data contoh: `php artisan db:seed --class=ServiceFlowDemoSeeder` (3 servis menunggu, 3 dikerjakan, sisanya selesai dengan pembayaran bervariasi). Dipanggil otomatis oleh `ServiceDemoSeeder`.
   - Tes: `tests/Feature/ServiceFlowTest.php` (jalankan `php artisan test`). Belum pernah dijalankan di sandbox (PHP 8.3, Laravel butuh 8.4); sintaks Blade/PHP dan SQL (SQLite) sudah dicek manual. Jalankan `php artisan migrate` sebelum memakai.

10. **Laporan diperluas (2026-12-11):** periode cepat (7 hari / bulan ini / bulan lalu / tahun ini), perbandingan % dengan periode sebelumnya (jumlah servis, pendapatan, laba), kartu "Uang diterima" (dari `service_payments` menurut tanggal bayar) dan "Piutang" (servis selesai belum lunas), panel "Pembayaran diterima per cara bayar" dan "Piutang". Ekspor CSV servis: tambah kolom Dibayar & Sisa tagihan, label status benar (Menunggu/Dikerjakan/Selesai/Dibatalkan). Kode: `ReportController` (`summarize`, `presets`), `reports/index.blade.php`. Tes: `tests/Feature/ReportTest.php` (belum dijalankan di sandbox).

## Cara menerapkan & menjalankan
- File berubah ada di zip `torque-glass-files.zip` (struktur folder sama dengan repo; timpa ke folder proyek).
- `npm install` lalu `npm run dev` (atau `npm run build`), `php artisan serve`.
- Butuh PHP 8.4 (sesi sandbox hanya punya 8.3, jadi Laravel tidak bisa dijalankan di sana; CSS diverifikasi lewat build Vite + screenshot).
- Data contoh: `php artisan migrate:fresh --seed` lalu `php artisan db:seed --class=ServiceDemoSeeder`.

## Belum / ide lanjutan
- Cek visual halaman yang belum dirender: Barang, Servis (form), Laporan, Stok opname, Belanja, Pengguna, halaman depan, masuk/daftar (CSS sudah mencakup, tapi belum dicek mata).
- Kartu stat 'Nilai persediaan' bisa wrap di layar sempit (kecilkan `.stat__value--sm`).
- Performa: `backdrop-filter` berat di HP lemah; bila patah-patah, kurangi `blur(22px)` di `--glass-blur`.
- Push ke GitHub belum dilakukan dari sesi ini (akses sandbox hanya baca). Lakukan sendiri: `git add -A && git commit -m "Aurora glass theme" && git push`.

## Catatan kerja
- Jangan pakai `git stash -u` (pernah menghilangkan file patch yang belum ter-track).
- Kontras: tombol terang = putih di #0b7c8a (≈5:1); tombol gelap = teks #02161a di #2ddbc8. Cek ulang bila warna diubah.

- Jika tampilan lama masih muncul di browser: jalankan `npm run build` (atau `npm run dev`) lalu Ctrl+Shift+R. `php artisan serve` memakai `public/build` bila `npm run dev` tidak jalan.

## Ditunda (atas permintaan Fina, dikerjakan nanti)
- Versi ringan untuk HP: kurangi `--glass-blur` (34px → ~12px) dan hentikan animasi `body::before` di layar kecil (`@media (max-width: 880px)`), supaya tidak lag di HP kelas bawah.
- PWA (manifest.json, ikon, service worker) lalu APK pembungkus (PWABuilder/Capacitor). Syarat: web di-host online dengan HTTPS.
- Seeder data setahun penuh agar grafik "Tahun lalu" terisi.
- Sekarang fokus: memperbaiki fitur-fitur aplikasi. Ide berikutnya: catatan aktivitas (siapa mengubah apa), cetak struk 58 mm, filter tanggal + ekspor di Mutasi/Barang, saran jumlah belanja dari pemakaian 30 hari.
