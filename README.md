# Sistem Registrasi UD-UPKP

Aplikasi Laravel mandiri untuk demonstrasi skripsi registrasi administrasi Ujian Dinas dan Ujian Penyesuaian Kenaikan Pangkat BKDD Kabupaten Sorong. Aplikasi memakai Blade, Bootstrap 5, CSS biasa, JavaScript vanilla, Vite, MySQL XAMPP, autentikasi sendiri, dan penyimpanan berkas privat pada komputer lokal.

## Menyiapkan demo lokal

1. Nyalakan Apache dan MySQL melalui XAMPP.
2. Buat database MySQL bernama `webregis_udupkp` dengan charset `utf8mb4`.
3. Jalankan perintah berikut dari folder proyek:

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
```

Sebelum menjalankan seeder, isi `ADMIN_INITIAL_USERNAME`, `ADMIN_INITIAL_NAME`, `ADMIN_INITIAL_PASSWORD`, dan `DEMO_PARTICIPANT_PASSWORD` di `.env`. Kata sandi awal administrator harus diganti setelah masuk. Akun demo menggunakan nama dan gelar dari sheet peserta, NIP serta dokumen sintetis, dan satu kata sandi bersama dari `DEMO_PARTICIPANT_PASSWORD`. Menjalankan ulang seeder mempertahankan akun administrator yang sudah ada.

Buka `http://127.0.0.1:8000`. Hentikan server Laravel dengan `Ctrl+C` pada terminal yang menjalankannya.

### Peningkatan skema dan data contoh

Skema akhir memiliki 16 tabel aplikasi, di luar tabel bawaan Laravel. Detail aturan dokumen berada di `persyaratan_periode`. Persetujuan privasi terbaru ada di `users`, dan pernyataan kebenaran data tetap di snapshot `pengajuan_pendaftaran`.

Untuk database yang sudah ada, cadangkan database sebelum menjalankan `php artisan migrate`. Migrasi mempertahankan ID aturan per periode dan unggahan yang merujuknya, tetapi menghapus dua tabel lama setelah menyalin data yang masih dipakai. Untuk kembali ke skema lama, pulihkan cadangan; migrasi ini tidak menyediakan rollback otomatis.

Untuk demo bersih, gunakan database **baru yang kosong**, lalu jalankan `php artisan migrate --seed`. Seeder menyiapkan enam akun demo, masing-masing dua untuk UD I, UD II, dan UPKP, beserta foto dan PDF dummy untuk pengajuan yang telah dikirim. Berkas dibuat di penyimpanan privat. Gunakan penyimpanan privat terpisah jika menjalankan demo berdampingan dengan instalasi lain. Untuk mengganti dataset demo lama, gunakan database demo baru agar akun ketujuh dan snapshot pengajuan lama tidak ikut terbawa.

## Pengembangan frontend dan server

Jalankan `composer dev` untuk server Laravel, queue listener, dan Vite secara bersamaan. Log aplikasi tersedia di `storage/logs/laravel.log`.

Stylesheet memakai CSS biasa di `resources/css`: `bootstrap.css` menyimpan Bootstrap 5.3.8 dengan tema institusi yang sudah ada, `app.css` berisi aturan umum dan publik, `participant.css` untuk peserta, dan `interface.css` untuk ruang kerja peserta serta administrator. Urutan impor ada di `resources/js/app.js`. Jika versi Bootstrap diperbarui, tinjau juga stylesheet Bootstrap lokal agar tetap selaras dengan versi JavaScript.

## Penyimpanan dan batas keamanan

- Berkas persyaratan dan unduhan terkelola disimpan di `storage/app/private`, bukan di `public`.
- Setiap unggahan maksimal 2 MB. Pas foto mengikuti MIME, resolusi, dan rasio 3:4 yang divalidasi server.
- Area peserta, administrator, dan dokumen memakai `Cache-Control: no-store, private`.
- Service worker hanya menyimpan halaman offline statis, ikon, manifest, logo, dan aset versi build; salinan publik beranda dan privasi disiapkan lewat `/pwa/beranda` dan `/pwa/privasi`, tanpa informasi akun atau pesan sesi. Halaman akun tidak disimpan.
- Sistem tidak memakai email, SMS, WhatsApp otomatis, analitik, penyimpanan awan, atau koneksi ke aplikasi referensi.

## Pengujian

```bash
vendor/bin/pint
php artisan test
node --test tests/JavaScript/pwa.test.mjs
npm run build
```

Bukti pengujian dan batas demo tersedia di folder `docs/testing`.

Tidak ada instruksi deployment, pencadangan, biaya pendaftaran, atau pelaksanaan ujian karena seluruhnya berada di luar ruang lingkup demo saat ini.


## PWA

Aplikasi dapat dipasang melalui tombol **Pasang aplikasi** di bawah bagian utama beranda ketika browser menyediakan instalasi. Pada iPhone/iPad, beranda menampilkan petunjuk Safari: **Bagikan → Tambahkan ke Layar Utama**. Kontrol pemasangan disembunyikan saat aplikasi dibuka dalam mode standalone.

Gunakan HTTPS pada perangkat atau localhost saat pengembangan. Manifest, ikon, `/sw.js`, dan `/offline.html` harus dapat diakses dari root situs. Setelah mengubah worker atau aset offline, naikkan versi `CACHE_NAME` di `public/sw.js`; pembaruan membersihkan cache lama milik aplikasi ini saja.

Registrasi, login, unggahan, dan pratinjau dokumen tetap memerlukan internet. Saat koneksi gagal, beranda dan privasi menampilkan salinan publik tersimpan beserta penanda offline. Halaman lainnya menampilkan halaman offline umum; tidak ada penyimpanan formulir offline, antrean pengiriman, atau push notification.

Pemeriksaan perangkat sebelum rilis: buka beranda melalui HTTPS, pasang aplikasi, buka dari layar utama, coba login dan registrasi, matikan koneksi untuk melihat halaman offline, lalu aktifkan koneksi dan muat ulang. Pengujian browser otomatis tidak menggantikan pemeriksaan instalasi pada Android/iOS fisik.

Salinan publik dan aset tampilannya disiapkan saat service worker dipasang, lalu diperbarui ketika beranda atau privasi dikunjungi online. Peta, tautan eksternal, dan unduhan memerlukan internet. Cache bisa dihapus browser; bila salinan tidak tersedia, halaman offline umum tetap menjadi fallback. Gunakan build produksi (`npm run build`) untuk menguji offline; aset Vite dev server tidak disimpan.

## Author

Muhammad Rizky Yusfian Yusuf ([@rizkyyusfian](https://github.com/rizkyyusfian)). [MIT](LICENSE) covers original contributions only. Third-party assets, datasets and dependencies retain their own terms.
