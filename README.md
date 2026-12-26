# Sistem Informasi Manajemen Bimbel REC (Rina English Course)

Aplikasi web **PHP native + MySQL/MariaDB** untuk mengelola pendaftaran, data siswa, program belajar, pembayaran, dan laporan **Bimbel REC (Rina English Course)**. Dibuat untuk kebutuhan skripsi, siap dijalankan di **XAMPP** tanpa Composer atau library pihak ketiga (hanya Bootstrap 5 + Bootstrap Icons via CDN).

Hanya **admin** yang memiliki akun dan dapat login. Calon siswa mendaftar online melalui halaman publik **tanpa login**.

---

## 1. Fitur

### Halaman Publik (tanpa login)
- **Beranda**: profil bimbel, daftar program, tabel biaya (tarif dari tabel `tarif` + biaya pendaftaran dari `pengaturan`), alur pendaftaran, kontak & alamat, tombol **Daftar Sekarang**.
- **Pendaftaran Online** (`public/daftar.php`):
  - Siswa **Baru** (isi biodata lengkap) atau Siswa **Lama** (cukup kode siswa → tombol **Cek Kode** mengisi biodata otomatis dari data induk). Kedua kategori sama-sama memilih **program belajar (bisa lebih dari satu lewat centang)**, jenis kelas, dan paket semester/harian di bagian **Pilihan Paket Belajar**.
  - Nominal biaya mengikuti `biaya_pendaftaran_baru` / `biaya_pendaftaran_lama`; bila memilih paket semester, total yang dibayar saat pendaftaran = biaya pendaftaran + tarif paket (sekali, berlaku untuk semua program yang dipilih tanpa biaya tambahan); paket harian hanya membayar biaya pendaftaran (tarif per pertemuan dibayar saat datang), berlaku untuk siswa baru maupun siswa lama.
  - Tersedia pilihan **Metode Pembayaran** untuk siswa baru maupun siswa lama: memilih **QRIS** menampilkan gambar QR, memilih **No Rekening** menampilkan nama bank, nomor rekening, dan tombol salin; pilihan diteruskan ke halaman sukses.
  - Tersimpan ke tabel `pendaftaran` dengan `jalur = 'online'`, `status = 'menunggu_pembayaran'`, periode aktif, nomor `REC-YYYYMM-0001`, kolom `id_program`/`jenis_kelas`/`paket`/`tarif` berisi program pertama (kompatibilitas), dan seluruh program terpilih dicatat di tabel `pendaftaran_program`.
  - Validasi server, CSRF, honeypot, dan batas percobaan per IP.
- **Halaman Sukses** (`public/sukses.php`): nomor pendaftaran, rincian biaya pendaftaran + paket, total yang harus dibayar, serta instruksi pembayaran dengan pilihan metode **QRIS** (menampilkan gambar QR) atau **No Rekening** (menampilkan nama bank, nomor rekening, atas nama, dan tombol salin), plus pencarian ulang bukti dengan nomor pendaftaran + nomor HP wali.

### Panel Admin (wajib login)
- **Login / Logout** dengan verifikasi password **bcrypt** (`admin_password_hash()` / `admin_password_verify()` memakai `password_hash()` + `password_verify()`), sesi aman, `session_regenerate_id()`, pembatasan percobaan login per IP (5 kali gagal / 15 menit, aktif), dan log aktivitas. Hash MD5 dari versi sebelumnya tetap dikenali lalu otomatis di-upgrade ke bcrypt saat login berhasil.
- **Notifikasi pendaftaran realtime**: lonceng di topbar admin menampilkan jumlah pendaftaran berstatus `menunggu_pembayaran` (badge), daftar terbaru saat diklik, dan toast otomatis ketika ada pendaftaran baru masuk. Data diambil dari endpoint `admin/ajax/notifikasi_pendaftaran.php` setiap 5 detik.
- **Notifikasi Telegram** (`admin/pengaturan/telegram.php`): setiap pendaftaran online baru (siswa baru maupun siswa lama, status `menunggu_pembayaran`) dikirim otomatis ke chat Telegram admin melalui Bot API (`app/telegram.php`). Bot aktif: **@bimbelrec_bot**; token diatur di `app/config.php` (`TELEGRAM_BOT_TOKEN`), daftar chat ID tujuan & sakelar aktif/nonaktif diatur dari menu **Notifikasi Telegram** (deteksi chat lewat `getUpdates` setelah mengirim `/start` ke bot, tambah chat, dan kirim pesan uji). Kegagalan Telegram tidak membatalkan pendaftaran.
- **Dashboard**: jumlah pendaftaran menunggu pembayaran, siswa aktif, total pembayaran terverifikasi bulan ini, pendaftaran bulan ini, 5 pendaftaran terbaru, aksi cepat.
- **Pendaftaran**:
  - Daftar + filter status, jalur, periode, pencarian, paginasi.
  - **Input Langsung** (`jalur = 'langsung'`): data calon siswa + pilihan paket belajar (berlaku untuk siswa baru & siswa lama; program bisa lebih dari satu) + pembayaran pendaftaran dan paket semester (bila dipilih) dicatat bersamaan dan langsung terverifikasi. Saat metode `QRIS` dipilih, panel menampilkan gambar QR; saat `Transfer Bank` dipilih, panel menampilkan nomor rekening; `Tunai` menyembunyikan panel.
  - **Verifikasi pendaftaran online** dalam satu transaksi database: baris pembayaran `jenis = 'pendaftaran'` diverifikasi, siswa baru dibuat dengan kode otomatis `REC` + tahun + 4 digit, `id_siswa` diisi, status menjadi `terverifikasi`, admin & waktu verifikasi dicatat. Untuk setiap program yang dipilih (siswa baru maupun siswa lama), `riwayat_program` dibuat otomatis; paket semester mencatat satu pembayaran program sebesar tarif (program tambahan memakai tarif 0 tanpa biaya tambahan), paket harian tidak. Untuk siswa lama, `id_siswa` ditautkan ke data induk.
  - **Pembatalan** pendaftaran berstatus `menunggu_pembayaran` → `dibatalkan`.
  - **Cetak bukti pendaftaran** yang ramah printer, memuat daftar program, rincian biaya pendaftaran + paket, total tagihan awal, dan pembayaran program bila ada.
- **Siswa**: CRUD (tambah, edit, detail, nonaktifkan/aktifkan — tidak dihapus). Detail menampilkan biodata, riwayat pendaftaran, riwayat program per periode, dan riwayat pembayaran.
- **Program Siswa** (`riwayat_program`): pilihkan program per periode hanya untuk siswa yang memiliki pendaftaran terverifikasi pada periode tersebut; harga disalin dari tabel `tarif`; mencegah duplikat (siswa + periode + program); ubah status/catatan/tanggal mulai; hapus hanya bila belum ada pembayaran.
- **Pembayaran Program**:
  - Paket **semester**: boleh beberapa kali pembayaran (cicilan) sampai total mencapai tarif; sistem menampilkan tarif, total dibayar, dan sisa tagihan; menolak kelebihan bayar dan pembayaran saat sudah lunas.
  - Paket **harian**: satu catatan per pertemuan dengan `tanggal_pertemuan`; jumlah wajib sama dengan tarif per pertemuan; pertemuan yang sama tidak boleh dicatat dua kali.
  - Nomor kuitansi otomatis `KW-YYYYMM-0001` (mengikuti bulan tanggal bayar) dan **cetak kuitansi** ramah printer (pendaftaran maupun program).
  - Program berstatus `berhenti`/`pindah` tidak dapat menerima pembayaran baru.
- **Daftar Pembayaran**: filter jenis (pendaftaran/program), periode, pencarian nomor kuitansi/nama, ringkasan total terverifikasi, total per jenis, dan rincian per metode.
- **Master Data**: Pengajar (bidang Bahasa Inggris/Umum), Program, Tarif (per jenis kelas + paket), Kelas (per periode: program, pengajar, jenjang, jenis kelas, hari, jam, kapasitas), Periode (hanya satu yang aktif).
- **Laporan** (berbasis view SQL `v_laporan_pendaftaran`, `v_laporan_pembayaran`, `v_laporan_riwayat_program`):
  - Filter periode (tahun ajaran + semester) dan rentang tanggal (untuk pendaftaran & pembayaran), filter program & status (untuk program siswa).
  - Ringkasan total, tampilan siap cetak / PDF (mode `?cetak=1`), dan **export CSV**.
- **Pengaturan**: biaya pendaftaran baru/lama, nama bank, nomor rekening, atas nama, unggah/hapus gambar QR pembayaran (JPG/PNG, maks. 2 MB, nama berkas acak disimpan di `pengaturan.qr_pembayaran`), kontak WhatsApp, alamat, nama bimbel. Nilai awal bank: **SeaBank 723791723 a.n. Rinawaty**; QR pembayaran dari folder `QR/` ditampilkan sebagai fallback bila belum ada unggahan Admin.
- **Log Aktivitas**: menampilkan jejak tindakan penting (login, verifikasi, pembatalan, tambah/ubah/hapus data, perubahan tarif, pilih program, pembayaran program, export laporan, dll.) dengan filter aksi, pencarian, rentang tanggal, dan paginasi.

---

## 2. Teknologi

| Komponen | Keterangan |
|---|---|
| Bahasa | PHP 8.x (native, PDO prepared statements) |
| Database | MariaDB 10.11 / MySQL 8 (XAMPP) |
| Tampilan | Bootstrap 5.3 + Bootstrap Icons 1.11 (CDN), CSS & JS lokal |
| Zona waktu | `Asia/Jakarta` |
| Library tambahan | Tidak ada (tanpa Composer / framework) |

Skema database mengikuti file `sql/database_bimbel_rec.sql` (13 tabel dan 3 view). Revisi pilihan paket pendaftaran menambahkan kolom nullable `id_program`, `jenis_kelas`, `paket`, dan `tarif` pada tabel `pendaftaran` (program pertama, agar tetap kompatibel dengan data lama) serta tabel `pendaftaran_program` untuk menyimpan seluruh program yang dipilih (bisa lebih dari satu). Database lama dapat dimigrasikan dengan `sql/migrasi_pendaftaran_program.sql`.

---

## 3. Struktur Folder

```
.
├── admin/                  Halaman panel admin (satu file = satu halaman)
│   ├── ajax/               Endpoint AJAX (cek siswa, notifikasi pendaftaran realtime)
│   ├── kelas/              CRUD kelas
│   ├── laporan/            Laporan pendaftaran, pembayaran, program siswa
│   ├── log/                Log aktivitas
│   ├── pembayaran/         Daftar, catat pembayaran program, cetak kuitansi
│   ├── pendaftaran/        Daftar, input langsung, detail/verifikasi, cetak bukti
│   ├── pengajar/           CRUD pengajar
│   ├── pengaturan/         Pengaturan biaya, bank, QR, kontak, alamat, notifikasi Telegram
│   ├── periode/            CRUD periode
│   ├── program/            CRUD program
│   ├── riwayat/            Program siswa (pilih, detail, edit, hapus)
│   ├── siswa/              CRUD siswa + detail
│   ├── tarif/              Edit tarif
│   ├── index.php           Dashboard
│   ├── login.php           Login admin
│   └── logout.php          Logout
├── app/
│   ├── bootstrap.php       Titik muat konfigurasi, helper, session, model
│   ├── config.php          Konfigurasi DB, base URL, batas keamanan
│   ├── database.php        Koneksi PDO
│   ├── auth.php            Autentikasi & guard admin
│   ├── csrf.php            Token CSRF
│   ├── helpers.php         Helper umum (format, validasi, nomor, paginasi, CSV)
│   ├── telegram.php        Integrasi Bot API Telegram (kirim notifikasi pendaftaran, deteksi chat, uji)
│   ├── models/             Query & aturan bisnis per entitas (PDO prepared)
│   └── views/              Template bersama (header/footer publik & admin, error, kop laporan)
├── docs/                   Dokumentasi (kamus data, struktur menu, skenario uji)
├── public/                 Halaman publik
│   ├── api/cek_kode.php    API cek kode siswa (JSON)
│   ├── assets/             CSS & JS
│   ├── daftar.php          Formulir pendaftaran online
│   ├── index.php           Beranda
│   └── sukses.php          Bukti & instruksi pembayaran
├── sql/
│   ├── database_bimbel_rec.sql        Skema final + data awal
│   ├── migrasi_pendaftaran_program.sql  Migrasi tabel pendaftaran_program untuk database lama
│   └── seed_demo.sql                  Data contoh untuk demo/skripsi
├── uploads/                Hanya untuk gambar QR pembayaran
├── setup.php               Skrip sekali pakai pembuat admin pertama (HAPUS setelah dipakai)
├── .htaccess               Proteksi dasar folder app/sql
└── README.md
```

---

## 4. Persyaratan

- XAMPP dengan **PHP 8.0+** (disarankan 8.1/8.2) dan **MySQL/MariaDB**.
- Ekstensi PHP: `pdo_mysql`, `mbstring`, `fileinfo` (bawaan XAMPP); `curl` atau `allow_url_fopen` untuk notifikasi Telegram (bawaan XAMPP).
- Browser modern (Chrome/Edge/Firefox).
- Koneksi internet untuk memuat Bootstrap & Bootstrap Icons dari CDN dan mengirim notifikasi Telegram.

---

## 5. Langkah Instalasi (XAMPP)

### 5.1 Siapkan folder
1. Salin folder proyek ke `C:\xampp\htdocs\`.
2. **Disarankan** mengganti nama folder menjadi `bimbel-rec` agar URL rapi:
   `C:\xampp\htdocs\bimbel-rec`
   (Nama folder dengan spasi/tanda kurung tetap berfungsi karena `BASE_URL` dideteksi otomatis, tetapi URL akan mengandung `%20`.)

### 5.2 Jalankan layanan
Buka **XAMPP Control Panel** → Start **Apache** dan **MySQL**.

### 5.3 Impor database
Pilih salah satu cara:

- **phpMyAdmin**: buka `http://localhost/phpmyadmin` → tab **Import** → pilih `sql/database_bimbel_rec.sql` → **Go**. File sudah berisi `CREATE DATABASE bimbel_rec` dan `USE bimbel_rec`.
- **Command line** (PowerShell, dari folder proyek):
  ```powershell
  Get-Content "sql\database_bimbel_rec.sql" -Raw -Encoding UTF8 | C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4
  ```

Jika user/password MySQL Anda berbeda, sesuaikan `DB_USER` / `DB_PASS` di `app/config.php`.

> Database yang sudah berjalan dari versi sebelumnya cukup menjalankan `sql/migrasi_pendaftaran_program.sql` (aman diulang) untuk membuat tabel `pendaftaran_program` dan menyalin pilihan program lama. Skema `sql/database_bimbel_rec.sql` sudah memuat tabel tersebut untuk instalasi baru.

### 5.4 Buat admin pertama (sekali pakai)
1. Buka `http://localhost/bimbel-rec/setup.php`.
2. Isi **Nama Lengkap**, **Username** (huruf kecil, angka, titik, garis bawah; 3–50 karakter), **Password** (minimal 8 karakter), dan ulangi password.
3. Setelah berhasil, **hapus file `setup.php`** dari folder proyek.
   > `setup.php` menolak dijalankan bila sudah ada akun admin. Password admin disimpan sebagai hash **bcrypt** (`password_hash(..., PASSWORD_BCRYPT)`, panjang 60 karakter berawalan `$2y$`) di kolom `admin.password_hash`.
   >
   > Bila Anda lupa password atau ingin mengganti password admin, buat hash bcrypt baru lewat PHP:
   > ```powershell
   > C:\xampp\php\php.exe -r "echo password_hash('PasswordBaruAnda', PASSWORD_BCRYPT), PHP_EOL;"
   > ```
   > Salin hash yang tercetak (contoh `$2y$10$...`), lalu jalankan di phpMyAdmin (menu **SQL**) atau MySQL:
   > ```sql
   > UPDATE admin SET password_hash = '$2y$10$ganti_dengan_hash_bcrypt_anda' WHERE username = 'admin';
   > ```
   > Cara yang sama berlaku untuk akun `admin2` / `adminrec` (ganti `username`). Password asli tidak pernah disimpan di database, hanya hash bcrypt-nya.
   >
   > Atau jika masih tahu password lama dan database sudah menyimpan hash MD5 (versi sebelumnya), cukup login sekali — hash otomatis di-upgrade ke bcrypt.

### 5.5 (Opsional) Impor data demo
Untuk keperluan demonstrasi/sidang, impor `sql/seed_demo.sql` **setelah** langkah 5.4 (karena data demo memakai `id_admin = 1`):
- phpMyAdmin: pilih database `bimbel_rec` → tab **Import** → pilih `sql/seed_demo.sql` → **Go**.
- Command line:
  ```powershell
  Get-Content "sql\seed_demo.sql" -Raw -Encoding UTF8 | C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4
  ```

Data demo berisi 8 siswa, 7 kelas, 9 pendaftaran (7 terverifikasi, 1 menunggu pembayaran, 1 dibatalkan), 9 program siswa, dan 17 pembayaran terverifikasi (total Rp 2.865.000). Tanggal data mengikuti tanggal hari ini saat seed dijalankan. Jalankan seed hanya pada database bersih.

### 5.6 Akses aplikasi
| Halaman | URL |
|---|---|
| Beranda publik | `http://localhost/bimbel-rec/public/` |
| Pendaftaran online | `http://localhost/bimbel-rec/public/daftar.php` |
| Login admin | `http://localhost/bimbel-rec/admin/login.php` |
| Dashboard admin | `http://localhost/bimbel-rec/admin/index.php` |

Setelah login, pastikan menu **Pengaturan** sudah sesuai (biaya pendaftaran, bank, nomor rekening, atas nama, QR pembayaran, kontak, alamat). Nilai awal sudah berisi SeaBank `723791723` a.n. `Rinawaty`, dan QR dari folder `QR/` otomatis dipakai bila belum ada gambar QR unggahan Admin.

Untuk mengaktifkan notifikasi Telegram: buka menu **Notifikasi Telegram** → buka bot **@bimbelrec_bot** di Telegram lalu kirim `/start` → klik **Deteksi Chat ID** dan tambahkan chat yang muncul → klik **Kirim Pesan Uji**. Setelah itu setiap pendaftaran online baru otomatis dikirim ke chat tersebut.

> Bila nama folder tidak diubah, ganti `bimbel-rec` pada URL dengan `REC%20(RIna%20English%20Course)`.

---

## 6. Konfigurasi

File `app/config.php`:

| Konstanta | Default | Keterangan |
|---|---|---|
| `APP_DEBUG` | `true` | Tampilkan detail error saat pengembangan. **Set `false`** untuk produksi. |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | `127.0.0.1`, `3306`, `bimbel_rec`, `root`, kosong | Koneksi database. |
| `BASE_URL` | terdeteksi otomatis | Dihitung dari `DOCUMENT_ROOT` dan lokasi proyek, sehingga aman bila folder diganti nama. |
| `UPLOAD_MAX_BYTES` | 2 MB | Batas ukuran gambar QR. |
| `LOGIN_MAX_ATTEMPT` / `LOGIN_WINDOW_MIN` | 5 / 15 menit | Batas gagal login per IP (aktif karena `LOGIN_THROTTLE_ENABLED = true`). |
| `DAFTAR_MAX_ATTEMPT` / `DAFTAR_WINDOW_MIN` | 5 / 60 menit | Batas kiriman formulir pendaftaran online per IP. |
| `TELEGRAM_BOT_TOKEN` | token bot dari @BotFather (bisa lewat env `TELEGRAM_BOT_TOKEN` atau `app/config.local.php`) | Token bot Telegram; kosongkan untuk menonaktifkan integrasi. Chat ID tujuan (kunci `telegram_chat_ids`) dan sakelar `telegram_notif_aktif` diatur dari menu **Notifikasi Telegram**. |
| `TELEGRAM_API_TIMEOUT` | 8 detik | Batas waktu request ke Bot API Telegram. |
| `PER_PAGE` | 10 | Jumlah baris per halaman. |

Zona waktu diset `Asia/Jakarta` di `app/config.php`.

**Token bot Telegram jangan di-commit ke Git.** Isi token lewat environment variable `TELEGRAM_BOT_TOKEN`, atau buat file `app/config.local.php` (sudah masuk `.gitignore`) dengan isi:

```php
<?php
define('TELEGRAM_BOT_TOKEN', 'token-dari-BotFather');
```

Folder `uploads/` harus dapat ditulis oleh PHP (default XAMPP sudah bisa). Folder ini hanya menyimpan gambar QR pembayaran dengan nama acak; `.htaccess` di dalamnya mematikan eksekusi skrip.

---

## 7. Aturan Bisnis Penting

1. **Nomor otomatis** (dibuat aman dengan `GET_LOCK` MySQL):
   - Pendaftaran: `REC-YYYYMM-0001` (bulan saat mendaftar).
   - Kuitansi: `KW-YYYYMM-0001` (bulan dari `tanggal_bayar`).
   - Kode siswa baru: `REC` + tahun berjalan + 4 digit (contoh `REC20260009`).
2. **Pendaftaran online**: siswa baru maupun siswa lama wajib memilih minimal satu program (boleh lebih dari satu), jenis kelas (`reguler`/`privat`), dan paket (`semester`/`harian`); tarif diambil dari tabel `tarif` saat mendaftar. Masuk sebagai `menunggu_pembayaran` dan belum membuat baris pembayaran. Pembayaran baru dicatat saat admin melakukan **Verifikasi** di detail pendaftaran. Satu kombinasi jenis kelas + paket berlaku untuk semua program terpilih.
3. **Verifikasi online** (satu transaksi): kunci baris pendaftaran → siswa baru dibuat / siswa lama ditautkan → baris `pembayaran` (`jenis='pendaftaran'`, `status='terverifikasi'`, metode sesuai pilihan admin) → pendaftaran menjadi `terverifikasi` → kode siswa otomatis untuk siswa baru. Untuk setiap program yang dipilih, `riwayat_program` dibuat otomatis; paket `semester` mencatat satu `pembayaran` program sebesar tarif pada program utama (program tambahan dibuat dengan tarif 0 karena termasuk paket, tanpa biaya tambahan), sedangkan paket `harian` tidak. Berlaku untuk siswa baru maupun siswa lama.
4. **Pendaftaran langsung**: pendaftaran + pembayaran terverifikasi + siswa baru + pilihan paket diproses sekaligus. Paket semester menerbitkan satu kuitansi pendaftaran dan satu kuitansi program (berlaku untuk semua program terpilih); paket harian hanya kuitansi pendaftaran.
5. **Pembatalan** hanya untuk status `menunggu_pembayaran`; status `dibatalkan` tidak dapat diverifikasi lagi.
6. **Program siswa** hanya untuk siswa berstatus aktif yang memiliki pendaftaran terverifikasi pada periode terpilih. Satu siswa hanya boleh satu kali mengambil program yang sama pada periode yang sama. Tarif disalin dari tabel `tarif` saat disimpan dan tidak ikut berubah bila tarif diubah kemudian.
7. **Pembayaran program**:
   - Paket `semester` dari pendaftaran sudah dibayar penuh di awal (biaya pendaftaran + tarif paket). Menu **Pembayaran Program** tetap mendukung pencatatan cicilan untuk riwayat program yang belum lunas; total pembayaran tidak boleh melebihi tarif dan pembayaran ditolak bila sudah lunas.
   - Paket `harian` tidak membayar biaya program saat pendaftaran; pembayaran dicatat per pertemuan (`tanggal_pertemuan` wajib, satu tanggal pertemuan hanya satu pembayaran, jumlah harus sama dengan tarif per pertemuan) saat siswa datang ke tempat les.
   - Program berstatus `berhenti`/`pindah` ditolak untuk pembayaran baru.
   - `tanggal_bayar` tidak boleh melebihi hari ini.
8. **Periode**: hanya satu periode aktif. Mengaktifkan periode lain otomatis menonaktifkan yang lama.
9. **Siswa tidak dihapus**, hanya dinonaktifkan. Program siswa dapat dihapus hanya bila belum ada pembayaran.
10. **Laporan pembayaran** hanya menghitung pembayaran berstatus `terverifikasi`.
11. **Notifikasi Telegram**: setiap pendaftaran online baru berstatus `menunggu_pembayaran` mengirim pesan ke semua chat ID tujuan (nomor, nama, HP wali, daftar program, paket, total dibayar saat daftar, waktu daftar, tautan detail admin). Pengiriman hanya satu arah (sistem → Telegram), tidak memblokir penyimpanan pendaftaran, dan galat koneksi dicatat di log PHP.

---

## 8. Keamanan

- Semua query memakai **PDO prepared statements**; tidak ada SQL di file view.
- Semua output di-escape dengan `htmlspecialchars` (`e()`).
- Semua form POST (publik & admin) memakai **token CSRF**; token salah → HTTP 419 dengan halaman error yang ramah.
- Password admin disimpan sebagai hash **bcrypt** di `admin.password_hash` dan diverifikasi dengan `admin_password_verify()` (`password_verify()`). Hash dibuat dengan `password_hash($password, PASSWORD_BCRYPT)` melalui `admin_password_hash()` (dipakai `setup.php` / `admin_create()`). Hash MD5 lama (32 karakter hex) tetap dikenali agar akun lama tidak terkunci, lalu otomatis di-upgrade ke bcrypt saat login berhasil. Untuk mengganti password, buat hash bcrypt baru dengan perintah di bagian 5.4 lalu `UPDATE admin SET password_hash = '<hash>' WHERE username = '...';`.
- Setiap halaman admin memanggil `require_admin()`; sesi di-regenerasi saat login, cookie sesi `httponly` + `samesite=Lax`.
- Login dibatasi per IP (5 kali gagal / 15 menit); pendaftaran online & cek kode juga dibatasi per IP.
- Unggah QR divalidasi ekstensi, MIME/gambar sebenarnya, dan ukuran maks. 2 MB; nama berkas diacak.
- Pesan error ke pengguna bersifat umum; detail teknis hanya masuk `error_log`.
- Folder `app/` dan `sql/` diproteksi `.htaccess` (Apache).

---

## 9. Dokumentasi

- [Kamus Data](docs/kamus_data.md) — penjelasan tabel, kolom, relasi, dan view.
- [Struktur Menu](docs/struktur_menu.md) — peta menu publik & admin beserta file dan hak akses.
- [Skenario Uji Black-Box](docs/skenario_uji.md) — tabel skenario pengujian fitur (valid & tidak valid).

---

## 10. Troubleshooting

| Masalah | Penyebab & solusi |
|---|---|
| Halaman putih / error 500 | Set `APP_DEBUG` ke `true` sementara, periksa `C:\xampp\php\logs\php_error_log` atau log Apache. Pastikan ekstensi `pdo_mysql` aktif. |
| `SQLSTATE[HY000] [1045]` | User/password MySQL di `app/config.php` tidak cocok. |
| `Unknown database 'bimbel_rec'` | Impor `sql/database_bimbel_rec.sql` terlebih dahulu. |
| URL mengandung `%20` | Nama folder proyek mengandung spasi. Ganti nama folder menjadi `bimbel-rec`. |
| Halaman error 419 saat kirim form | Sesi kedaluwarsa / token CSRF tidak cocok. Muat ulang halaman lalu kirim lagi. |
| Gambar QR gagal diunggah | Pastikan format JPG/PNG, ukuran ≤ 2 MB, dan folder `uploads/` dapat ditulis. |
| Halaman sukses tidak menampilkan QR/rekening | Isi data bank dan unggah QR di menu **Pengaturan**. |
| Notifikasi Telegram tidak masuk | Pastikan token bot di `app/config.php` / `app/config.local.php` / env `TELEGRAM_BOT_TOKEN` benar, sudah mengirim `/start` ke @bimbelrec_bot, chat ID ditambahkan lewat **Notifikasi Telegram** → **Deteksi Chat ID**, sakelar aktif, dan server terhubung internet. Klik **Kirim Pesan Uji** untuk melihat pesan galat dari Telegram. |
| Login selalu gagal | Periksa username/password; tunggu 15 menit bila terkena batas percobaan gagal (5 kali / 15 menit per IP). Bila perlu, set ulang `admin.password_hash` dengan hash bcrypt baru (lihat bagian 5.4). |
| Laporan bulan ini kosong setelah impor data demo | Data demo memakai tanggal saat seed dijalankan; impor ulang seed pada database bersih bila perlu. |
| `setup.php` menolak dijalankan | Sudah ada akun admin (setup hanya sekali). Login langsung atau kosongkan tabel `admin` bila ingin mengulang. |
