# TORQUE — catatan lanjut proyek (point.md)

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
6. Palet merah dari gambar Fina: c1 #100504, c2 #320706, c3 #580309, c4 #8e050a, c5 #d12a17. Mode terang: satu warna jadi putih.
7. Mode gelap dominan hitam (acuan AutoWorks).
8. **Terbaru — liquid glass + tegas + Roboto (acuan BlurAdmin):**
   - Font Roboto (400/500/700/900); judul `.h1/.h2/.h3`, tombol, label form, kepala tabel = KAPITAL tebal. Link font ada di 3 layout (`layouts/app|guest|public.blade.php`), `theme-color` = #050505.
   - Palet hanya merah + hitam (+ putih di mode terang). Hijau/emas dihapus: status OK = netral (outline), menipis = merah outline, habis = merah solid.
   - Liquid glass: token `--glass-a/--glass-b/--glass-blur/--rim/--spec`, latar ambient merah `body::before` (`--ambient`, bergeser pelan, ikut `--slow`), kartu/stat/sidebar/form kaca dengan `backdrop-filter`, highlight spekular `::before`.
   - Tegas: sudut kecil (`--radius: 8px`, tombol 5px, badge 3px), tabel kepala hitam pekat + garis bawah merah 2px, garis kolom & baris, baris belang, hover merah + batang kiri, judul panel dengan batang merah, kartu stat bergaris atas merah.
   - Blok "Kulit liquid glass + tegas" ada di app.css SEBELUM bagian animasi; menimpa gaya dasar. Animasi, mode gelap/terang, transisi tema tidak diubah.

## Cara menerapkan & menjalankan
- File berubah ada di zip `torque-glass-files.zip` (struktur folder sama dengan repo; timpa ke folder proyek).
- `npm install` lalu `npm run dev` (atau `npm run build`), `php artisan serve`.
- Butuh PHP 8.4 (sesi sandbox hanya punya 8.3, jadi Laravel tidak bisa dijalankan di sana; CSS diverifikasi lewat build Vite + screenshot).
- Data contoh: `php artisan migrate:fresh --seed` lalu `php artisan db:seed --class=ServiceDemoSeeder`.

## Belum / ide lanjutan
- Cek visual halaman yang belum dirender: Barang, Servis (form), Laporan, Stok opname, Belanja, Pengguna, halaman depan, masuk/daftar (CSS sudah mencakup, tapi belum dicek mata).
- Cek `.card__head` di tiap halaman setelah judul jadi kapital (teks panjang bisa wrap).
- Performa: `backdrop-filter` berat di HP lemah; bila patah-patah, kurangi `blur(22px)` di `--glass-blur`.
- Push ke GitHub belum dilakukan dari sesi ini (akses sandbox hanya baca). Lakukan sendiri: `git add -A && git commit -m "Liquid glass, Roboto, tabel tegas" && git push`.

## Catatan kerja
- Jangan pakai `git stash -u` (pernah menghilangkan file patch yang belum ter-track).
- Kontras teks dicek dengan skrip WCAG; teks putih di #d12a17 ≈ 4.9:1.
