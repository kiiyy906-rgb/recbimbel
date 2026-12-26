<?php
/**
 * Model kelas (dibuka per periode, memuat hari dan jam).
 */

function kelas_list(?int $idPeriode, string $q = '', int $limit = 20, int $offset = 0): array
{
    $where = [];
    $params = [];
    if ($idPeriode !== null) {
        $where[] = 'k.id_periode = :periode';
        $params[':periode'] = $idPeriode;
    }
    if ($q !== '') {
        $where[] = '(k.nama_kelas LIKE :q1 OR p.nama_program LIKE :q2 OR pg.nama_pengajar LIKE :q3)';
        $params[':q1'] = '%' . $q . '%';
        $params[':q2'] = '%' . $q . '%';
        $params[':q3'] = '%' . $q . '%';
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $base = 'FROM kelas k
             JOIN periode per ON per.id_periode = k.id_periode
             JOIN program p ON p.id_program = k.id_program
             LEFT JOIN pengajar pg ON pg.id_pengajar = k.id_pengajar
             ' . $whereSql;

    $stmt = db()->prepare('SELECT COUNT(*) ' . $base);
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();

    $stmt = db()->prepare(
        'SELECT k.*, per.tahun_ajaran, per.semester, p.nama_program, pg.nama_pengajar,
                (SELECT COUNT(*) FROM riwayat_program rp WHERE rp.id_kelas = k.id_kelas) AS jumlah_siswa
         ' . $base . '
         ORDER BY k.aktif DESC, p.nama_program, k.nama_kelas
         LIMIT :limit OFFSET :offset'
    );
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return ['rows' => $stmt->fetchAll(), 'total' => $total];
}

function kelas_by_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT k.*, per.tahun_ajaran, per.semester, p.nama_program
         FROM kelas k
         JOIN periode per ON per.id_periode = k.id_periode
         JOIN program p ON p.id_program = k.id_program
         WHERE k.id_kelas = :id'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function kelas_by_periode(int $idPeriode, bool $hanyaAktif = true): array
{
    $sql = 'SELECT k.*, p.nama_program
            FROM kelas k
            JOIN program p ON p.id_program = k.id_program
            WHERE k.id_periode = :p' . ($hanyaAktif ? ' AND k.aktif = 1' : '') . '
            ORDER BY p.nama_program, k.nama_kelas';
    $stmt = db()->prepare($sql);
    $stmt->execute([':p' => $idPeriode]);
    return $stmt->fetchAll();
}

function kelas_simpan(?int $id, array $d): int
{
    $params = [
        ':periode'   => $d['id_periode'],
        ':program'   => $d['id_program'],
        ':pengajar'  => $d['id_pengajar'] ?: null,
        ':nama'      => $d['nama_kelas'],
        ':jenjang'   => $d['jenjang'],
        ':jenis'     => $d['jenis_kelas'],
        ':hari'      => $d['hari'] ?: null,
        ':mulai'     => $d['jam_mulai'] ?: null,
        ':selesai'   => $d['jam_selesai'] ?: null,
        ':kapasitas' => $d['kapasitas'] !== '' ? (int) $d['kapasitas'] : null,
        ':aktif'     => !empty($d['aktif']) ? 1 : 0,
    ];

    if ($id === null) {
        $stmt = db()->prepare(
            'INSERT INTO kelas
             (id_periode, id_program, id_pengajar, nama_kelas, jenjang, jenis_kelas,
              hari, jam_mulai, jam_selesai, kapasitas, aktif)
             VALUES (:periode, :program, :pengajar, :nama, :jenjang, :jenis,
                     :hari, :mulai, :selesai, :kapasitas, :aktif)'
        );
        $stmt->execute($params);
        return (int) db()->lastInsertId();
    }

    $stmt = db()->prepare(
        'UPDATE kelas
         SET id_periode = :periode, id_program = :program, id_pengajar = :pengajar,
             nama_kelas = :nama, jenjang = :jenjang, jenis_kelas = :jenis,
             hari = :hari, jam_mulai = :mulai, jam_selesai = :selesai,
             kapasitas = :kapasitas, aktif = :aktif
         WHERE id_kelas = :id'
    );
    $params[':id'] = $id;
    $stmt->execute($params);
    return $id;
}

function kelas_set_aktif(int $id, bool $aktif): void
{
    $stmt = db()->prepare('UPDATE kelas SET aktif = :aktif WHERE id_kelas = :id');
    $stmt->execute([':aktif' => $aktif ? 1 : 0, ':id' => $id]);
}

function kelas_hapus(int $id): void
{
    $stmt = db()->prepare('DELETE FROM kelas WHERE id_kelas = :id');
    $stmt->execute([':id' => $id]);
}

/**
 * Validasi input kelas. Mengembalikan daftar pesan error (kosong bila valid).
 */
function kelas_validasi(array $d): array
{
    $errors = [];

    if ((int) $d['id_periode'] <= 0 || periode_by_id((int) $d['id_periode']) === null) {
        $errors[] = 'Periode wajib dipilih.';
    }
    if ((int) $d['id_program'] <= 0 || program_by_id((int) $d['id_program']) === null) {
        $errors[] = 'Program wajib dipilih.';
    }
    if ((int) $d['id_pengajar'] > 0 && pengajar_by_id((int) $d['id_pengajar']) === null) {
        $errors[] = 'Pengajar yang dipilih tidak ditemukan.';
    }
    if ($d['nama_kelas'] === '' || mb_strlen($d['nama_kelas']) > 100) {
        $errors[] = 'Nama kelas wajib diisi (maksimal 100 karakter).';
    }
    if (!in_array($d['jenjang'], opsi_jenjang(), true)) {
        $errors[] = 'Jenjang wajib dipilih.';
    }
    if (!in_array($d['jenis_kelas'], ['reguler', 'privat'], true)) {
        $errors[] = 'Jenis kelas wajib dipilih (reguler atau privat).';
    }
    if (mb_strlen($d['hari']) > 30) {
        $errors[] = 'Hari maksimal 30 karakter.';
    }
    if ($d['jam_mulai'] !== '' && !valid_time($d['jam_mulai'])) {
        $errors[] = 'Format jam mulai tidak valid.';
    }
    if ($d['jam_selesai'] !== '' && !valid_time($d['jam_selesai'])) {
        $errors[] = 'Format jam selesai tidak valid.';
    }
    if ($d['jam_mulai'] !== '' && $d['jam_selesai'] !== '' && $d['jam_selesai'] <= $d['jam_mulai']) {
        $errors[] = 'Jam selesai harus lebih besar dari jam mulai.';
    }
    if ($d['kapasitas'] !== '' && (!ctype_digit((string) $d['kapasitas']) || (int) $d['kapasitas'] < 1 || (int) $d['kapasitas'] > 9999)) {
        $errors[] = 'Kapasitas harus berupa angka 1-9999.';
    }

    return $errors;
}
