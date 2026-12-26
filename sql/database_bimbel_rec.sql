-- =====================================================================
-- Database: Sistem Informasi Manajemen Bimbel REC (Rina English Course)
-- Target  : MariaDB 10.11 / MySQL 8 (XAMPP), utf8mb4, InnoDB
-- Catatan : Hanya Admin yang punya akun. Calon siswa mengisi formulir
--           online tanpa login. Tidak ada modul absensi.
-- =====================================================================
CREATE DATABASE IF NOT EXISTS bimbel_rec
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bimbel_rec;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP VIEW  IF EXISTS v_laporan_pendaftaran;
DROP VIEW  IF EXISTS v_laporan_pembayaran;
DROP VIEW  IF EXISTS v_laporan_riwayat_program;
DROP TABLE IF EXISTS log_aktivitas;
DROP TABLE IF EXISTS pembayaran;
DROP TABLE IF EXISTS riwayat_program;
DROP TABLE IF EXISTS pendaftaran_program;
DROP TABLE IF EXISTS pendaftaran;
DROP TABLE IF EXISTS kelas;
DROP TABLE IF EXISTS tarif;
DROP TABLE IF EXISTS program;
DROP TABLE IF EXISTS pengajar;
DROP TABLE IF EXISTS siswa;
DROP TABLE IF EXISTS periode;
DROP TABLE IF EXISTS pengaturan;
DROP TABLE IF EXISTS admin;

-- ---------------------------------------------------------------------
-- 1. admin : satu-satunya pengguna yang login
-- ---------------------------------------------------------------------
CREATE TABLE admin (
  id_admin       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama           VARCHAR(100) NOT NULL,
  username       VARCHAR(50)  NOT NULL,
  password_hash  VARCHAR(255) NOT NULL COMMENT 'Hash password admin: bcrypt dari password_hash(); hash MD5 lama dikenali & di-upgrade otomatis saat login',
  aktif          TINYINT(1)   NOT NULL DEFAULT 1,
  last_login     DATETIME     NULL,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_admin),
  UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. periode : tahun ajaran + semester (Ganjil / Genap)
-- ---------------------------------------------------------------------
CREATE TABLE periode (
  id_periode      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tahun_ajaran    VARCHAR(9)   NOT NULL COMMENT 'contoh: 2026/2027',
  semester        ENUM('Ganjil','Genap') NOT NULL,
  tanggal_mulai   DATE NULL,
  tanggal_selesai DATE NULL,
  aktif           TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'hanya satu periode aktif',
  PRIMARY KEY (id_periode),
  UNIQUE KEY uq_periode (tahun_ajaran, semester)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. siswa : data induk siswa (dibuat saat pendaftaran terverifikasi)
-- ---------------------------------------------------------------------
CREATE TABLE siswa (
  id_siswa       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode_siswa     VARCHAR(20)  NOT NULL COMMENT 'dipakai siswa lama saat daftar ulang',
  nama_lengkap   VARCHAR(100) NOT NULL,
  jenis_kelamin  ENUM('L','P') NOT NULL,
  tempat_lahir   VARCHAR(60)  NULL,
  tanggal_lahir  DATE         NULL,
  alamat         VARCHAR(255) NULL,
  jenjang        ENUM('TK','SD','SMP/MTs','SMA/MA','Umum') NOT NULL,
  asal_sekolah   VARCHAR(100) NULL,
  nama_wali      VARCHAR(100) NULL,
  no_hp_wali     VARCHAR(20)  NULL,
  status         ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_siswa),
  UNIQUE KEY uq_siswa_kode (kode_siswa),
  KEY idx_siswa_nama (nama_lengkap)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. pengajar : dikelola Admin, tidak punya akun
-- ---------------------------------------------------------------------
CREATE TABLE pengajar (
  id_pengajar          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_pengajar        VARCHAR(100) NOT NULL,
  bidang               ENUM('Bahasa Inggris','Umum') NOT NULL,
  pendidikan_terakhir  VARCHAR(100) NULL,
  no_hp                VARCHAR(20)  NULL,
  aktif                TINYINT(1)   NOT NULL DEFAULT 1,
  created_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pengajar)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. program : jenis program belajar
-- ---------------------------------------------------------------------
CREATE TABLE program (
  id_program    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_program  VARCHAR(100) NOT NULL,
  deskripsi     VARCHAR(255) NULL,
  aktif         TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id_program),
  UNIQUE KEY uq_program_nama (nama_program)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. tarif : harga per jenis kelas dan paket
-- ---------------------------------------------------------------------
CREATE TABLE tarif (
  id_tarif     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  jenis_kelas  ENUM('reguler','privat')  NOT NULL,
  paket        ENUM('semester','harian') NOT NULL,
  harga        DECIMAL(12,2) NOT NULL,
  keterangan   VARCHAR(100) NULL,
  PRIMARY KEY (id_tarif),
  UNIQUE KEY uq_tarif (jenis_kelas, paket)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. kelas : kelas yang dibuka per periode (memuat hari dan jam)
-- ---------------------------------------------------------------------
CREATE TABLE kelas (
  id_kelas      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_periode    INT UNSIGNED NOT NULL,
  id_program    INT UNSIGNED NOT NULL,
  id_pengajar   INT UNSIGNED NULL,
  nama_kelas    VARCHAR(100) NOT NULL,
  jenjang       ENUM('TK','SD','SMP/MTs','SMA/MA','Umum') NOT NULL,
  jenis_kelas   ENUM('reguler','privat') NOT NULL,
  hari          VARCHAR(30)  NULL,
  jam_mulai     TIME NULL,
  jam_selesai   TIME NULL,
  kapasitas     SMALLINT UNSIGNED NULL,
  aktif         TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_kelas),
  KEY idx_kelas_periode (id_periode),
  CONSTRAINT fk_kelas_periode  FOREIGN KEY (id_periode)  REFERENCES periode(id_periode),
  CONSTRAINT fk_kelas_program  FOREIGN KEY (id_program)  REFERENCES program(id_program),
  CONSTRAINT fk_kelas_pengajar FOREIGN KEY (id_pengajar) REFERENCES pengajar(id_pengajar)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. pendaftaran : kedua jalur (online dan langsung) masuk tabel ini
-- ---------------------------------------------------------------------
CREATE TABLE pendaftaran (
  id_pendaftaran       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  no_pendaftaran       VARCHAR(25)  NOT NULL,
  id_periode           INT UNSIGNED NOT NULL,
  jalur                ENUM('online','langsung') NOT NULL,
  kategori             ENUM('baru','lama') NOT NULL,
  id_siswa             INT UNSIGNED NULL COMMENT 'terisi setelah verifikasi (baru) atau saat kode_siswa valid (lama)',
  kode_siswa_input     VARCHAR(20)  NULL,
  id_program           INT UNSIGNED NULL COMMENT 'pilihan paket siswa baru (program belajar)',
  jenis_kelas          ENUM('reguler','privat') NULL COMMENT 'pilihan paket siswa baru',
  paket                ENUM('semester','harian') NULL COMMENT 'pilihan paket siswa baru',
  tarif                DECIMAL(12,2) NULL COMMENT 'salinan harga paket saat mendaftar',
  nama_calon           VARCHAR(100) NOT NULL,
  jenis_kelamin        ENUM('L','P') NOT NULL,
  tempat_lahir         VARCHAR(60)  NULL,
  tanggal_lahir        DATE NULL,
  alamat               VARCHAR(255) NULL,
  jenjang              ENUM('TK','SD','SMP/MTs','SMA/MA','Umum') NOT NULL,
  asal_sekolah         VARCHAR(100) NULL,
  nama_wali            VARCHAR(100) NULL,
  no_hp_wali           VARCHAR(20)  NOT NULL,
  biaya                DECIMAL(12,2) NOT NULL,
  status               ENUM('menunggu_pembayaran','terverifikasi','dibatalkan') NOT NULL DEFAULT 'menunggu_pembayaran',
  tanggal_daftar       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_admin_verifikasi  INT UNSIGNED NULL,
  tanggal_verifikasi   DATETIME NULL,
  catatan              VARCHAR(255) NULL,
  PRIMARY KEY (id_pendaftaran),
  UNIQUE KEY uq_pendaftaran_no (no_pendaftaran),
  KEY idx_pendaftaran_status (status),
  KEY idx_pendaftaran_periode (id_periode),
  KEY idx_pendaftaran_program (id_program),
  CONSTRAINT fk_pendaftaran_periode FOREIGN KEY (id_periode) REFERENCES periode(id_periode),
  CONSTRAINT fk_pendaftaran_siswa   FOREIGN KEY (id_siswa)   REFERENCES siswa(id_siswa),
  CONSTRAINT fk_pendaftaran_admin   FOREIGN KEY (id_admin_verifikasi) REFERENCES admin(id_admin),
  CONSTRAINT fk_pendaftaran_program FOREIGN KEY (id_program) REFERENCES program(id_program)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8b. pendaftaran_program : pilihan program belajar (bisa lebih dari satu)
--     pada satu pendaftaran siswa baru maupun siswa lama
-- ---------------------------------------------------------------------
CREATE TABLE pendaftaran_program (
  id_pendaftaran_program INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pendaftaran         INT UNSIGNED NOT NULL,
  id_program             INT UNSIGNED NOT NULL,
  jenis_kelas            ENUM('reguler','privat') NOT NULL,
  paket                  ENUM('semester','harian') NOT NULL,
  tarif                  DECIMAL(12,2) NOT NULL COMMENT 'salinan harga paket per program',
  PRIMARY KEY (id_pendaftaran_program),
  UNIQUE KEY uq_pendaftaran_program (id_pendaftaran, id_program),
  KEY idx_pp_program (id_program),
  CONSTRAINT fk_pp_pendaftaran FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran(id_pendaftaran) ON DELETE CASCADE,
  CONSTRAINT fk_pp_program     FOREIGN KEY (id_program)     REFERENCES program(id_program)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9. riwayat_program : program yang dipilih siswa per periode
-- ---------------------------------------------------------------------
CREATE TABLE riwayat_program (
  id_riwayat      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_siswa        INT UNSIGNED NOT NULL,
  id_periode      INT UNSIGNED NOT NULL,
  id_program      INT UNSIGNED NOT NULL,
  id_kelas        INT UNSIGNED NULL,
  jenis_kelas     ENUM('reguler','privat') NOT NULL,
  paket           ENUM('semester','harian') NOT NULL,
  tarif           DECIMAL(12,2) NOT NULL COMMENT 'salinan harga saat program dipilih',
  tanggal_mulai   DATE NULL,
  status          ENUM('aktif','selesai','pindah','berhenti') NOT NULL DEFAULT 'aktif',
  catatan         VARCHAR(255) NULL,
  id_admin        INT UNSIGNED NOT NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_riwayat),
  UNIQUE KEY uq_riwayat (id_siswa, id_periode, id_program),
  KEY idx_riwayat_periode (id_periode),
  CONSTRAINT fk_riwayat_siswa   FOREIGN KEY (id_siswa)   REFERENCES siswa(id_siswa),
  CONSTRAINT fk_riwayat_periode FOREIGN KEY (id_periode) REFERENCES periode(id_periode),
  CONSTRAINT fk_riwayat_program FOREIGN KEY (id_program) REFERENCES program(id_program),
  CONSTRAINT fk_riwayat_kelas   FOREIGN KEY (id_kelas)   REFERENCES kelas(id_kelas),
  CONSTRAINT fk_riwayat_admin   FOREIGN KEY (id_admin)   REFERENCES admin(id_admin)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 10. pembayaran : biaya pendaftaran dan biaya program
--     Paket harian dicatat per pertemuan (tanggal_pertemuan terisi)
-- ---------------------------------------------------------------------
CREATE TABLE pembayaran (
  id_pembayaran      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  no_kuitansi        VARCHAR(25)  NOT NULL,
  jenis              ENUM('pendaftaran','program') NOT NULL,
  id_pendaftaran     INT UNSIGNED NULL,
  id_riwayat         INT UNSIGNED NULL,
  tanggal_bayar      DATE NOT NULL,
  tanggal_pertemuan  DATE NULL COMMENT 'khusus paket harian',
  jumlah             DECIMAL(12,2) NOT NULL,
  metode             ENUM('tunai','transfer','qris') NOT NULL,
  status             ENUM('menunggu_verifikasi','terverifikasi') NOT NULL DEFAULT 'terverifikasi',
  keterangan         VARCHAR(255) NULL,
  id_admin           INT UNSIGNED NOT NULL,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pembayaran),
  UNIQUE KEY uq_pembayaran_kuitansi (no_kuitansi),
  KEY idx_pembayaran_tanggal (tanggal_bayar),
  CONSTRAINT fk_bayar_pendaftaran FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran(id_pendaftaran),
  CONSTRAINT fk_bayar_riwayat     FOREIGN KEY (id_riwayat)     REFERENCES riwayat_program(id_riwayat),
  CONSTRAINT fk_bayar_admin       FOREIGN KEY (id_admin)       REFERENCES admin(id_admin),
  CONSTRAINT ck_bayar_jenis CHECK (
    (jenis = 'pendaftaran' AND id_pendaftaran IS NOT NULL AND id_riwayat IS NULL) OR
    (jenis = 'program'     AND id_riwayat IS NOT NULL AND id_pendaftaran IS NULL)
  )
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 11. pengaturan : biaya pendaftaran, info rekening/QR, kontak
-- ---------------------------------------------------------------------
CREATE TABLE pengaturan (
  kunci       VARCHAR(50)  NOT NULL,
  nilai       TEXT NULL,
  keterangan  VARCHAR(150) NULL,
  PRIMARY KEY (kunci)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 12. log_aktivitas : jejak tindakan Admin (opsional)
-- ---------------------------------------------------------------------
CREATE TABLE log_aktivitas (
  id_log      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_admin    INT UNSIGNED NULL,
  aksi        VARCHAR(50)  NOT NULL,
  tabel       VARCHAR(50)  NULL,
  id_data     INT UNSIGNED NULL,
  keterangan  VARCHAR(255) NULL,
  ip_address  VARCHAR(45)  NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_log),
  KEY idx_log_waktu (created_at),
  CONSTRAINT fk_log_admin FOREIGN KEY (id_admin) REFERENCES admin(id_admin)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- VIEW untuk laporan (difilter per periode / tanggal oleh aplikasi)
-- =====================================================================
CREATE VIEW v_laporan_pendaftaran AS
SELECT p.id_pendaftaran, p.no_pendaftaran, p.tanggal_daftar, per.tahun_ajaran, per.semester,
       p.jalur, p.kategori, p.nama_calon, p.jenjang, p.biaya, p.status, s.kode_siswa
FROM pendaftaran p
JOIN periode per ON per.id_periode = p.id_periode
LEFT JOIN siswa s ON s.id_siswa = p.id_siswa;

CREATE VIEW v_laporan_pembayaran AS
SELECT b.id_pembayaran, b.no_kuitansi, b.tanggal_bayar, b.tanggal_pertemuan, b.jenis,
       b.jumlah, b.metode, b.status,
       COALESCE(s1.nama_lengkap, pd.nama_calon) AS nama_siswa,
       COALESCE(pr.tahun_ajaran, pr2.tahun_ajaran) AS tahun_ajaran,
       COALESCE(pr.semester,     pr2.semester)     AS semester
FROM pembayaran b
LEFT JOIN pendaftaran pd     ON pd.id_pendaftaran = b.id_pendaftaran
LEFT JOIN periode pr         ON pr.id_periode = pd.id_periode
LEFT JOIN riwayat_program rp ON rp.id_riwayat = b.id_riwayat
LEFT JOIN siswa s1           ON s1.id_siswa = rp.id_siswa
LEFT JOIN periode pr2        ON pr2.id_periode = rp.id_periode;

CREATE VIEW v_laporan_riwayat_program AS
SELECT rp.id_riwayat, s.kode_siswa, s.nama_lengkap, per.tahun_ajaran, per.semester,
       g.nama_program, rp.jenis_kelas, rp.paket, rp.tarif, rp.status,
       COALESCE((SELECT SUM(b.jumlah) FROM pembayaran b
                 WHERE b.id_riwayat = rp.id_riwayat AND b.status = 'terverifikasi'), 0) AS total_dibayar
FROM riwayat_program rp
JOIN siswa s    ON s.id_siswa = rp.id_siswa
JOIN periode per ON per.id_periode = rp.id_periode
JOIN program g  ON g.id_program = rp.id_program;

-- =====================================================================
-- DATA AWAL (sesuaikan dengan kondisi REC; sumber: brosur dan transkrip)
-- =====================================================================
INSERT INTO pengaturan (kunci, nilai, keterangan) VALUES
 ('nama_bimbel',          'Bimbel REC (Rina English Course)', 'Nama lembaga'),
 ('alamat',               'Jl. Khatib Sulaiman, Talawi Hilir, Kec. Talawi, Kota Sawahlunto, Sumatera Barat 27443', 'Alamat'),
 ('kontak_wa_1',          '0823-8574-3757', 'Kontak Miss Ana (brosur)'),
 ('kontak_wa_2',          '0812-6850-4388', 'Kontak Miss Rina (brosur)'),
 ('biaya_pendaftaran_baru','50000', 'Biaya pendaftaran siswa baru (brosur)'),
 ('biaya_pendaftaran_lama','25000', 'Biaya daftar ulang siswa lama (brosur)'),
 ('bank_nama',            'SeaBank', 'Nama bank untuk transfer pembayaran'),
 ('bank_norek',           '723791723', 'Nomor rekening pembayaran'),
 ('bank_atas_nama',       'Rinawaty', 'Nama pemilik rekening'),
 ('qr_pembayaran',        '', 'Nama berkas gambar QR pembayaran (diunggah Admin)'),
 ('tahun_awal_kode_siswa','', 'Opsional: prefix kode siswa'),
 ('telegram_notif_aktif',  '1', 'Aktifkan notifikasi Telegram pendaftaran online (1/0)'),
 ('telegram_chat_ids',     '', 'Daftar chat ID tujuan notifikasi Telegram, pisahkan dengan koma');

INSERT INTO tarif (jenis_kelas, paket, harga, keterangan) VALUES
 ('reguler','semester',  500000, 'Paket semester (brosur)'),
 ('privat', 'semester', 1000000, 'Paket semester (brosur)'),
 ('reguler','harian',     25000, 'Per pertemuan (brosur)'),
 ('privat', 'harian',     45000, 'Per pertemuan (brosur)');

INSERT INTO program (nama_program, deskripsi) VALUES
 ('Bahasa Inggris',                'Kelas Bahasa Inggris'),
 ('Speaking Class',                'Kelas percakapan Bahasa Inggris'),
 ('Matematika',                    'Kelas Matematika'),
 ('Calistung',                     'Baca, tulis, dan hitung'),
 ('Semua Mata Pelajaran SD',       'Pendampingan semua mapel SD'),
 ('TKA Bahasa Inggris',            'Persiapan TKA Bahasa Inggris'),
 ('TKA Matematika',                'Persiapan TKA Matematika');

INSERT INTO pengajar (nama_pengajar, bidang, pendidikan_terakhir) VALUES
 ('Rinawaty, M.Pd',      'Bahasa Inggris', 'Universitas Negeri Padang'),
 ('Marsanda Putri, S.Pd','Bahasa Inggris', 'UIN Mahmud Yunus Batusangkar'),
 ('Fajriati, S.Pd',      'Umum',           'UIN Mahmud Yunus Batusangkar'),
 ('Ana Daturahmi, S.E.', 'Umum',           'UIN Mahmud Yunus Batusangkar');

-- Contoh periode (ubah sesuai kalender REC; hanya satu yang aktif)
INSERT INTO periode (tahun_ajaran, semester, aktif) VALUES
 ('2026/2027','Ganjil',1),
 ('2026/2027','Genap', 0);

-- Admin: JANGAN simpan password polos. Buat lewat skrip setup PHP:
--   INSERT INTO admin (nama, username, password_hash) VALUES ('Ana Daturahmi', 'admin', '<hasil password_hash()>');
