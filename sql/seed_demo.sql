-- =====================================================================
-- SEED DEMO: Sistem Informasi Manajemen Bimbel REC (Rina English Course)
-- ---------------------------------------------------------------------
-- PRASYARAT:
--   1. Database `bimbel_rec` sudah diimpor dari sql/database_bimbel_rec.sql
--   2. Akun admin pertama (id_admin = 1) sudah dibuat melalui setup.php
--   3. Jalankan HANYA pada database yang masih bersih (belum ada data
--      siswa/pendaftaran). Menjalankan ulang akan gagal karena kunci unik.
--
-- Tanggal data demo memakai tanggal hari ini (CURDATE()) agar dashboard
-- "pembayaran bulan ini" dan filter laporan langsung menampilkan data.
-- =====================================================================
USE bimbel_rec;
SET NAMES utf8mb4;

SET @today = CURDATE();
SET @awal  = DATE_FORMAT(@today, '%Y-%m-01');
SET @tgl1  = GREATEST(DATE_SUB(@today, INTERVAL 1 DAY), @awal);
SET @tgl2  = GREATEST(DATE_SUB(@today, INTERVAL 2 DAY), @awal);
SET @tgl3  = GREATEST(DATE_SUB(@today, INTERVAL 3 DAY), @awal);
SET @bln   = DATE_FORMAT(@today, '%Y%m');
SET @kemarin = DATE_SUB(@today, INTERVAL 1 DAY);

-- ---------------------------------------------------------------------
-- KELAS (id_periode 1 = 2026/2027 Ganjil; id_periode 2 = 2026/2027 Genap)
-- id_program: 1 Bahasa Inggris, 2 Speaking Class, 3 Matematika, 4 Calistung,
--             5 Semua Mata Pelajaran SD, 6 TKA Bahasa Inggris, 7 TKA Matematika
-- id_pengajar: 1 Rinawaty, 2 Marsanda, 3 Fajriati, 4 Ana Daturahmi
-- ---------------------------------------------------------------------
INSERT INTO kelas (id_kelas, id_periode, id_program, id_pengajar, nama_kelas, jenjang, jenis_kelas, hari, jam_mulai, jam_selesai, kapasitas, aktif) VALUES
 (1, 1, 1, 1, 'English Kids A',             'SD',      'reguler', 'Senin & Rabu',   '15:00:00', '16:30:00', 12, 1),
 (2, 1, 1, 2, 'English Teens A',            'SMP/MTs', 'reguler', 'Selasa & Kamis', '16:00:00', '17:30:00', 10, 1),
 (3, 1, 2, 1, 'Speaking Practice',          'SMA/MA',  'reguler', 'Jumat',          '15:30:00', '17:00:00', 10, 1),
 (4, 1, 3, 3, 'Privat Matematika SMP',      'SMP/MTs', 'privat',  'Selasa',         '16:00:00', '17:30:00',  5, 1),
 (5, 1, 4, 4, 'Calistung Ceria',            'TK',      'reguler', 'Senin & Rabu',   '10:00:00', '11:30:00',  8, 1),
 (6, 1, 1, 2, 'Privat Bahasa Inggris Umum', 'Umum',    'privat',  'Sabtu',          '10:00:00', '11:30:00',  3, 1),
 (7, 2, 6, 2, 'TKA Bahasa Inggris Genap',   'SMA/MA',  'reguler', 'Sabtu',          '09:00:00', '11:00:00', 15, 1);

-- ---------------------------------------------------------------------
-- SISWA (7 siswa aktif + 1 siswa yang pendaftaran ulangnya dibatalkan)
-- ---------------------------------------------------------------------
INSERT INTO siswa (id_siswa, kode_siswa, nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir, alamat, jenjang, asal_sekolah, nama_wali, no_hp_wali, status) VALUES
 (1, 'REC20260001', 'Aisyah Putri Rahma',     'P', 'Sawahlunto', '2014-03-12', 'Jl. Khatib Sulaiman No. 12, Talawi Hilir, Sawahlunto', 'SD',      'SDN 01 Sawahlunto',      'Budi Santoso',    '0812-6600-1001', 'aktif'),
 (2, 'REC20260002', 'Muhammad Rizky Pratama', 'L', 'Sawahlunto', '2010-08-21', 'Jl. Ahmad Yani No. 8, Sawahlunto',                      'SMP/MTs', 'SMPN 2 Sawahlunto',      'Sari Dewi',       '0812-6600-1002', 'aktif'),
 (3, 'REC20260003', 'Salsabila Azzahra',      'P', 'Talawi',     '2012-01-15', 'Jl. Raya Talawi No. 45, Sawahlunto',                    'SD',      'SDN 05 Talawi',          'Andi Saputra',    '0812-6600-1003', 'aktif'),
 (4, 'REC20260004', 'Fathan Alfarizi',        'L', 'Sawahlunto', '2016-06-30', 'Perumahan Talawi Permai Blok B2, Sawahlunto',           'TK',      'TK Pertiwi Sawahlunto',  'Rina Marlina',    '0812-6600-1004', 'aktif'),
 (5, 'REC20260005', 'Nabila Khairunnisa',     'P', 'Batusangkar','2009-11-05', 'Jl. Sudirman No. 21, Sawahlunto',                       'SMA/MA',  'SMAN 1 Sawahlunto',      'Hendra Gunawan',  '0812-6600-1005', 'aktif'),
 (6, 'REC20260006', 'Daffa Rizki Ramadhan',   'L', 'Sawahlunto', '2011-04-18', 'Jl. Mawar No. 3, Talawi Hilir, Sawahlunto',             'SMP/MTs', 'MTsN 1 Sawahlunto',      'Yusnidar',        '0812-6600-1006', 'aktif'),
 (7, 'REC20260007', 'Zahra Aulia Putri',      'P', 'Sawahlunto', '2013-09-25', 'Jl. Melati No. 17, Sawahlunto',                         'SD',      'SDN 02 Sawahlunto',      'Eka Susanti',     '0812-6600-1007', 'aktif'),
 (8, 'REC20260008', 'Rafa Maulana',           'L', 'Talawi',     '2008-02-14', 'Jl. Lintas Talawi No. 9, Sawahlunto',                   'SMA/MA',  'SMAN 2 Sawahlunto',      'Dasril',          '0812-6600-1008', 'aktif');

-- ---------------------------------------------------------------------
-- PENDAFTARAN (periode 1): 7 terverifikasi, 1 menunggu pembayaran, 1 dibatalkan
-- ---------------------------------------------------------------------
INSERT INTO pendaftaran
 (id_pendaftaran, no_pendaftaran, id_periode, jalur, kategori, id_siswa, kode_siswa_input, nama_calon, jenis_kelamin, tempat_lahir, tanggal_lahir, alamat, jenjang, asal_sekolah, nama_wali, no_hp_wali, biaya, status, tanggal_daftar, id_admin_verifikasi, tanggal_verifikasi, catatan) VALUES
 (1, CONCAT('REC-', @bln, '-0001'), 1, 'online',   'baru', 1,    NULL,          'Aisyah Putri Rahma',     'P', 'Sawahlunto', '2014-03-12', 'Jl. Khatib Sulaiman No. 12, Talawi Hilir, Sawahlunto', 'SD',      'SDN 01 Sawahlunto',     'Budi Santoso',   '0812-6600-1001', 50000, 'terverifikasi',       CONCAT(@tgl3, ' 09:10:00'), 1,    CONCAT(@tgl3, ' 10:05:00'), 'Transfer BRI, mutasi sudah dicek'),
 (2, CONCAT('REC-', @bln, '-0002'), 1, 'langsung', 'baru', 2,    NULL,          'Muhammad Rizky Pratama', 'L', 'Sawahlunto', '2010-08-21', 'Jl. Ahmad Yani No. 8, Sawahlunto',                      'SMP/MTs', 'SMPN 2 Sawahlunto',     'Sari Dewi',      '0812-6600-1002', 50000, 'terverifikasi',       CONCAT(@tgl3, ' 10:00:00'), 1,    CONCAT(@tgl3, ' 10:00:00'), 'Daftar langsung di kantor'),
 (3, CONCAT('REC-', @bln, '-0003'), 1, 'online',   'baru', 3,    NULL,          'Salsabila Azzahra',      'P', 'Talawi',     '2012-01-15', 'Jl. Raya Talawi No. 45, Sawahlunto',                    'SD',      'SDN 05 Talawi',         'Andi Saputra',   '0812-6600-1003', 50000, 'terverifikasi',       CONCAT(@tgl2, ' 08:30:00'), 1,    CONCAT(@tgl2, ' 09:40:00'), 'Pembayaran QRIS'),
 (4, CONCAT('REC-', @bln, '-0004'), 1, 'langsung', 'baru', 4,    NULL,          'Fathan Alfarizi',        'L', 'Sawahlunto', '2016-06-30', 'Perumahan Talawi Permai Blok B2, Sawahlunto',           'TK',      'TK Pertiwi Sawahlunto', 'Rina Marlina',   '0812-6600-1004', 50000, 'terverifikasi',       CONCAT(@tgl2, ' 11:00:00'), 1,    CONCAT(@tgl2, ' 11:00:00'), 'Daftar langsung, bayar tunai'),
 (5, CONCAT('REC-', @bln, '-0005'), 1, 'langsung', 'baru', 5,    NULL,          'Nabila Khairunnisa',     'P', 'Batusangkar','2009-11-05', 'Jl. Sudirman No. 21, Sawahlunto',                       'SMA/MA',  'SMAN 1 Sawahlunto',     'Hendra Gunawan', '0812-6600-1005', 50000, 'terverifikasi',       CONCAT(@tgl1, ' 09:00:00'), 1,    CONCAT(@tgl1, ' 09:00:00'), 'Daftar langsung di kantor'),
 (6, CONCAT('REC-', @bln, '-0006'), 1, 'langsung', 'lama', 6,    'REC20260006', 'Daffa Rizki Ramadhan',   'L', 'Sawahlunto', '2011-04-18', 'Jl. Mawar No. 3, Talawi Hilir, Sawahlunto',             'SMP/MTs', 'MTsN 1 Sawahlunto',     'Yusnidar',       '0812-6600-1006', 25000, 'terverifikasi',       CONCAT(@tgl1, ' 10:15:00'), 1,    CONCAT(@tgl1, ' 10:15:00'), 'Daftar ulang siswa lama'),
 (7, CONCAT('REC-', @bln, '-0007'), 1, 'online',   'lama', 7,    'REC20260007', 'Zahra Aulia Putri',      'P', 'Sawahlunto', '2013-09-25', 'Jl. Melati No. 17, Sawahlunto',                         'SD',      'SDN 02 Sawahlunto',     'Eka Susanti',    '0812-6600-1007', 25000, 'terverifikasi',       CONCAT(@tgl1, ' 13:00:00'), 1,    CONCAT(@tgl1, ' 13:20:00'), 'Daftar ulang via transfer'),
 (8, CONCAT('REC-', @bln, '-0008'), 1, 'online',   'baru', NULL, NULL,          'Intan Permata Sari',     'P', 'Sawahlunto', '2013-02-08', 'Jl. Anggrek No. 5, Sawahlunto',                         'SD',      'SDN 03 Sawahlunto',     'Dewi Lestari',   '0812-6600-1009', 50000, 'menunggu_pembayaran', CONCAT(@today, ' 08:00:00'), NULL, NULL,                      NULL),
 (9, CONCAT('REC-', @bln, '-0009'), 1, 'online',   'lama', 8,    'REC20260008', 'Rafa Maulana',           'L', 'Talawi',     '2008-02-14', 'Jl. Lintas Talawi No. 9, Sawahlunto',                   'SMA/MA',  'SMAN 2 Sawahlunto',     'Dasril',         '0812-6600-1008', 25000, 'dibatalkan',          CONCAT(@tgl2, ' 14:00:00'), NULL, NULL,                      'Dibatalkan: Tidak ada pembayaran');

-- ---------------------------------------------------------------------
-- PEMBAYARAN PENDAFTARAN (terverifikasi) : total 300.000
-- ---------------------------------------------------------------------
INSERT INTO pembayaran (no_kuitansi, jenis, id_pendaftaran, id_riwayat, tanggal_bayar, tanggal_pertemuan, jumlah, metode, status, keterangan, id_admin) VALUES
 (CONCAT('KW-', @bln, '-0001'), 'pendaftaran', 1, NULL, @today, NULL, 50000, 'transfer', 'terverifikasi', CONCAT('Pembayaran biaya pendaftaran REC-', @bln, '-0001'), 1),
 (CONCAT('KW-', @bln, '-0002'), 'pendaftaran', 2, NULL, @today, NULL, 50000, 'tunai',    'terverifikasi', 'Lunas tunai di kantor', 1),
 (CONCAT('KW-', @bln, '-0003'), 'pendaftaran', 3, NULL, @today, NULL, 50000, 'qris',     'terverifikasi', CONCAT('Pembayaran biaya pendaftaran REC-', @bln, '-0003'), 1),
 (CONCAT('KW-', @bln, '-0004'), 'pendaftaran', 4, NULL, @today, NULL, 50000, 'tunai',    'terverifikasi', 'Lunas tunai di kantor', 1),
 (CONCAT('KW-', @bln, '-0005'), 'pendaftaran', 5, NULL, @today, NULL, 50000, 'tunai',    'terverifikasi', 'Lunas tunai di kantor', 1),
 (CONCAT('KW-', @bln, '-0006'), 'pendaftaran', 6, NULL, @today, NULL, 25000, 'tunai',    'terverifikasi', 'Pembayaran daftar ulang', 1),
 (CONCAT('KW-', @bln, '-0007'), 'pendaftaran', 7, NULL, @today, NULL, 25000, 'transfer', 'terverifikasi', 'Pembayaran daftar ulang', 1);

-- ---------------------------------------------------------------------
-- PROGRAM SISWA (riwayat_program) periode 1
-- tarif disalin dari tabel tarif: reguler/semester 500.000, privat/semester 1.000.000,
-- reguler/harian 25.000, privat/harian 45.000
-- ---------------------------------------------------------------------
INSERT INTO riwayat_program (id_riwayat, id_siswa, id_periode, id_program, id_kelas, jenis_kelas, paket, tarif, tanggal_mulai, status, catatan, id_admin) VALUES
 (1, 1, 1, 1, 1, 'reguler', 'semester', 500000,  @awal, 'aktif', 'Kelas sore',                     1),
 (2, 1, 1, 3, 4, 'privat',  'harian',    45000,  @awal, 'aktif', 'Persiapan ulangan Matematika',   1),
 (3, 2, 1, 1, 2, 'reguler', 'semester', 500000,  @awal, 'aktif', 'Kelas sore',                     1),
 (4, 2, 1, 2, 3, 'reguler', 'harian',    25000,  @awal, 'aktif', 'Paket per pertemuan',            1),
 (5, 3, 1, 1, 1, 'reguler', 'semester', 500000,  @awal, 'aktif', NULL,                             1),
 (6, 4, 1, 4, 5, 'reguler', 'semester', 500000,  @awal, 'aktif', 'Kelas pagi',                     1),
 (7, 5, 1, 2, 3, 'reguler', 'semester', 500000,  @awal, 'aktif', 'Persiapan speaking test',        1),
 (8, 6, 1, 3, 4, 'privat',  'semester', 1000000, @awal, 'aktif', 'Privat dua kali seminggu',       1),
 (9, 7, 1, 1, 1, 'reguler', 'semester', 500000,  @awal, 'aktif', 'Belum ada pembayaran',           1);

-- ---------------------------------------------------------------------
-- PEMBAYARAN PROGRAM (terverifikasi) : total 2.565.000
--   riwayat 1 (semester) : 200.000 + 300.000 = 500.000 (Lunas)
--   riwayat 2 (harian)   : 2 pertemuan x 45.000 = 90.000
--   riwayat 3 (semester) : 250.000 (sisa 250.000)
--   riwayat 4 (harian)   : 1 pertemuan x 25.000
--   riwayat 5 (semester) : 500.000 (Lunas)
--   riwayat 6 (semester) : 300.000 (sisa 200.000)
--   riwayat 7 (semester) : 500.000 (Lunas)
--   riwayat 8 (semester) : 400.000 (sisa 600.000)
--   riwayat 9 (semester) : belum ada pembayaran (sisa 500.000)
-- ---------------------------------------------------------------------
INSERT INTO pembayaran (no_kuitansi, jenis, id_pendaftaran, id_riwayat, tanggal_bayar, tanggal_pertemuan, jumlah, metode, status, keterangan, id_admin) VALUES
 (CONCAT('KW-', @bln, '-0008'), 'program', NULL, 1, @today, NULL,        200000, 'transfer', 'terverifikasi', 'Cicilan pertama', 1),
 (CONCAT('KW-', @bln, '-0009'), 'program', NULL, 1, @today, NULL,        300000, 'tunai',    'terverifikasi', 'Pelunasan', 1),
 (CONCAT('KW-', @bln, '-0010'), 'program', NULL, 2, @today, @kemarin,     45000, 'tunai',    'terverifikasi', 'Pertemuan 1', 1),
 (CONCAT('KW-', @bln, '-0011'), 'program', NULL, 2, @today, @today,       45000, 'qris',     'terverifikasi', 'Pertemuan 2', 1),
 (CONCAT('KW-', @bln, '-0012'), 'program', NULL, 3, @today, NULL,        250000, 'transfer', 'terverifikasi', 'Cicilan pertama', 1),
 (CONCAT('KW-', @bln, '-0013'), 'program', NULL, 4, @today, @today,       25000, 'tunai',    'terverifikasi', 'Pertemuan 1', 1),
 (CONCAT('KW-', @bln, '-0014'), 'program', NULL, 5, @today, NULL,        500000, 'transfer', 'terverifikasi', 'Pelunasan', 1),
 (CONCAT('KW-', @bln, '-0015'), 'program', NULL, 6, @today, NULL,        300000, 'tunai',    'terverifikasi', 'Cicilan pertama', 1),
 (CONCAT('KW-', @bln, '-0016'), 'program', NULL, 7, @today, NULL,        500000, 'qris',     'terverifikasi', 'Pelunasan', 1),
 (CONCAT('KW-', @bln, '-0017'), 'program', NULL, 8, @today, NULL,        400000, 'transfer', 'terverifikasi', 'Cicilan pertama', 1);

-- Ringkasan data demo:
--   Siswa: 8 | Kelas: 7 | Pendaftaran: 9 (7 terverifikasi, 1 menunggu, 1 dibatalkan)
--   Program siswa: 9 | Pembayaran terverifikasi: 17 transaksi
--   Total pembayaran terverifikasi: Rp 2.865.000 (pendaftaran Rp 300.000 + program Rp 2.565.000)
