-- =====================================================================
-- Migrasi: pilihan program belajar lebih dari satu per pendaftaran
-- Target  : MariaDB 10.11 / MySQL 8 (XAMPP), database bimbel_rec
-- Aman dijalankan berulang (IF NOT EXISTS / NOT EXISTS).
-- =====================================================================
USE bimbel_rec;

CREATE TABLE IF NOT EXISTS pendaftaran_program (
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

-- Salin pilihan program tunggal dari data pendaftaran yang sudah ada.
INSERT INTO pendaftaran_program (id_pendaftaran, id_program, jenis_kelas, paket, tarif)
SELECT p.id_pendaftaran, p.id_program, p.jenis_kelas, p.paket, p.tarif
FROM pendaftaran p
WHERE p.id_program IS NOT NULL
  AND p.jenis_kelas IS NOT NULL
  AND p.paket IS NOT NULL
  AND p.tarif IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM pendaftaran_program pp
      WHERE pp.id_pendaftaran = p.id_pendaftaran AND pp.id_program = p.id_program
  );
