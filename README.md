# Sistem Registrasi UD-UPKP

Aplikasi Laravel mandiri untuk demonstrasi skripsi registrasi administrasi Ujian Dinas dan Ujian Penyesuaian Kenaikan Pangkat BKDD Kabupaten Sorong. Aplikasi memakai Blade, Bootstrap 5, MySQL XAMPP, autentikasi sendiri, dan penyimpanan berkas privat pada komputer lokal.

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

Sebelum menjalankan seeder, isi `ADMIN_INITIAL_USERNAME`, `ADMIN_INITIAL_NAME`, `ADMIN_INITIAL_PASSWORD`, dan `DEMO_PARTICIPANT_PASSWORD` di `.env`. Kata sandi awal administrator harus diganti setelah masuk. Jangan menggunakan identitas atau dokumen pegawai nyata pada data demo.

Buka `http://127.0.0.1:8000`. Hentikan server Laravel dengan `Ctrl+C` pada terminal yang menjalankannya.

## Penyimpanan dan batas keamanan

- Berkas persyaratan dan unduhan terkelola disimpan di `storage/app/private`, bukan di `public`.
- Setiap unggahan maksimal 2 MB. Pas foto mengikuti MIME, resolusi, dan rasio 3:4 yang divalidasi server.
- Area peserta, administrator, dan dokumen memakai `Cache-Control: no-store, private`.
- Service worker hanya menyimpan shell publik dan aset versi build.
- Sistem tidak memakai email, SMS, WhatsApp otomatis, analitik, penyimpanan awan, atau koneksi ke aplikasi referensi.

## Pengujian

```bash
vendor/bin/pint
php artisan test
php artisan dusk
npm run build
```

Dusk memakai database terpisah yang dikonfigurasi pada `.env.dusk.local`. Bukti pengujian dan batas demo tersedia di folder `docs/testing`.

Tidak ada instruksi deployment, pencadangan, biaya pendaftaran, atau pelaksanaan ujian karena seluruhnya berada di luar ruang lingkup demo saat ini.
