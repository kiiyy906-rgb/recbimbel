# Struktur Menu dan Peta Halaman

**Sistem Informasi Manajemen Bimbel REC (Rina English Course)**

Dokumen ini menjelaskan struktur navigasi situs publik dan panel admin, file yang menangani setiap halaman, serta hak aksesnya.

- **Situs publik:** `http://localhost/bimbel-rec/public/` (tanpa login)
- **Panel admin:** `http://localhost/bimbel-rec/admin/` (wajib login)
- **Setup awal:** `http://localhost/bimbel-rec/setup.php` (sekali pakai, hapus setelah admin dibuat)

> Jika folder proyek belum diganti nama menjadi `bimbel-rec`, sesuaikan bagian `bimbel-rec` pada URL.

---

## 1. Peta Navigasi

```
SITUS PUBLIK (tanpa login)
├── Beranda  (/public/index.php)
│   ├── Profil bimbel            (#profil)
│   ├── Program                  (#program)
│   ├── Biaya / Tarif            (#biaya)
│   ├── Alur pendaftaran         (#alur)
│   └── Kontak & alamat          (#kontak)
├── Pendaftaran Online  (/public/daftar.php)
│   ├── Siswa Baru  (form biodata lengkap)
│   └── Siswa Lama  (kode siswa → Cek Kode → biodata otomatis)
│       └── API cek kode  (/public/api/cek_kode.php)  [JSON, AJAX]
└── Halaman Sukses  (/public/sukses.php)
    ├── Nomor pendaftaran + nominal + instruksi bank/QR
    └── Cari ulang bukti (no. pendaftaran + no. HP wali)

SETUP AWAL
└── Setup Admin Pertama  (/setup.php)  → hanya bila tabel admin kosong

PANEL ADMIN (wajib login)
├── Login  (/admin/login.php)  ── Logout (/admin/logout.php)
├── Dashboard  (/admin/index.php)
├── Pendaftaran  (/admin/pendaftaran/index.php)
│   ├── Detail & Verifikasi / Pembatalan  (detail.php?id=…)
│   ├── Input Pendaftaran Langsung        (tambah.php)
│   └── Cetak Bukti Pendaftaran           (cetak.php?id=…)
├── Siswa  (/admin/siswa/index.php)
│   ├── Tambah  (tambah.php)
│   ├── Edit    (edit.php?id=…)
│   └── Detail  (detail.php?id=…)  ── riwayat pendaftaran, program, pembayaran
├── Program Siswa  (/admin/riwayat/index.php)
│   ├── Tambah  (tambah.php)
│   ├── Edit    (edit.php?id=…)  ── status, catatan, tanggal mulai
│   └── Detail  (detail.php?id=…)  ── info + pembayaran + hapus (bila belum ada pembayaran)
├── Pembayaran  (/admin/pembayaran/index.php)
│   ├── Catat Pembayaran Program  (tambah.php?id_riwayat=…)
│   └── Cetak Kuitansi            (cetak.php?id=…)
├── Master Data
│   ├── Pengajar  (/admin/pengajar/index.php)  → tambah.php, edit.php?id=…
│   ├── Program   (/admin/program/index.php)   → tambah.php, edit.php?id=…
│   ├── Tarif     (/admin/tarif/index.php)     → edit semua tarif dalam satu form
│   ├── Kelas     (/admin/kelas/index.php)     → tambah.php, edit.php?id=…
│   └── Periode   (/admin/periode/index.php)   → tambah.php, edit.php?id=…
├── Laporan
│   ├── Laporan Pendaftaran  (/admin/laporan/pendaftaran.php)
│   ├── Laporan Pembayaran   (/admin/laporan/pembayaran.php)
│   └── Laporan Program      (/admin/laporan/riwayat.php)
└── Sistem
    ├── Pengaturan           (/admin/pengaturan/index.php)
    ├── Notifikasi Telegram  (/admin/pengaturan/telegram.php)
    └── Log Aktivitas        (/admin/log/index.php)
```

---

## 2. Halaman Publik

| Halaman | File | Isi / Fungsi | Akses |
|---|---|---|---|
| Beranda | `public/index.php` | Hero + tombol **Daftar Sekarang**; profil; daftar program aktif; tabel biaya (tarif dari `tarif` + biaya pendaftaran dari `pengaturan`); alur pendaftaran; kontak WA, alamat, tombol daftar | Publik |
| Pendaftaran Online | `public/daftar.php` | Form pendaftaran siswa baru (biodata) / siswa lama (kode siswa); bagian **Pilihan Paket Belajar** berlaku untuk kedua kategori dengan program belajar bisa dipilih lebih dari satu (checkbox `id_program[]`), jenis kelas, dan paket semester/harian; ringkasan biaya dinamis (paket semester = biaya pendaftaran + tarif paket sekali, tanpa biaya tambahan untuk program lain); pilihan metode pembayaran **QRIS** (QR tampil) / **No Rekening** (nomor rekening tampil) untuk kedua kategori; validasi server, CSRF, honeypot, batas percobaan per IP | Publik |
| API Cek Kode | `public/api/cek_kode.php` | Mengembalikan JSON data siswa aktif berdasarkan `kode` (dipakai tombol **Cek Kode** pada form siswa lama) | Publik (AJAX) |
| Halaman Sukses | `public/sukses.php` | Menampilkan nomor pendaftaran, daftar program belajar, rincian biaya pendaftaran + paket, total yang harus dibayar, pilihan metode pembayaran **QRIS** (menampilkan QR) / **No Rekening** (menampilkan rekening SeaBank + tombol salin), langkah pembayaran; form pencarian bukti dengan nomor pendaftaran + no HP wali | Publik (data hanya tampil bila nomor ada di sesi pendaftar atau lolos pencarian) |
| Aset publik | `public/assets/css/style.css`, `public/assets/js/app.js` | Gaya tampilan (termasuk cetak & notifikasi admin) dan interaksi form (toggle kategori, cek kode, hitung biaya, info tarif, pilih metode QRIS/no rekening, salin nomor rekening, polling notifikasi admin) | Publik |
| Gambar QR | `uploads/` | Hanya menyimpan gambar QR pembayaran dengan nama acak; `.htaccess` mematikan eksekusi skrip | Publik (baca) |

Alur pendaftaran online:

1. Pengunjung membuka **Daftar Sekarang** → `public/daftar.php`.
2. Memilih **Siswa Baru** (isi biodata) atau **Siswa Lama** (isi kode siswa → **Cek Kode** → biodata terisi otomatis), lalu pada bagian **Pilihan Paket Belajar** mencentang satu atau lebih program, memilih jenis kelas, dan memilih paket.
3. Memilih metode pembayaran **QRIS** (panel QR tampil) atau **No Rekening** (panel nomor rekening tampil); pilihan ini berlaku untuk siswa baru maupun siswa lama.
4. Kirim formulir → sistem memvalidasi CSRF, honeypot, batas percobaan per IP, periode aktif, biodata, dan pilihan paket (minimal satu program, jenis kelas, paket; tarif diambil dari tabel `tarif`).
5. Data tersimpan di `pendaftaran` (`jalur = 'online'`, `status = 'menunggu_pembayaran'`) dengan nomor `REC-YYYYMM-0001`; kolom `pendaftaran.id_program/jenis_kelas/paket/tarif` berisi program pertama, dan seluruh program terpilih disimpan di `pendaftaran_program` (berlaku untuk siswa baru maupun siswa lama).
6. Pengunjung diarahkan ke `public/sukses.php?no=…` untuk melihat nomor, daftar program, rincian biaya (semester = pendaftaran + tarif paket sekali, tanpa biaya tambahan untuk program lain; harian = pendaftaran saja), serta instruksi pembayaran dengan pilihan metode **QRIS** (QR tampil) atau **No Rekening** (nomor rekening tampil); metode yang dipilih saat mendaftar langsung terpilih.
7. Admin mendapat notifikasi realtime di topbar (lonceng + badge + toast) saat ada pendaftaran baru berstatus `menunggu_pembayaran`, dan bila integrasi Telegram aktif & chat ID tujuan terisi, bot Telegram juga mengirim pesan berisi rincian pendaftaran + tautan detail admin (galat Telegram tidak membatalkan pendaftaran). Admin lalu memverifikasi pendaftaran di panel admin; siswa baru mendapat kode `REC` + tahun + 4 digit, `riwayat_program` dibuat otomatis untuk setiap program terpilih, dan paket semester langsung mencatat satu pembayaran program sebesar tarif (program tambahan tanpa biaya tambahan).

---

## 3. Autentikasi Admin

| Halaman / Aksi | File | Keterangan |
|---|---|---|
| Login | `admin/login.php` | Form username + password; verifikasi bcrypt (`admin_password_verify()` → `password_verify()`, hash MD5 lama dikenali & di-upgrade ke bcrypt saat login berhasil); `session_regenerate_id()`; batas 5 percobaan gagal per 15 menit per IP (`LOGIN_THROTTLE_ENABLED = true`); mencatat `last_login` dan log `login` / `login_gagal` |
| Logout | `admin/logout.php` | POST + CSRF; menghapus sesi; mencatat log `logout` |
| Setup admin pertama | `setup.php` | Hanya berjalan bila tabel `admin` kosong; membuat admin dengan hash bcrypt (`password_hash(..., PASSWORD_BCRYPT)`); mencatat log `setup_admin`; menampilkan pesan agar file dihapus |
| Proteksi halaman | `app/auth.php` (`require_admin()`) | Dipanggil di baris awal setiap halaman admin; bila belum login → redirect ke `admin/login.php` dengan pesan "Silakan login terlebih dahulu." |

Seluruh halaman di bawah folder `admin/` (kecuali `login.php`, `logout.php`, dan endpoint `ajax/cek_siswa.php` yang juga mensyaratkan login) memerlukan sesi admin.

---

## 4. Menu Panel Admin

Sidebar admin dikelompokkan menjadi empat bagian. Setiap item menu ditandai aktif (`$active`) sesuai halaman yang sedang dibuka.

Topbar admin (semua halaman setelah login) memiliki **lonceng notifikasi pendaftaran** di samping menu profil: badge jumlah pendaftaran berstatus `menunggu_pembayaran`, dropdown daftar pendaftaran terbaru (nama, nomor, total, waktu daftar, tautan ke detail), dan toast "Pendaftaran Baru" saat jumlah bertambah. Notifikasi diperbarui otomatis setiap 5 detik selama halaman admin terbuka. Selain lonceng, pendaftaran online baru juga dikirim ke chat Telegram tujuan melalui bot **@bimbelrec_bot** (menu **Notifikasi Telegram**).

### 4.1 Menu Utama

| Menu | URL | Halaman Terkait | Fungsi |
|---|---|---|---|
| **Dashboard** | `admin/index.php` | `admin/index.php` | Kartu statistik: pendaftaran menunggu pembayaran, siswa aktif, total pembayaran terverifikasi bulan ini, pendaftaran bulan ini; tabel 5 pendaftaran terbaru; aksi cepat |
| **Pendaftaran** | `admin/pendaftaran/index.php` | `index.php` | Daftar pendaftaran; filter status, jalur, periode; pencarian nama/no. pendaftaran/no. HP; paginasi; tombol **Input Langsung** |
| | | `pendaftaran/tambah.php` | Input pendaftaran langsung (`jalur = 'langsung'`): data calon + pilihan paket belajar untuk siswa baru & siswa lama (program bisa lebih dari satu tanpa biaya tambahan) + pembayaran; siswa baru & `riwayat_program` untuk setiap program dibuat otomatis; paket semester menerbitkan kuitansi pendaftaran + satu kuitansi program (berlaku untuk semua program terpilih); status langsung `terverifikasi`; panel info menampilkan QR saat metode QRIS atau nomor rekening saat Transfer Bank |
| | | `pendaftaran/detail.php?id=…` | Detail pendaftaran, daftar program terpilih, & rincian biaya paket; form **Verifikasi** (untuk status `menunggu_pembayaran`) dengan panel info QR/rekening mengikuti metode; form **Batalkan** (hanya status `menunggu_pembayaran`); tabel pembayaran pendaftaran dan pembayaran paket program (semua program); tautan cetak bukti |
| | | `pendaftaran/cetak.php?id=…` | Bukti pendaftaran siap cetak (kop, nomor, data, daftar program, rincian biaya pendaftaran + paket, total tagihan awal, status, pembayaran pendaftaran dan program) |
| **Siswa** | `admin/siswa/index.php` | `index.php` | Daftar siswa; pencarian nama/kode/no. HP; filter status; paginasi; aksi nonaktifkan/aktifkan; tombol **Tambah Siswa** |
| | | `siswa/tambah.php`, `siswa/edit.php?id=…` | Form tambah/edit biodata siswa (kode siswa otomatis untuk siswa baru) |
| | | `siswa/detail.php?id=…` | Biodata siswa, riwayat pendaftaran, riwayat program per periode, riwayat pembayaran |
| **Program Siswa** | `admin/riwayat/index.php` | `index.php` | Daftar program siswa; filter periode, program, status; pencarian nama/kode siswa; paginasi; tombol **Pilih Program** |
| | | `riwayat/tambah.php` | Pilihkan program ke siswa: hanya siswa aktif dengan pendaftaran terverifikasi pada periode terpilih; tarif disalin dari `tarif`; cegah duplikat (siswa + periode + program); pilih kelas (opsional) |
| | | `riwayat/edit.php?id=…` | Ubah status (`aktif`/`selesai`/`pindah`/`berhenti`), catatan, tanggal mulai |
| | | `riwayat/detail.php?id=…` | Detail program siswa, ringkasan pembayaran (tarif, total dibayar, sisa), tombol hapus (hanya bila belum ada pembayaran) |
| **Pembayaran** | `admin/pembayaran/index.php` | `index.php` | Daftar pembayaran (pendaftaran & program); filter jenis, periode; pencarian no. kuitansi/nama; ringkasan total terverifikasi, total per jenis, rincian per metode; paginasi |
| | | `pembayaran/tambah.php` | Pilih program siswa lalu catat pembayaran program (semester: cicilan; harian: per pertemuan); nomor kuitansi otomatis; panel info menampilkan QR saat metode QRIS atau nomor rekening saat Transfer Bank |
| | | `pembayaran/cetak.php?id=…` | Kuitansi siap cetak (pendaftaran atau program); menampilkan total dibayar s.d. kuitansi tersebut dan sisa tagihan |

### 4.2 Master Data

| Menu | URL | Halaman Terkait | Fungsi |
|---|---|---|---|
| **Pengajar** | `admin/pengajar/index.php` | `index.php` | Daftar pengajar; pencarian; ubah status aktif/nonaktif; hapus (ditolak bila dipakai kelas) |
| | | `pengajar/tambah.php`, `pengajar/edit.php?id=…` | Form pengajar: nama, bidang (`Bahasa Inggris`/`Umum`), pendidikan terakhir, no. HP |
| **Program** | `admin/program/index.php` | `index.php` | Daftar program; pencarian; ubah status; hapus (ditolak bila dipakai kelas/program siswa) |
| | | `program/tambah.php`, `program/edit.php?id=…` | Form program: nama (unik), deskripsi |
| **Tarif** | `admin/tarif/index.php` | `index.php` | Edit harga & keterangan untuk 4 kombinasi `jenis_kelas × paket`; perubahan dicatat ke log `ubah_tarif` |
| **Kelas** | `admin/kelas/index.php` | `index.php` | Daftar kelas; filter periode; pencarian kelas/program/pengajar; ubah status; hapus (ditolak bila dipakai program siswa) |
| | | `kelas/tambah.php`, `kelas/edit.php?id=…` | Form kelas: periode, program, pengajar, nama kelas, jenjang, jenis kelas, hari, jam mulai/selesai, kapasitas |
| **Periode** | `admin/periode/index.php` | `index.php` | Daftar periode; tombol **Aktifkan** (menonaktifkan periode lain); hapus (ditolak untuk periode aktif atau yang sudah dipakai) |
| | | `periode/tambah.php`, `periode/edit.php?id=…` | Form periode: tahun ajaran (`2026/2027`), semester (`Ganjil`/`Genap`), tanggal mulai/selesai |

### 4.3 Laporan

Semua laporan dapat difilter, dicetak (`?cetak=1`, kop cetak + `window.print()`), dan diekspor ke CSV (`?aksi=export`, delimiter `;`, UTF-8 BOM, seluruh baris sesuai filter, tercatat di log `export_laporan`).

| Menu | URL | Sumber Data | Filter | Ringkasan |
|---|---|---|---|---|
| **Laporan Pendaftaran** | `admin/laporan/pendaftaran.php` | `v_laporan_pendaftaran` | Periode (tahun ajaran + semester), rentang tanggal daftar | Jumlah pendaftaran, terverifikasi, menunggu/dibatalkan, total biaya, biaya terverifikasi |
| **Laporan Pembayaran** | `admin/laporan/pembayaran.php` | `v_laporan_pembayaran` (hanya `status = 'terverifikasi'`) | Periode, rentang tanggal bayar | Total pembayaran, total pendaftaran, total program, rincian per metode (tunai/transfer/qris) |
| **Laporan Program** | `admin/laporan/riwayat.php` | `v_laporan_riwayat_program` | Periode, program, status | Total tarif, total dibayar, tunggakan, jumlah paket semester lunas, sisa tagihan per baris |

### 4.4 Sistem

| Menu | URL | Fungsi |
|---|---|---|
| **Pengaturan** | `admin/pengaturan/index.php` | Form pengaturan: nama bimbel, alamat, kontak WA 1 & 2, biaya pendaftaran baru & lama, nama bank, nomor rekening, atas nama, unggah/hapus gambar QR pembayaran (JPG/PNG, maks. 2 MB, nama acak), pratinjau QR; kartu ringkasan **Notifikasi Telegram** + tautan ke pengaturannya |
| **Notifikasi Telegram** | `admin/pengaturan/telegram.php` | Status bot (@bimbelrec_bot, `getMe`) & token tersamar; sakelar `telegram_notif_aktif`; textarea Chat ID tujuan (`telegram_chat_ids`, boleh banyak, angka/negatif grup/@username kanal); tombol **Simpan**, **Deteksi Chat ID** (`getUpdates`, lalu tambahkan chat), **Kirim Pesan Uji**; panduan mengirim `/start` ke bot; daftar chat terdeteksi |
| **Log Aktivitas** | `admin/log/index.php` | Daftar log; filter aksi (pilihan dari aksi yang pernah tercatat), pencarian keterangan/tabel/IP/admin, rentang tanggal; paginasi; label aksi ramah |

---

## 5. Endpoint Pendukung (Non-Menu)

| Endpoint | File | Metode | Akses | Keterangan |
|---|---|---|---|---|
| Cek kode siswa (publik) | `public/api/cek_kode.php` | GET `?kode=…` | Publik | JSON `{ok, siswa}` atau `{ok:false, message}`; dibatasi 30 pemeriksaan per IP |
| Cek siswa (admin) | `admin/ajax/cek_siswa.php` | GET `?kode=…` | Wajib login | JSON untuk mengisi otomatis form pendaftaran langsung siswa lama |
| Notifikasi pendaftaran (admin) | `admin/ajax/notifikasi_pendaftaran.php` | GET | Wajib login | JSON `{ok, count, items, server_time}` berisi jumlah dan maks. 10 pendaftaran terbaru berstatus `menunggu_pembayaran` (dipanggil polling 5 detik oleh lonceng topbar admin); tanpa login → HTTP 401 |
| Export CSV laporan | `admin/laporan/{pendaftaran,pembayaran,riwayat}.php?aksi=export` | GET | Wajib login | Mengunduh CSV sesuai filter aktif |
| Mode cetak laporan | `admin/laporan/{pendaftaran,pembayaran,riwayat}.php?cetak=1` | GET | Wajib login | Menampilkan kop cetak dan memanggil dialog cetak browser |
| Cetak bukti pendaftaran | `admin/pendaftaran/cetak.php?id=…` | GET | Wajib login | Halaman cetak bukti pendaftaran |
| Cetak kuitansi | `admin/pembayaran/cetak.php?id=…` | GET | Wajib login | Halaman cetak kuitansi pembayaran |

---

## 6. Hak Akses

| Area | Pengunjung (tanpa login) | Admin (login) |
|---|---|---|
| Beranda, pendaftaran online, sukses, API cek kode publik | Ya | Ya |
| Dashboard dan seluruh menu admin | Tidak (redirect ke login) | Ya |
| Export CSV & mode cetak laporan | Tidak (redirect ke login) | Ya |
| Cek siswa (admin) | Tidak | Ya |
| `setup.php` | Hanya saat belum ada admin | Ditolak setelah admin ada |
| Folder `app/`, `sql/` | Ditolak oleh `.htaccess` (Apache) | - |

---

## 7. Peta File

```
public/
├── index.php              Beranda
├── daftar.php             Formulir pendaftaran online
├── sukses.php             Halaman sukses & cari bukti
├── api/cek_kode.php       API cek kode siswa (JSON)
└── assets/
    ├── css/style.css      Gaya publik, admin, dan aturan cetak
    └── js/app.js          Interaksi form publik & admin

admin/
├── login.php              Login admin
├── logout.php             Logout admin
├── index.php              Dashboard
├── ajax/cek_siswa.php     Cek siswa untuk form pendaftaran langsung
├── ajax/notifikasi_pendaftaran.php  Polling notifikasi pendaftaran menunggu verifikasi
├── pendaftaran/           index, tambah, detail, cetak
├── siswa/                 index, tambah, edit, _form, detail
├── riwayat/               index, tambah, edit, detail
├── pembayaran/            index, tambah, cetak
├── pengajar/              index, tambah, edit, _form
├── program/               index, tambah, edit, _form
├── tarif/                 index
├── kelas/                 index, tambah, edit, _form
├── periode/               index, tambah, edit, _form
├── laporan/               pendaftaran, pembayaran, riwayat
├── pengaturan/            index, telegram
└── log/                   index

app/
├── bootstrap.php          Titik muat konfigurasi, helper, sesi, model
├── config.php             Konfigurasi DB, base URL, batas keamanan
├── database.php           Koneksi PDO
├── auth.php               Login/logout/guard admin
├── csrf.php               Token CSRF
├── helpers.php            Helper format, validasi, nomor otomatis, paginasi, CSV, log
├── telegram.php           Integrasi Bot API Telegram (sendMessage, getUpdates, getMe, notifikasi pendaftaran)
├── models/                Query & aturan bisnis per entitas
└── views/                 admin_header, admin_footer, public_header, public_footer,
                           payment_info, error_page, laporan_print

setup.php                  Setup admin pertama (sekali pakai)
uploads/                   Gambar QR pembayaran (nama acak) + .htaccess
sql/                       database_bimbel_rec.sql, seed_demo.sql
docs/                      kamus_data.md, struktur_menu.md, skenario_uji.md
```
