# US-01 & US-02 — Registrasi, login, dan pilih peran JobsKuy

Card: [US-01 Registrasi Akun](https://trello.com/c/ru0I4HVj/2-us-01-registrasi-akun) dan [US-02 Login & pilih peran](https://trello.com/c/aDmUoSUR/3-us-02-login-pilih-peran).

Versi web ini memakai Laravel dan MySQL. Pilihan peran dibawa oleh parameter `role` dan form, bukan Android Navigation Component. Laravel menyimpan dan mencocokkan peran di kolom `users.role` pada MySQL. Firebase Authentication dan Firestore bukan bagian dari implementasi ini; verifikasi email memakai kode OTP 6 angka yang dikirim lewat email Laravel.

| Pilihan di JobsKuy | Nilai peran | Tujuan setelah masuk |
| --- | --- | --- |
| Pelamar Kerja | `candidate` | `/seeker/beranda` |
| Penyedia Kerja | `recruiter` | `/recruiter/dashboard` |

## Alur yang sudah tersambung

1. **Welcome (`/`)** menampilkan dua peran, masing-masing dengan tombol **Masuk** dan **Daftar**. Pengguna yang sudah punya akun cukup memilih **Masuk**; tidak perlu mendaftar ulang.
2. **Registrasi (`/register?role=...`)** meminta nama lengkap, nomor telepon, alamat, email, kata sandi, dan konfirmasi kata sandi. Kolom **Nama perusahaan** hanya muncul dan wajib untuk Penyedia Kerja.
3. Setelah registrasi berhasil, akun disimpan ke MySQL (`users`: nama, email, telepon, alamat, nama perusahaan, peran, kata sandi ter-hash) dan pengguna **diarahkan ke halaman login** dengan pesan "Akun berhasil dibuat. Silakan masuk."
4. **Login (`/login?role=...`)** memvalidasi email, kata sandi, dan kesesuaian peran. Pelamar diarahkan ke beranda pencari, Penyedia ke dashboard recruiter. Kolom kosong, kredensial salah, dan percobaan berulang menampilkan pesan Bahasa Indonesia.
5. **Verifikasi email (`/email/verify`)** — akun baru menerima kode 6 angka. Selama email belum diverifikasi, pengguna diarahkan ke halaman ini dan belum bisa membuka beranda. Kode disimpan sebagai hash, berlaku 10 menit, maksimal 5 percobaan, dan bisa dikirim ulang. Di lingkungan `local`, kode ditampilkan di halaman agar bisa didemokan tanpa membuka email; di produksi kode hanya dikirim lewat email.

Catatan: checklist US-01 menyebut "lokasi" terpisah dari "alamat". Form registrasi memakai alamat domisili sebagai lokasi dan menyimpannya di kolom `users.address`.

## Menjalankan branch lokal

1. Jalankan MySQL Laragon. Di HeidiSQL, pilih atau buat **database kosong terpisah** untuk branch ini, misalnya `capstone_project_notifikasi`. Jangan menjalankan `migrate:fresh` atau migrasi branch ini langsung pada database lama `capstone_project` tanpa rencana migrasi data: skema lama mempunyai `applications` dengan struktur berbeda, sedangkan branch ini membutuhkan `job_listings` dan peran `candidate`/`recruiter`.
2. Dari folder proyek, jalankan di terminal Bash Laragon, menggunakan nama database baru yang sudah diperiksa. Setelan di bawah hanya berlaku di subshell; tidak mengubah `.env` utama. Jika `php` tidak ada di PATH, gunakan executable PHP 8.3+ dari Laragon.

   ```bash
   (
     export DB_CONNECTION=mysql DB_DATABASE=capstone_project_notifikasi DB_URL=''
     php artisan migrate --no-interaction && php artisan serve --host=127.0.0.1 --no-reload
   )
   ```

3. Pada Welcome, pilih peran lalu **Daftar** untuk membuat akun. Setelah diarahkan ke halaman login, masuk dengan akun tersebut. Ulangi untuk peran kedua. Cek juga kolom kosong, kata sandi salah, dan kolom nama perusahaan yang hanya muncul untuk Penyedia Kerja.

## Pergantian cookie sesi

Jika `SESSION_COOKIE` tidak disetel, nama cookie sesi berganti dari `<slug APP_NAME>-session` menjadi `<slug APP_NAME>-auth-session`. Sesi dari cookie lama tidak dipakai; pengguna perlu masuk kembali.

Nilai `SESSION_COOKIE` yang disetel secara eksplisit tetap digunakan, termasuk pada preview terisolasi. Jika instalasi lama memakai nama khusus, pilih nilai `SESSION_COOKIE` baru yang berbeda dari nama lama sebelum mengaktifkan alur masuk ini. Pastikan cache konfigurasi, jika dipakai, memuat nilai baru tersebut.

## Pengujian

`php artisan test` menjalankan pengujian Laravel. Untuk tes autentikasi, gunakan SQLite `:memory:` dengan `APP_ENV=testing`, `DB_URL` kosong, dan cache/sesi `array`; jangan arahkan runner ke database kerja. Di Laragon, jika diperlukan, aktifkan driver SQLite hanya untuk perintah pengujian:

```bash
APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL='' CACHE_STORE=array SESSION_DRIVER=array php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit
```

Pengujian yang tersedia: `Us01RegistrationTest` (kolom registrasi, nama perusahaan khusus recruiter, penyimpanan data, pengalihan ke login), `Us01EmailVerificationTest` (kode OTP, kedaluwarsa, batas percobaan, kirim ulang), `Us02AuthenticationTest` (login kedua peran, pesan error, rate limit), `Us02AccessTest` (hak akses per peran dan kepemilikan data), `Us02FormRegressionTest` (validasi input), serta `RoleSelectionTest` dan `JobsKuyNavigationTest` (navigasi peran dan beranda).

Alur HTTP/MySQL harus diverifikasi terpisah dengan database uji: registrasi, pengalihan ke login, sesi login, pengalihan kedua peran, pesan validasi, dan logout. Login simulasi `/dev-login/{user}` tidak lagi menjadi route aktif. Fitur notifikasi US-13 tetap berada di `/notifikasi` untuk pelamar yang masuk.
