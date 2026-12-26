# Kamus Data

**Sistem Informasi Manajemen Bimbel REC (Rina English Course)**

- **Nama database:** `bimbel_rec`
- **DBMS:** MariaDB 10.11 / MySQL 8 (XAMPP)
- **Engine / Charset:** InnoDB, `utf8mb4` / `utf8mb4_unicode_ci`
- **Zona waktu aplikasi:** `Asia/Jakarta`
- **Berkas skema:** `sql/database_bimbel_rec.sql`
- **Data contoh:** `sql/seed_demo.sql`

Database terdiri atas **13 tabel**, **3 view laporan**, dan data awal (pengaturan, tarif, program, pengajar, periode). Akun admin tidak disertakan dalam skrip SQL; admin pertama dibuat melalui `setup.php` agar password tersimpan sebagai hash. Revisi pilihan paket pendaftaran menambahkan kolom nullable `id_program`, `jenis_kelas`, `paket`, dan `tarif` pada tabel `pendaftaran` (program pertama, tetap kompatibel dengan data lama) serta tabel `pendaftaran_program` untuk menyimpan seluruh program belajar yang dipilih (bisa lebih dari satu). Database lama dapat dimigrasikan dengan `sql/migrasi_pendaftaran_program.sql`.

---

## 1. Ringkasan Tabel

| No | Tabel | Fungsi |
|---|---|---|
| 1 | `admin` | Akun pengguna yang dapat login (hanya admin) |
| 2 | `periode` | Tahun ajaran + semester; hanya satu periode aktif |
| 3 | `siswa` | Data induk siswa (dibuat saat pendaftaran terverifikasi / ditambah admin) |
| 4 | `pengajar` | Data pengajar (tidak punya akun) |
| 5 | `program` | Jenis program belajar |
| 6 | `tarif` | Harga per kombinasi jenis kelas dan paket |
| 7 | `kelas` | Kelas yang dibuka pada suatu periode (memuat hari & jam) |
| 8 | `pendaftaran` | Pendaftaran siswa baru/lama jalur online maupun langsung |
| 9 | `pendaftaran_program` | Pilihan program belajar (satu atau lebih) pada sebuah pendaftaran |
| 10 | `riwayat_program` | Program yang diambil siswa pada suatu periode |
| 11 | `pembayaran` | Pembayaran biaya pendaftaran dan biaya program |
| 12 | `pengaturan` | Pengaturan aplikasi (biaya, bank, QR, kontak, alamat) |
| 13 | `log_aktivitas` | Jejak tindakan penting admin dan percobaan pendaftaran publik |

### View laporan

| No | View | Fungsi |
|---|---|---|
| 1 | `v_laporan_pendaftaran` | Daftar pendaftaran beserta tahun ajaran, semester, dan kode siswa |
| 2 | `v_laporan_pembayaran` | Daftar pembayaran beserta nama siswa, tahun ajaran, dan semester |
| 3 | `v_laporan_riwayat_program` | Program siswa beserta tarif dan total pembayaran terverifikasi |

---

## 2. Relasi Antar Tabel

```
periode (1) ──< (N) kelas >── (1) program
   │                  └── (1) pengajar (opsional)
   │
   ├──< (N) pendaftaran >── (1) siswa (opsional, terisi saat verifikasi / siswa lama)
   │            ├──< (N) pembayaran [jenis = pendaftaran]
   │            ├── (1) program (opsional, program pertama pilihan paket)
   │            └──< (N) pendaftaran_program >── (1) program (semua program pilihan)
   │
   └──< (N) riwayat_program >── (1) siswa
                │            ├── (1) program
                │            ├── (1) kelas (opsional)
                │            └── (1) admin
                └──< (N) pembayaran [jenis = program]

admin (1) ──< (N) pendaftaran (id_admin_verifikasi)
admin (1) ──< (N) riwayat_program (id_admin)
admin (1) ──< (N) pembayaran (id_admin)
admin (1) ──< (N) log_aktivitas (id_admin, opsional)
```

Aturan integritas utama:

- `pembayaran` memiliki `CHECK` constraint `ck_bayar_jenis`:
  - `jenis = 'pendaftaran'` → `id_pendaftaran` wajib terisi dan `id_riwayat` harus `NULL`.
  - `jenis = 'program'` → `id_riwayat` wajib terisi dan `id_pendaftaran` harus `NULL`.
- Semua foreign key menggunakan perilaku default `RESTRICT`: data master yang sudah dipakai tidak dapat dihapus (aplikasi menyarankan menonaktifkan).
- `siswa` tidak pernah dihapus; hanya status `aktif` / `nonaktif`.

---

## 3. Kamus Tabel

Keterangan kolom **Kunci**: `PK` = primary key, `FK` = foreign key, `UQ` = unique key.

### 3.1 `admin`

Akun pengguna yang dapat login ke panel admin. Hanya admin yang memiliki akun; pengajar dan siswa tidak.

| Kolom | Tipe | Null | Default | Kunci | Keterangan |
|---|---|---|---|---|---|
| `id_admin` | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | Identitas admin |
| `nama` | VARCHAR(100) | Tidak | - | | Nama lengkap admin |
| `username` | VARCHAR(50) | Tidak | - | UQ | Username login (unik) |
| `password_hash` | VARCHAR(255) | Tidak | - | | Hash password admin berupa bcrypt dari `password_hash(..., PASSWORD_BCRYPT)` (60 karakter, awalan `$2y$`); hash MD5 lama tetap dikenali & di-upgrade ke bcrypt saat login berhasil |
| `aktif` | TINYINT(1) | Tidak | 1 | | 1 = aktif, 0 = nonaktif (tidak bisa login) |
| `last_login` | DATETIME | Ya | NULL | | Waktu login terakhir yang berhasil |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | | Waktu akun dibuat |

### 3.2 `periode`

Periode pembelajaran berdasarkan tahun ajaran dan semester. Hanya satu periode yang boleh aktif; aplikasi menonaktifkan periode lain secara otomatis saat admin mengaktifkan periode baru.

| Kolom | Tipe | Null | Default | Kunci | Keterangan |
|---|---|---|---|---|---|
| `id_periode` | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | Identitas periode |
| `tahun_ajaran` | VARCHAR(9) | Tidak | - | UQ* | Format `2026/2027` |
| `semester` | ENUM('Ganjil','Genap') | Tidak | - | UQ* | Semester |
| `tanggal_mulai` | DATE | Ya | NULL | | Tanggal mulai periode |
| `tanggal_selesai` | DATE | Ya | NULL | | Tanggal selesai periode |
| `aktif` | TINYINT(1) | Tidak | 0 | | 1 = periode aktif (hanya satu) |

\* `uq_periode (tahun_ajaran, semester)`.

### 3.3 `siswa`

Data induk siswa. Dibuat otomatis saat verifikasi pendaftaran siswa baru / input langsung, atau dapat ditambah manual oleh admin. Tidak dihapus, hanya dinonaktifkan.

| Kolom | Tipe | Null | Default | Kunci | Keterangan |
|---|---|---|---|---|---|
| `id_siswa` | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | Identitas siswa |
| `kode_siswa` | VARCHAR(20) | Tidak | - | UQ | Kode unik; otomatis `REC` + tahun + 4 digit (contoh `REC20260009`) |
| `nama_lengkap` | VARCHAR(100) | Tidak | - | | Nama lengkap siswa |
| `jenis_kelamin` | ENUM('L','P') | Tidak | - | | L = laki-laki, P = perempuan |
| `tempat_lahir` | VARCHAR(60) | Ya | NULL | | Tempat lahir |
| `tanggal_lahir` | DATE | Ya | NULL | | Tanggal lahir |
| `alamat` | VARCHAR(255) | Ya | NULL | | Alamat tempat tinggal |
| `jenjang` | ENUM('TK','SD','SMP/MTs','SMA/MA','Umum') | Tidak | - | | Jenjang pendidikan |
| `asal_sekolah` | VARCHAR(100) | Ya | NULL | | Asal sekolah |
| `nama_wali` | VARCHAR(100) | Ya | NULL | | Nama orang tua/wali |
| `no_hp_wali` | VARCHAR(20) | Ya | NULL | | Nomor HP wali |
| `status` | ENUM('aktif','nonaktif') | Tidak | 'aktif' | | Status siswa |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | | Waktu data dibuat |

Indeks: `idx_siswa_nama (nama_lengkap)`.

### 3.4 `pengajar`

Data pengajar yang dikelola admin. Pengajar tidak memiliki akun login.

| Kolom | Tipe | Null | Default | Kunci | Keterangan |
|---|---|---|---|---|---|
| `id_pengajar` | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | Identitas pengajar |
| `nama_pengajar` | VARCHAR(100) | Tidak | - | | Nama lengkap pengajar |
| `bidang` | ENUM('Bahasa Inggris','Umum') | Tidak | - | | Bidang ajar |
| `pendidikan_terakhir` | VARCHAR(100) | Ya | NULL | | Pendidikan terakhir / institusi |
| `no_hp` | VARCHAR(20) | Ya | NULL | | Nomor HP |
| `aktif` | TINYINT(1) | Tidak | 1 | | 1 = aktif, 0 = nonaktif |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | | Waktu data dibuat |

### 3.5 `program`

Jenis program belajar yang ditawarkan.

| Kolom | Tipe | Null | Default | Kunci | Keterangan |
|---|---|---|---|---|---|
| `id_program` | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | Identitas program |
| `nama_program` | VARCHAR(100) | Tidak | - | UQ | Nama program (unik) |
| `deskripsi` | VARCHAR(255) | Ya | NULL | | Deskripsi singkat |
| `aktif` | TINYINT(1) | Tidak | 1 | | 1 = aktif, 0 = nonaktif |

Data awal: Bahasa Inggris, Speaking Class, Matematika, Calistung, Semua Mata Pelajaran SD, TKA Bahasa Inggris, TKA Matematika.

### 3.6 `tarif`

Harga layanan per kombinasi jenis kelas dan paket.

| Kolom | Tipe | Null | Default | Kunci | Keterangan |
|---|---|---|---|---|---|
| `id_tarif` | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | Identitas tarif |
| `jenis_kelas` | ENUM('reguler','privat') | Tidak | - | UQ* | Jenis kelas |
| `paket` | ENUM('semester','harian') | Tidak | - | UQ* | Paket pembayaran |
| `harga` | DECIMAL(12,2) | Tidak | - | | Harga dalam Rupiah |
| `keterangan` | VARCHAR(100) | Ya | NULL | | Keterangan tarif |

\* `uq_tarif (jenis_kelas, paket)`.

Data awal:

| Jenis Kelas | Paket | Harga |
|---|---|---|
| reguler | semester | Rp 500.000 |
| privat | semester | Rp 1.000.000 |
| reguler | harian | Rp 25.000 |
| privat | harian | Rp 45.000 |

### 3.7 `kelas`

Kelas yang dibuka pada suatu periode. Memuat program, pengajar, jenjang, jenis kelas, jadwal hari/jam, dan kapasitas.

| Kolom | Tipe | Null | Default | Kunci | Keterangan |
|---|---|---|---|---|---|
| `id_kelas` | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | Identitas kelas |
| `id_periode` | INT UNSIGNED | Tidak | - | FK | → `periode.id_periode` |
| `id_program` | INT UNSIGNED | Tidak | - | FK | → `program.id_program` |
| `id_pengajar` | INT UNSIGNED | Ya | NULL | FK | → `pengajar.id_pengajar` |
| `nama_kelas` | VARCHAR(100) | Tidak | - | | Nama kelas |
| `jenjang` | ENUM('TK','SD','SMP/MTs','SMA/MA','Umum') | Tidak | - | | Jenjang sasaran |
| `jenis_kelas` | ENUM('reguler','privat') | Tidak | - | | Jenis kelas |
| `hari` | VARCHAR(30) | Ya | NULL | | Hari pelaksanaan (contoh `Senin & Rabu`) |
| `jam_mulai` | TIME | Ya | NULL | | Jam mulai |
| `jam_selesai` | TIME | Ya | NULL | | Jam selesai (harus > `jam_mulai`) |
| `kapasitas` | SMALLINT UNSIGNED | Ya | NULL | | Kapasitas siswa (1–9999) |
| `aktif` | TINYINT(1) | Tidak | 1 | | 1 = aktif, 0 = nonaktif |

Indeks: `idx_kelas_periode (id_periode)`. Foreign key: `fk_kelas_periode`, `fk_kelas_program`, `fk_kelas_pengajar`.

### 3.8 `pendaftaran`

Mencatat pendaftaran siswa baru maupun siswa lama, baik jalur `online` (dari halaman publik) maupun `langsung` (diinput admin).

| Kolom | Tipe | Null | Default | Kunci | Keterangan |
|---|---|---|---|---|---|
| `id_pendaftaran` | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | Identitas pendaftaran |
| `no_pendaftaran` | VARCHAR(25) | Tidak | - | UQ | Nomor otomatis `REC-YYYYMM-0001` |
| `id_periode` | INT UNSIGNED | Tidak | - | FK | → `periode.id_periode` |
| `jalur` | ENUM('online','langsung') | Tidak | - | | Jalur pendaftaran |
| `kategori` | ENUM('baru','lama') | Tidak | - | | Siswa baru / daftar ulang siswa lama |
| `id_siswa` | INT UNSIGNED | Ya | NULL | FK | → `siswa.id_siswa`; terisi saat verifikasi (baru) atau langsung saat siswa lama valid |
| `kode_siswa_input` | VARCHAR(20) | Ya | NULL | | Kode siswa yang diinput untuk kategori lama |
| `id_program` | INT UNSIGNED | Ya | NULL | FK | → `program.id_program`; program belajar pertama yang dipilih (kompatibilitas; daftar lengkap di `pendaftaran_program`) |
| `jenis_kelas` | ENUM('reguler','privat') | Ya | NULL | | Jenis kelas pilihan paket (berlaku untuk semua program terpilih) |
| `paket` | ENUM('semester','harian') | Ya | NULL | | Paket belajar pilihan (berlaku untuk semua program terpilih) |
| `tarif` | DECIMAL(12,2) | Ya | NULL | | Salinan harga paket per program dari `tarif` saat mendaftar |
| `nama_calon` | VARCHAR(100) | Tidak | - | | Nama calon siswa / siswa |
| `jenis_kelamin` | ENUM('L','P') | Tidak | - | | Jenis kelamin |
| `tempat_lahir` | VARCHAR(60) | Ya | NULL | | Tempat lahir |
| `tanggal_lahir` | DATE | Ya | NULL | | Tanggal lahir |
| `alamat` | VARCHAR(255) | Ya | NULL | | Alamat |
| `jenjang` | ENUM('TK','SD','SMP/MTs','SMA/MA','Umum') | Tidak | - | | Jenjang |
| `asal_sekolah` | VARCHAR(100) | Ya | NULL | | Asal sekolah |
| `nama_wali` | VARCHAR(100) | Ya | NULL | | Nama wali |
| `no_hp_wali` | VARCHAR(20) | Tidak | - | | Nomor HP wali |
| `biaya` | DECIMAL(12,2) | Tidak | - | | Biaya pendaftaran (dari `pengaturan` saat mendaftar) |
| `status` | ENUM('menunggu_pembayaran','terverifikasi','dibatalkan') | Tidak | 'menunggu_pembayaran' | | Status pendaftaran |
| `tanggal_daftar` | DATETIME | Tidak | CURRENT_TIMESTAMP | | Waktu pendaftaran |
| `id_admin_verifikasi` | INT UNSIGNED | Ya | NULL | FK | → `admin.id_admin`; admin yang memverifikasi |
| `tanggal_verifikasi` | DATETIME | Ya | NULL | | Waktu verifikasi |
| `catatan` | VARCHAR(255) | Ya | NULL | | Catatan admin / alasan pembatalan |

Indeks: `idx_pendaftaran_status (status)`, `idx_pendaftaran_periode (id_periode)`, `idx_pendaftaran_program (id_program)`. Foreign key: `fk_pendaftaran_periode`, `fk_pendaftaran_siswa`, `fk_pendaftaran_admin`, `fk_pendaftaran_program`.

Aturan paket pada pendaftaran (siswa baru maupun siswa lama):

- `biaya` tetap menyimpan biaya pendaftaran saja; `tarif` menyimpan harga paket per program saat mendaftar.
- Pilihan program (satu atau lebih), jenis kelas, paket, dan tarif per program dicatat di `pendaftaran_program`; kolom `pendaftaran.id_program/jenis_kelas/paket/tarif` diisi program pertama untuk kompatibilitas. Data lama yang hanya memiliki kolom tersebut otomatis dibaca sebagai satu program (backfill saat migrasi).
- Memilih lebih dari satu program **tidak menambah biaya paket**: satu kombinasi jenis kelas + paket berlaku untuk semua program terpilih.
- Paket `semester`: total dibayar saat pendaftaran = `biaya + tarif` (sekali, bukan dikali jumlah program). Saat verifikasi/pendaftaran langsung, `riwayat_program` dibuat otomatis untuk setiap program; pembayaran program sebesar tarif dicatat satu kali pada program utama (`jenis = 'program'`), sedangkan program tambahan yang baru dibuat dicatat dengan `tarif = 0` (termasuk paket, tanpa biaya tambahan) dan tanpa pembayaran.
- Paket `harian`: total dibayar saat pendaftaran = `biaya` saja. `riwayat_program` tetap dibuat untuk setiap program dengan tarif per pertemuan, tetapi pembayaran program tidak dicatat saat pendaftaran; pembayaran dilakukan per pertemuan saat siswa datang.

Alur status:

```
online   → menunggu_pembayaran → terverifikasi (via verifikasi)
                               → dibatalkan     (via pembatalan)
langsung → langsung terverifikasi (dalam satu transaksi dengan pembayaran)
```

### 3.9 `pendaftaran_program`

Pilihan program belajar pada sebuah pendaftaran (bisa lebih dari satu program, untuk siswa baru maupun siswa lama). Satu kombinasi jenis kelas + paket berlaku untuk semua program terpilih tanpa biaya tambahan.

| Kolom | Tipe | Null | Default | Kunci | Keterangan |
|---|---|---|---|---|---|
| `id_pendaftaran_program` | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | Identitas pilihan program |
| `id_pendaftaran` | INT UNSIGNED | Tidak | - | FK, UQ* | → `pendaftaran.id_pendaftaran` (`ON DELETE CASCADE`) |
| `id_program` | INT UNSIGNED | Tidak | - | FK, UQ* | → `program.id_program` |
| `jenis_kelas` | ENUM('reguler','privat') | Tidak | - | | Jenis kelas pilihan paket |
| `paket` | ENUM('semester','harian') | Tidak | - | | Paket belajar pilihan |
| `tarif` | DECIMAL(12,2) | Tidak | - | | Salinan harga paket per program dari `tarif` saat mendaftar |

\* `uq_pendaftaran_program (id_pendaftaran, id_program)`: satu pendaftaran hanya sekali memuat program yang sama.

Indeks: `idx_pp_program (id_program)`. Foreign key: `fk_pp_pendaftaran`, `fk_pp_program`.

### 3.10 `riwayat_program`

Program yang diambil siswa pada suatu periode. Harga disalin dari `tarif` saat program dipilih sehingga tidak berubah bila tarif diubah kemudian.

| Kolom | Tipe | Null | Default | Kunci | Keterangan |
|---|---|---|---|---|---|
| `id_riwayat` | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | Identitas riwayat program |
| `id_siswa` | INT UNSIGNED | Tidak | - | FK, UQ* | → `siswa.id_siswa` |
| `id_periode` | INT UNSIGNED | Tidak | - | FK, UQ* | → `periode.id_periode` |
| `id_program` | INT UNSIGNED | Tidak | - | FK, UQ* | → `program.id_program` |
| `id_kelas` | INT UNSIGNED | Ya | NULL | FK | → `kelas.id_kelas` (opsional) |
| `jenis_kelas` | ENUM('reguler','privat') | Tidak | - | | Jenis kelas |
| `paket` | ENUM('semester','harian') | Tidak | - | | Paket pembayaran |
| `tarif` | DECIMAL(12,2) | Tidak | - | | Salinan harga dari `tarif` saat program dipilih |
| `tanggal_mulai` | DATE | Ya | NULL | | Tanggal mulai mengikuti program |
| `status` | ENUM('aktif','selesai','pindah','berhenti') | Tidak | 'aktif' | | Status program siswa |
| `catatan` | VARCHAR(255) | Ya | NULL | | Catatan |
| `id_admin` | INT UNSIGNED | Tidak | - | FK | → `admin.id_admin` |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | | Waktu data dibuat |

\* `uq_riwayat (id_siswa, id_periode, id_program)`: satu siswa hanya boleh satu kali mengambil program yang sama pada periode yang sama.

Indeks: `idx_riwayat_periode (id_periode)`. Foreign key: `fk_riwayat_siswa`, `fk_riwayat_periode`, `fk_riwayat_program`, `fk_riwayat_kelas`, `fk_riwayat_admin`.

### 3.11 `pembayaran`

Mencatat pembayaran biaya pendaftaran (`jenis = 'pendaftaran'`) dan biaya program (`jenis = 'program'`).

| Kolom | Tipe | Null | Default | Kunci | Keterangan |
|---|---|---|---|---|---|
| `id_pembayaran` | INT UNSIGNED | Tidak | AUTO_INCREMENT | PK | Identitas pembayaran |
| `no_kuitansi` | VARCHAR(25) | Tidak | - | UQ | Nomor otomatis `KW-YYYYMM-0001` (bulan dari `tanggal_bayar`) |
| `jenis` | ENUM('pendaftaran','program') | Tidak | - | | Jenis pembayaran |
| `id_pendaftaran` | INT UNSIGNED | Ya | NULL | FK | → `pendaftaran.id_pendaftaran` (wajib untuk jenis pendaftaran) |
| `id_riwayat` | INT UNSIGNED | Ya | NULL | FK | → `riwayat_program.id_riwayat` (wajib untuk jenis program) |
| `tanggal_bayar` | DATE | Tidak | - | | Tanggal pembayaran (tidak boleh melebihi hari ini) |
| `tanggal_pertemuan` | DATE | Ya | NULL | | Khusus paket harian: tanggal pertemuan yang dibayar |
| `jumlah` | DECIMAL(12,2) | Tidak | - | | Nominal pembayaran |
| `metode` | ENUM('tunai','transfer','qris') | Tidak | - | | Metode pembayaran |
| `status` | ENUM('menunggu_verifikasi','terverifikasi') | Tidak | 'terverifikasi' | | Status pembayaran (laporan hanya menghitung `terverifikasi`) |
| `keterangan` | VARCHAR(255) | Ya | NULL | | Keterangan tambahan |
| `id_admin` | INT UNSIGNED | Tidak | - | FK | → `admin.id_admin` |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | | Waktu data dibuat |

Indeks: `idx_pembayaran_tanggal (tanggal_bayar)`. Foreign key: `fk_bayar_pendaftaran`, `fk_bayar_riwayat`, `fk_bayar_admin`. Check: `ck_bayar_jenis`.

Aturan pembayaran program:

- Paket `semester`: boleh beberapa pembayaran (cicilan) sampai total terverifikasi mencapai `riwayat_program.tarif`; pembayaran ditolak bila melebihi sisa tagihan atau sudah lunas.
- Paket `harian`: satu baris pembayaran per pertemuan (`tanggal_pertemuan` wajib, unik per `id_riwayat`), dan `jumlah` harus sama dengan tarif per pertemuan.
- Program siswa berstatus `berhenti` / `pindah` tidak dapat menerima pembayaran baru.

### 3.12 `pengaturan`

Penyimpanan konfigurasi aplikasi berbentuk key-value.

| Kolom | Tipe | Null | Default | Kunci | Keterangan |
|---|---|---|---|---|---|
| `kunci` | VARCHAR(50) | Tidak | - | PK | Nama pengaturan |
| `nilai` | TEXT | Ya | NULL | | Nilai pengaturan |
| `keterangan` | VARCHAR(150) | Ya | NULL | | Keterangan isi pengaturan |

Daftar kunci yang dikenal aplikasi:

| Kunci | Nilai awal | Keterangan |
|---|---|---|
| `nama_bimbel` | `Bimbel REC (Rina English Course)` | Nama lembaga |
| `alamat` | Jl. Khatib Sulaiman, Talawi Hilir, Kec. Talawi, Kota Sawahlunto, Sumatera Barat 27443 | Alamat |
| `kontak_wa_1` | `0823-8574-3757` | Kontak Miss Ana |
| `kontak_wa_2` | `0812-6850-4388` | Kontak Miss Rina |
| `biaya_pendaftaran_baru` | `50000` | Biaya pendaftaran siswa baru (Rp) |
| `biaya_pendaftaran_lama` | `25000` | Biaya daftar ulang siswa lama (Rp) |
| `bank_nama` | `SeaBank` | Nama bank |
| `bank_norek` | `723791723` | Nomor rekening |
| `bank_atas_nama` | `Rinawaty` | Nama pemilik rekening |
| `qr_pembayaran` | kosong (fallback ke folder `QR/`) | Nama berkas gambar QR di folder `uploads/` (nama acak) |
| `qr_folder_fallback` | tidak ada (dianggap `1`) | `0` = sembunyikan QR fallback folder `QR/` setelah Admin menghapus QR |
| `tahun_awal_kode_siswa` | kosong | Opsional; tidak dipakai untuk pembentukan kode siswa (kode memakai tahun berjalan) |
| `telegram_notif_aktif` | `1` | Sakelar notifikasi Telegram pendaftaran online baru (`1` aktif / `0` nonaktif) |
| `telegram_chat_ids` | kosong | Daftar chat ID / `@username` kanal tujuan notifikasi Telegram, dipisahkan koma; diisi dari menu **Notifikasi Telegram** |

> Token bot Telegram (`TELEGRAM_BOT_TOKEN`) disimpan di `app/config.php` (atau environment variable), bukan di tabel `pengaturan`.

### 3.13 `log_aktivitas`

Mencatat tindakan penting admin, aktivitas publik (pendaftaran online, cek kode), dan dipakai untuk pembatasan percobaan per IP.

| Kolom | Tipe | Null | Default | Kunci | Keterangan |
|---|---|---|---|---|---|
| `id_log` | BIGINT UNSIGNED | Tidak | AUTO_INCREMENT | PK | Identitas log |
| `id_admin` | INT UNSIGNED | Ya | NULL | FK | → `admin.id_admin`; `NULL` untuk aktivitas publik/sistem |
| `aksi` | VARCHAR(50) | Tidak | - | | Kode aksi (contoh `login`, `verifikasi_pendaftaran`, `ubah_tarif`) |
| `tabel` | VARCHAR(50) | Ya | NULL | | Nama tabel terkait |
| `id_data` | INT UNSIGNED | Ya | NULL | | ID baris terkait |
| `keterangan` | VARCHAR(255) | Ya | NULL | | Keterangan tindakan |
| `ip_address` | VARCHAR(45) | Ya | NULL | | Alamat IP pelaku |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | | Waktu kejadian |

Indeks: `idx_log_waktu (created_at)`. Foreign key: `fk_log_admin`.

Kode aksi yang dikenal (label ditampilkan di halaman **Log Aktivitas**):

| Kode aksi | Label | Kode aksi | Label |
|---|---|---|---|
| `login` | Login | `tambah_kelas` | Tambah kelas |
| `login_gagal` | Login gagal | `ubah_kelas` | Ubah kelas |
| `logout` | Logout | `ubah_status_kelas` | Ubah status kelas |
| `verifikasi_pendaftaran` | Verifikasi pendaftaran | `hapus_kelas` | Hapus kelas |
| `batalkan_pendaftaran` | Batalkan pendaftaran | `tambah_periode` | Tambah periode |
| `pendaftaran_langsung` | Pendaftaran langsung | `ubah_periode` | Ubah periode |
| `tambah_siswa` | Tambah siswa | `aktifkan_periode` | Aktifkan periode |
| `ubah_siswa` | Ubah siswa | `hapus_periode` | Hapus periode |
| `nonaktifkan_siswa` | Nonaktifkan siswa | `setup_admin` | Setup admin pertama |
| `aktifkan_siswa` | Aktifkan siswa | `daftar_online` | Pendaftaran online |
| `tambah_pengajar` | Tambah pengajar | `daftar_online_coba` | Percobaan pendaftaran online |
| `ubah_pengajar` | Ubah pengajar | `daftar_online_spam` | Honeypot terisi |
| `ubah_status_pengajar` | Ubah status pengajar | `cek_kode` | Cek kode siswa |
| `hapus_pengajar` | Hapus pengajar | `pilih_program` | Pilih program siswa |
| `tambah_program` | Tambah program | `ubah_program_siswa` | Ubah program siswa |
| `ubah_program` | Ubah program | `hapus_program_siswa` | Hapus program siswa |
| `ubah_status_program` | Ubah status program | `pembayaran_program` | Pembayaran program |
| `hapus_program` | Hapus program | `ubah_pengaturan` | Ubah pengaturan |
| `ubah_tarif` | Ubah tarif | `unggah_qr` | Unggah QR pembayaran |
| | | `hapus_qr` | Hapus QR pembayaran |
| | | `export_laporan` | Export laporan |
| | | `uji_telegram` | Kirim pesan uji Telegram berhasil |

---

## 4. View Laporan

### 4.1 `v_laporan_pendaftaran`

| Kolom | Sumber | Keterangan |
|---|---|---|
| `id_pendaftaran` | `pendaftaran.id_pendaftaran` | ID pendaftaran |
| `no_pendaftaran` | `pendaftaran.no_pendaftaran` | Nomor pendaftaran |
| `tanggal_daftar` | `pendaftaran.tanggal_daftar` | Tanggal & jam daftar |
| `tahun_ajaran` | `periode.tahun_ajaran` | Tahun ajaran |
| `semester` | `periode.semester` | Semester |
| `jalur` | `pendaftaran.jalur` | `online` / `langsung` |
| `kategori` | `pendaftaran.kategori` | `baru` / `lama` |
| `nama_calon` | `pendaftaran.nama_calon` | Nama calon siswa |
| `jenjang` | `pendaftaran.jenjang` | Jenjang |
| `biaya` | `pendaftaran.biaya` | Biaya pendaftaran |
| `status` | `pendaftaran.status` | Status pendaftaran |
| `kode_siswa` | `siswa.kode_siswa` | Kode siswa (bila `id_siswa` sudah terisi) |

Digunakan oleh **Laporan Pendaftaran** (`admin/laporan/pendaftaran.php`). Filter aplikasi: periode (diterjemahkan ke `tahun_ajaran` + `semester`) dan rentang `tanggal_daftar`.

### 4.2 `v_laporan_pembayaran`

| Kolom | Sumber | Keterangan |
|---|---|---|
| `id_pembayaran` | `pembayaran.id_pembayaran` | ID pembayaran |
| `no_kuitansi` | `pembayaran.no_kuitansi` | Nomor kuitansi |
| `tanggal_bayar` | `pembayaran.tanggal_bayar` | Tanggal bayar |
| `tanggal_pertemuan` | `pembayaran.tanggal_pertemuan` | Tanggal pertemuan (paket harian) |
| `jenis` | `pembayaran.jenis` | `pendaftaran` / `program` |
| `jumlah` | `pembayaran.jumlah` | Nominal |
| `metode` | `pembayaran.metode` | `tunai` / `transfer` / `qris` |
| `status` | `pembayaran.status` | Status pembayaran |
| `nama_siswa` | `siswa.nama_lengkap` atau `pendaftaran.nama_calon` | Nama siswa/calon |
| `tahun_ajaran` | `periode.tahun_ajaran` (via pendaftaran atau riwayat) | Tahun ajaran |
| `semester` | `periode.semester` (via pendaftaran atau riwayat) | Semester |

Digunakan oleh **Laporan Pembayaran** (`admin/laporan/pembayaran.php`). Aplikasi hanya menampilkan baris berstatus `terverifikasi`, dengan filter periode dan rentang `tanggal_bayar`.

### 4.3 `v_laporan_riwayat_program`

| Kolom | Sumber | Keterangan |
|---|---|---|
| `id_riwayat` | `riwayat_program.id_riwayat` | ID riwayat program |
| `kode_siswa` | `siswa.kode_siswa` | Kode siswa |
| `nama_lengkap` | `siswa.nama_lengkap` | Nama siswa |
| `tahun_ajaran` | `periode.tahun_ajaran` | Tahun ajaran |
| `semester` | `periode.semester` | Semester |
| `nama_program` | `program.nama_program` | Nama program |
| `jenis_kelas` | `riwayat_program.jenis_kelas` | `reguler` / `privat` |
| `paket` | `riwayat_program.paket` | `semester` / `harian` |
| `tarif` | `riwayat_program.tarif` | Tarif salinan saat program dipilih |
| `status` | `riwayat_program.status` | `aktif` / `selesai` / `pindah` / `berhenti` |
| `total_dibayar` | `SUM(pembayaran.jumlah)` berstatus `terverifikasi` | Total dibayar untuk riwayat tersebut |

Digunakan oleh **Laporan Program Siswa** (`admin/laporan/riwayat.php`). Aplikasi menambahkan perhitungan sisa tagihan untuk paket `semester` (`tarif − total_dibayar`, minimal 0). Filter: periode, program (`nama_program`), dan status. View ini tidak memiliki kolom tanggal sehingga tidak difilter rentang tanggal.

---

## 5. Data Awal (Skema)

| Tabel | Jumlah | Isi |
|---|---|---|
| `pengaturan` | 13 | Nama bimbel, alamat, 2 kontak WA, biaya pendaftaran baru/lama, bank SeaBank `723791723` a.n. Rinawaty, QR (kosong; fallback folder `QR/`), `tahun_awal_kode_siswa` (kosong), `telegram_notif_aktif` (`1`), `telegram_chat_ids` (kosong) |
| `tarif` | 4 | reguler/semester 500.000; privat/semester 1.000.000; reguler/harian 25.000; privat/harian 45.000 |
| `program` | 7 | Bahasa Inggris, Speaking Class, Matematika, Calistung, Semua Mata Pelajaran SD, TKA Bahasa Inggris, TKA Matematika |
| `pengajar` | 4 | Rinawaty, M.Pd (Bahasa Inggris); Marsanda Putri, S.Pd (Bahasa Inggris); Fajriati, S.Pd (Umum); Ana Daturahmi, S.E. (Umum) |
| `periode` | 2 | 2026/2027 Ganjil (aktif), 2026/2027 Genap (nonaktif) |
| `admin` | 0 | Dibuat melalui `setup.php` (password tersimpan sebagai hash bcrypt) |

### Data demo (`sql/seed_demo.sql`)

Dijalankan setelah admin pertama dibuat (memakai `id_admin = 1`). Tanggal data mengikuti tanggal saat seed dijalankan (`CURDATE()`).

| Tabel | Jumlah | Keterangan |
|---|---|---|
| `kelas` | 7 | 6 kelas periode 1 + 1 kelas periode 2 |
| `siswa` | 8 | `REC20260001` – `REC20260008` |
| `pendaftaran` | 9 | 7 terverifikasi (4 online, 3 langsung; 5 baru, 2 lama), 1 menunggu pembayaran, 1 dibatalkan |
| `riwayat_program` | 9 | 7 semester (3 lunas, 3 cicilan, 1 belum bayar) + 2 harian |
| `pembayaran` | 17 | 7 pendaftaran (Rp 300.000) + 10 program (Rp 2.565.000); total terverifikasi Rp 2.865.000 |

---

## 6. Aturan Penomoran Otomatis

Nomor dibuat di dalam transaksi dengan `GET_LOCK` MySQL agar tidak bentrok saat ada permintaan bersamaan.

| Data | Pola | Contoh | Dasar bulan/tahun |
|---|---|---|---|
| Nomor pendaftaran | `REC-YYYYMM-0001` | `REC-202612-0001` | Bulan saat pendaftaran dibuat (`tanggal_daftar`) |
| Nomor kuitansi | `KW-YYYYMM-0001` | `KW-202612-0001` | Bulan dari `tanggal_bayar` |
| Kode siswa | `REC` + YYYY + 4 digit | `REC20260009` | Tahun berjalan saat siswa dibuat |
