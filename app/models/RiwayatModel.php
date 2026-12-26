<?php
/**
 * Model riwayat_program: program yang dipilih siswa per periode.
 */

function riwayat_list(array $f, int $limit = 10, int $offset = 0): array
{
    $where = [];
    $params = [];

    if (!empty($f['id_periode'])) {
        $where[] = 'rp.id_periode = :periode';
        $params[':periode'] = (int) $f['id_periode'];
    }
    if (!empty($f['id_program'])) {
        $where[] = 'rp.id_program = :program';
        $params[':program'] = (int) $f['id_program'];
    }
    if (!empty($f['status']) && in_array($f['status'], ['aktif', 'selesai', 'pindah', 'berhenti'], true)) {
        $where[] = 'rp.status = :status';
        $params[':status'] = $f['status'];
    }
    if (!empty($f['q'])) {
        $where[] = '(s.nama_lengkap LIKE :q1 OR s.kode_siswa LIKE :q2)';
        $params[':q1'] = '%' . $f['q'] . '%';
        $params[':q2'] = '%' . $f['q'] . '%';
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $base = 'FROM riwayat_program rp
             JOIN siswa s ON s.id_siswa = rp.id_siswa
             JOIN periode per ON per.id_periode = rp.id_periode
             JOIN program g ON g.id_program = rp.id_program
             LEFT JOIN kelas k ON k.id_kelas = rp.id_kelas
             ' . $whereSql;

    $stmt = db()->prepare('SELECT COUNT(*) ' . $base);
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();

    $stmt = db()->prepare(
        "SELECT rp.*, s.kode_siswa, s.nama_lengkap, per.tahun_ajaran, per.semester,
                g.nama_program, k.nama_kelas,
                (SELECT COALESCE(SUM(b.jumlah), 0) FROM pembayaran b
                 WHERE b.id_riwayat = rp.id_riwayat AND b.status = 'terverifikasi') AS total_dibayar,
                (SELECT COUNT(*) FROM pembayaran b
                 WHERE b.id_riwayat = rp.id_riwayat AND b.status = 'terverifikasi') AS jumlah_transaksi
         $base
         ORDER BY per.tahun_ajaran DESC, FIELD(per.semester, 'Ganjil', 'Genap') DESC, s.nama_lengkap, g.nama_program
         LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return ['rows' => $stmt->fetchAll(), 'total' => $total];
}

function riwayat_by_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT rp.*, s.kode_siswa, s.nama_lengkap, s.jenjang, s.status AS status_siswa,
                s.nama_wali, s.no_hp_wali, s.id_siswa,
                per.tahun_ajaran, per.semester, g.nama_program,
                k.nama_kelas, k.hari, k.jam_mulai, k.jam_selesai, k.jenis_kelas AS jenis_kelas_aktual,
                adm.nama AS admin_nama
         FROM riwayat_program rp
         JOIN siswa s ON s.id_siswa = rp.id_siswa
         JOIN periode per ON per.id_periode = rp.id_periode
         JOIN program g ON g.id_program = rp.id_program
         LEFT JOIN kelas k ON k.id_kelas = rp.id_kelas
         LEFT JOIN admin adm ON adm.id_admin = rp.id_admin
         WHERE rp.id_riwayat = :id'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

/**
 * Siswa yang pendaftarannya terverifikasi pada periode tertentu
 * (syarat memilih program pada periode tersebut).
 */
function riwayat_siswa_eligible(int $idPeriode): array
{
    $stmt = db()->prepare(
        "SELECT DISTINCT s.id_siswa, s.kode_siswa, s.nama_lengkap, s.jenjang
         FROM pendaftaran p
         JOIN siswa s ON s.id_siswa = p.id_siswa
         WHERE p.id_periode = :p AND p.status = 'terverifikasi' AND s.status = 'aktif'
         ORDER BY s.nama_lengkap"
    );
    $stmt->execute([':p' => $idPeriode]);
    return $stmt->fetchAll();
}

function riwayat_siswa_terverifikasi(int $idSiswa, int $idPeriode): bool
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM pendaftaran
         WHERE id_siswa = :s AND id_periode = :p AND status = 'terverifikasi'"
    );
    $stmt->execute([':s' => $idSiswa, ':p' => $idPeriode]);
    return (int) $stmt->fetchColumn() > 0;
}

function riwayat_duplikat(int $idSiswa, int $idPeriode, int $idProgram): bool
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM riwayat_program
         WHERE id_siswa = :s AND id_periode = :p AND id_program = :g'
    );
    $stmt->execute([':s' => $idSiswa, ':p' => $idPeriode, ':g' => $idProgram]);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Validasi pilihan program siswa. Mengembalikan daftar error.
 * $d kunci: id_siswa, id_periode, id_program, id_kelas, jenis_kelas, paket, tanggal_mulai, status, catatan
 */
function riwayat_validasi(array $d): array
{
    $errors = [];

    $periode = periode_by_id((int) $d['id_periode']);
    if ($periode === null) {
        $errors[] = 'Periode wajib dipilih.';
    }
    $siswa = siswa_by_id((int) $d['id_siswa']);
    if ($siswa === null) {
        $errors[] = 'Siswa wajib dipilih.';
    } elseif ($siswa['status'] !== 'aktif') {
        $errors[] = 'Siswa berstatus nonaktif. Aktifkan kembali sebelum memilihkan program.';
    }
    if (program_by_id((int) $d['id_program']) === null) {
        $errors[] = 'Program wajib dipilih.';
    }
    if (!in_array($d['jenis_kelas'], ['reguler', 'privat'], true)) {
        $errors[] = 'Jenis kelas wajib dipilih.';
    }
    if (!in_array($d['paket'], ['semester', 'harian'], true)) {
        $errors[] = 'Paket wajib dipilih.';
    }
    if (!in_array($d['status'], ['aktif', 'selesai', 'pindah', 'berhenti'], true)) {
        $errors[] = 'Status program tidak valid.';
    }
    if ($d['tanggal_mulai'] !== '' && !valid_date($d['tanggal_mulai'])) {
        $errors[] = 'Tanggal mulai tidak valid.';
    }
    if (mb_strlen($d['catatan']) > 255) {
        $errors[] = 'Catatan maksimal 255 karakter.';
    }

    // Tarif harus tersedia untuk kombinasi jenis kelas + paket.
    if (in_array($d['jenis_kelas'], ['reguler', 'privat'], true) && in_array($d['paket'], ['semester', 'harian'], true)) {
        if (tarif_get($d['jenis_kelas'], $d['paket']) === null) {
            $errors[] = 'Tarif untuk kombinasi jenis kelas dan paket tersebut belum tersedia.';
        }
    }

    // Syarat: pendaftaran terverifikasi pada periode tersebut.
    if ($periode !== null && $siswa !== null && !$errors) {
        if (!riwayat_siswa_terverifikasi((int) $d['id_siswa'], (int) $d['id_periode'])) {
            $errors[] = 'Siswa belum memiliki pendaftaran yang terverifikasi pada periode '
                . $periode['tahun_ajaran'] . ' ' . $periode['semester'] . '.';
        }
    }

    // Duplikat siswa + periode + program.
    if ($siswa !== null && $periode !== null && (int) $d['id_program'] > 0
        && riwayat_duplikat((int) $d['id_siswa'], (int) $d['id_periode'], (int) $d['id_program'])) {
        $errors[] = 'Siswa ini sudah terdaftar pada program tersebut di periode yang sama.';
    }

    // Kelas opsional: harus sesuai periode dan jenis kelas.
    if ((int) $d['id_kelas'] > 0) {
        $kelas = kelas_by_id((int) $d['id_kelas']);
        if ($kelas === null) {
            $errors[] = 'Kelas yang dipilih tidak ditemukan.';
        } else {
            if ((int) $kelas['id_periode'] !== (int) $d['id_periode']) {
                $errors[] = 'Kelas yang dipilih tidak berada pada periode tersebut.';
            }
            if ($kelas['jenis_kelas'] !== $d['jenis_kelas']) {
                $errors[] = 'Kelas yang dipilih tidak sesuai dengan jenis kelas (reguler/privat).';
            }
            if ((int) $kelas['aktif'] !== 1) {
                $errors[] = 'Kelas yang dipilih berstatus nonaktif.';
            }
        }
    }

    return $errors;
}

/**
 * Menyimpan pilihan program siswa. Harga diambil dari tabel tarif dan disalin.
 */
function riwayat_create(array $d, int $idAdmin): int
{
    $tarif = tarif_get($d['jenis_kelas'], $d['paket']);
    if ($tarif === null) {
        throw new BisnisException('Tarif untuk jenis kelas dan paket tersebut belum tersedia.');
    }

    $stmt = db()->prepare(
        'INSERT INTO riwayat_program
         (id_siswa, id_periode, id_program, id_kelas, jenis_kelas, paket, tarif,
          tanggal_mulai, status, catatan, id_admin)
         VALUES (:siswa, :periode, :program, :kelas, :jenis, :paket, :tarif,
                 :mulai, :status, :catatan, :admin)'
    );
    $stmt->execute([
        ':siswa'   => (int) $d['id_siswa'],
        ':periode' => (int) $d['id_periode'],
        ':program' => (int) $d['id_program'],
        ':kelas'   => (int) $d['id_kelas'] > 0 ? (int) $d['id_kelas'] : null,
        ':jenis'   => $d['jenis_kelas'],
        ':paket'   => $d['paket'],
        ':tarif'   => (float) $tarif['harga'],
        ':mulai'   => $d['tanggal_mulai'] !== '' ? $d['tanggal_mulai'] : null,
        ':status'  => $d['status'],
        ':catatan' => $d['catatan'] !== '' ? $d['catatan'] : null,
        ':admin'   => $idAdmin,
    ]);
    return (int) db()->lastInsertId();
}

function riwayat_update(int $id, string $status, string $catatan, ?string $tanggalMulai = null): void
{
    $stmt = db()->prepare(
        'UPDATE riwayat_program
         SET status = :status, catatan = :catatan, tanggal_mulai = :mulai
         WHERE id_riwayat = :id'
    );
    $stmt->execute([
        ':status'  => $status,
        ':catatan' => $catatan !== '' ? $catatan : null,
        ':mulai'   => $tanggalMulai !== null && $tanggalMulai !== '' ? $tanggalMulai : null,
        ':id'      => $id,
    ]);
}

/**
 * Daftar id_periode tempat siswa memiliki pendaftaran terverifikasi (terbaru dulu).
 */
function riwayat_periode_siswa(int $idSiswa): array
{
    $stmt = db()->prepare(
        "SELECT DISTINCT p.id_periode, per.tahun_ajaran, per.semester, per.aktif
         FROM pendaftaran p
         JOIN periode per ON per.id_periode = p.id_periode
         WHERE p.id_siswa = :s AND p.status = 'terverifikasi'
         ORDER BY per.tahun_ajaran DESC, FIELD(per.semester, 'Ganjil', 'Genap')"
    );
    $stmt->execute([':s' => $idSiswa]);
    return $stmt->fetchAll();
}

function riwayat_jumlah_pembayaran(int $id): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM pembayaran WHERE id_riwayat = :id');
    $stmt->execute([':id' => $id]);
    return (int) $stmt->fetchColumn();
}

function riwayat_hapus(int $id): void
{
    if (riwayat_jumlah_pembayaran($id) > 0) {
        throw new BisnisException('Program siswa tidak dapat dihapus karena sudah memiliki catatan pembayaran. '
            . 'Ubah statusnya menjadi berhenti atau pindah bila perlu.');
    }
    $stmt = db()->prepare('DELETE FROM riwayat_program WHERE id_riwayat = :id');
    $stmt->execute([':id' => $id]);
}
