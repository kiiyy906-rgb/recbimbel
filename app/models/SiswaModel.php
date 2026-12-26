<?php
/**
 * Model siswa (data induk).
 */

function siswa_list(string $q = '', string $status = '', int $limit = 10, int $offset = 0): array
{
    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = '(s.nama_lengkap LIKE :q1 OR s.kode_siswa LIKE :q2 OR s.no_hp_wali LIKE :q3)';
        $params[':q1'] = '%' . $q . '%';
        $params[':q2'] = '%' . $q . '%';
        $params[':q3'] = '%' . $q . '%';
    }
    if (in_array($status, ['aktif', 'nonaktif'], true)) {
        $where[] = 's.status = :status';
        $params[':status'] = $status;
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = db()->prepare("SELECT COUNT(*) FROM siswa s $whereSql");
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();

    $stmt = db()->prepare(
        "SELECT s.*,
                (SELECT COUNT(*) FROM riwayat_program rp WHERE rp.id_siswa = s.id_siswa) AS jumlah_program
         FROM siswa s
         $whereSql
         ORDER BY s.nama_lengkap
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

function siswa_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM siswa WHERE id_siswa = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function siswa_by_kode(string $kode): ?array
{
    $stmt = db()->prepare('SELECT * FROM siswa WHERE kode_siswa = :kode LIMIT 1');
    $stmt->execute([':kode' => $kode]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function siswa_prefix_kode(): string
{
    return 'REC' . date('Y');
}

/**
 * Membuat siswa baru dengan kode otomatis REC + tahun + 4 digit urut.
 * $d memakai nama kolom tabel siswa.
 */
function siswa_create(array $d): int
{
    $kode = generate_nomor('siswa', siswa_prefix_kode());
    $stmt = db()->prepare(
        'INSERT INTO siswa
         (kode_siswa, nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir, alamat,
          jenjang, asal_sekolah, nama_wali, no_hp_wali, status)
         VALUES (:kode, :nama, :jk, :tempat, :tgl, :alamat, :jenjang, :sekolah, :wali, :hp, :status)'
    );
    $stmt->execute([
        ':kode'    => $kode,
        ':nama'    => $d['nama_lengkap'],
        ':jk'      => $d['jenis_kelamin'],
        ':tempat'  => ($d['tempat_lahir'] ?? '') !== '' ? $d['tempat_lahir'] : null,
        ':tgl'     => ($d['tanggal_lahir'] ?? '') !== '' ? $d['tanggal_lahir'] : null,
        ':alamat'  => ($d['alamat'] ?? '') !== '' ? $d['alamat'] : null,
        ':jenjang' => $d['jenjang'],
        ':sekolah' => ($d['asal_sekolah'] ?? '') !== '' ? $d['asal_sekolah'] : null,
        ':wali'    => ($d['nama_wali'] ?? '') !== '' ? $d['nama_wali'] : null,
        ':hp'      => ($d['no_hp_wali'] ?? '') !== '' ? $d['no_hp_wali'] : null,
        ':status'  => 'aktif',
    ]);
    return (int) db()->lastInsertId();
}

function siswa_update(int $id, array $d): void
{
    $stmt = db()->prepare(
        'UPDATE siswa
         SET nama_lengkap = :nama, jenis_kelamin = :jk, tempat_lahir = :tempat,
             tanggal_lahir = :tgl, alamat = :alamat, jenjang = :jenjang,
             asal_sekolah = :sekolah, nama_wali = :wali, no_hp_wali = :hp
         WHERE id_siswa = :id'
    );
    $stmt->execute([
        ':nama'    => $d['nama_lengkap'],
        ':jk'      => $d['jenis_kelamin'],
        ':tempat'  => ($d['tempat_lahir'] ?? '') !== '' ? $d['tempat_lahir'] : null,
        ':tgl'     => ($d['tanggal_lahir'] ?? '') !== '' ? $d['tanggal_lahir'] : null,
        ':alamat'  => ($d['alamat'] ?? '') !== '' ? $d['alamat'] : null,
        ':jenjang' => $d['jenjang'],
        ':sekolah' => ($d['asal_sekolah'] ?? '') !== '' ? $d['asal_sekolah'] : null,
        ':wali'    => ($d['nama_wali'] ?? '') !== '' ? $d['nama_wali'] : null,
        ':hp'      => ($d['no_hp_wali'] ?? '') !== '' ? $d['no_hp_wali'] : null,
        ':id'      => $id,
    ]);
}

function siswa_set_status(int $id, string $status): void
{
    if (!in_array($status, ['aktif', 'nonaktif'], true)) {
        throw new InvalidArgumentException('Status siswa tidak dikenal.');
    }
    $stmt = db()->prepare('UPDATE siswa SET status = :s WHERE id_siswa = :id');
    $stmt->execute([':s' => $status, ':id' => $id]);
}

// ---------------------------------------------------------------------
// Validasi biodata (dipakai siswa CRUD & pendaftaran siswa baru)
// ---------------------------------------------------------------------

/**
 * @param array $d kunci: nama, jenis_kelamin, tempat_lahir, tanggal_lahir,
 *                 alamat, jenjang, asal_sekolah, nama_wali, no_hp_wali
 * @param bool $ketat true = semua field wajib (form pendaftaran siswa baru)
 */
function validasi_biodata(array $d, bool $ketat = false): array
{
    $errors = [];

    $nama = (string) ($d['nama'] ?? '');
    if ($nama === '' || mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
        $errors[] = 'Nama wajib diisi (2-100 karakter).';
    }
    if (!in_array($d['jenis_kelamin'] ?? '', ['L', 'P'], true)) {
        $errors[] = 'Jenis kelamin wajib dipilih (Laki-laki atau Perempuan).';
    }

    $tempat = (string) ($d['tempat_lahir'] ?? '');
    if ($ketat && $tempat === '') {
        $errors[] = 'Tempat lahir wajib diisi.';
    }
    if (mb_strlen($tempat) > 60) {
        $errors[] = 'Tempat lahir maksimal 60 karakter.';
    }

    $tgl = (string) ($d['tanggal_lahir'] ?? '');
    if ($ketat && $tgl === '') {
        $errors[] = 'Tanggal lahir wajib diisi.';
    }
    if ($tgl !== '') {
        if (!valid_date($tgl)) {
            $errors[] = 'Tanggal lahir tidak valid.';
        } elseif ($tgl > date('Y-m-d')) {
            $errors[] = 'Tanggal lahir tidak boleh melewati tanggal hari ini.';
        } elseif ($tgl < '1950-01-01') {
            $errors[] = 'Tanggal lahir tidak wajar.';
        }
    }

    $alamat = (string) ($d['alamat'] ?? '');
    if ($ketat && $alamat === '') {
        $errors[] = 'Alamat wajib diisi.';
    }
    if (mb_strlen($alamat) > 255) {
        $errors[] = 'Alamat maksimal 255 karakter.';
    }

    if (!in_array($d['jenjang'] ?? '', opsi_jenjang(), true)) {
        $errors[] = 'Jenjang wajib dipilih.';
    }

    $sekolah = (string) ($d['asal_sekolah'] ?? '');
    if ($ketat && $sekolah === '') {
        $errors[] = 'Asal sekolah wajib diisi.';
    }
    if (mb_strlen($sekolah) > 100) {
        $errors[] = 'Asal sekolah maksimal 100 karakter.';
    }

    $wali = (string) ($d['nama_wali'] ?? '');
    if ($ketat && $wali === '') {
        $errors[] = 'Nama wali wajib diisi.';
    }
    if (mb_strlen($wali) > 100) {
        $errors[] = 'Nama wali maksimal 100 karakter.';
    }

    $hp = (string) ($d['no_hp_wali'] ?? '');
    if ($hp === '') {
        $errors[] = 'No HP wali wajib diisi.';
    } elseif (!valid_phone($hp)) {
        $errors[] = 'No HP wali tidak valid (9-15 digit angka).';
    }

    return $errors;
}

/**
 * Mengubah input form (nama) menjadi array kolom tabel siswa.
 */
function biodata_ke_kolom(array $d): array
{
    return [
        'nama_lengkap'  => (string) ($d['nama'] ?? ''),
        'jenis_kelamin' => (string) ($d['jenis_kelamin'] ?? ''),
        'tempat_lahir'  => (string) ($d['tempat_lahir'] ?? ''),
        'tanggal_lahir' => (string) ($d['tanggal_lahir'] ?? ''),
        'alamat'        => (string) ($d['alamat'] ?? ''),
        'jenjang'       => (string) ($d['jenjang'] ?? ''),
        'asal_sekolah'  => (string) ($d['asal_sekolah'] ?? ''),
        'nama_wali'     => (string) ($d['nama_wali'] ?? ''),
        'no_hp_wali'    => (string) ($d['no_hp_wali'] ?? ''),
    ];
}

/**
 * Mengubah baris tabel siswa/pendaftaran menjadi array biodata tervalidasi.
 */
function siswa_ke_biodata(array $row): array
{
    return [
        'nama'          => (string) ($row['nama_lengkap'] ?? $row['nama_calon'] ?? ''),
        'jenis_kelamin' => (string) ($row['jenis_kelamin'] ?? ''),
        'tempat_lahir'  => (string) ($row['tempat_lahir'] ?? ''),
        'tanggal_lahir' => (string) ($row['tanggal_lahir'] ?? ''),
        'alamat'        => (string) ($row['alamat'] ?? ''),
        'jenjang'       => (string) ($row['jenjang'] ?? ''),
        'asal_sekolah'  => (string) ($row['asal_sekolah'] ?? ''),
        'nama_wali'     => (string) ($row['nama_wali'] ?? ''),
        'no_hp_wali'    => (string) ($row['no_hp_wali'] ?? ''),
    ];
}

// ---------------------------------------------------------------------
// Riwayat untuk halaman detail siswa
// ---------------------------------------------------------------------

function siswa_riwayat_pendaftaran(int $idSiswa): array
{
    $stmt = db()->prepare(
        'SELECT p.*, per.tahun_ajaran, per.semester
         FROM pendaftaran p
         JOIN periode per ON per.id_periode = p.id_periode
         WHERE p.id_siswa = :id
         ORDER BY p.tanggal_daftar DESC, p.id_pendaftaran DESC'
    );
    $stmt->execute([':id' => $idSiswa]);
    return $stmt->fetchAll();
}

function siswa_riwayat_program(int $idSiswa): array
{
    $stmt = db()->prepare(
        "SELECT rp.*, per.tahun_ajaran, per.semester, g.nama_program, k.nama_kelas,
                (SELECT COALESCE(SUM(b.jumlah), 0) FROM pembayaran b
                 WHERE b.id_riwayat = rp.id_riwayat AND b.status = 'terverifikasi') AS total_dibayar,
                (SELECT COUNT(*) FROM pembayaran b
                 WHERE b.id_riwayat = rp.id_riwayat AND b.status = 'terverifikasi') AS jumlah_transaksi
         FROM riwayat_program rp
         JOIN periode per ON per.id_periode = rp.id_periode
         JOIN program g ON g.id_program = rp.id_program
         LEFT JOIN kelas k ON k.id_kelas = rp.id_kelas
         WHERE rp.id_siswa = :id
         ORDER BY per.tahun_ajaran DESC, FIELD(per.semester, 'Ganjil', 'Genap') DESC, g.nama_program"
    );
    $stmt->execute([':id' => $idSiswa]);
    return $stmt->fetchAll();
}

/**
 * Semua pembayaran milik siswa (pendaftaran + program), terbaru lebih dulu.
 */
function siswa_pembayaran(int $idSiswa): array
{
    $stmt = db()->prepare(
        "SELECT b.*, 'pendaftaran' AS sumber, p.no_pendaftaran AS referensi
         FROM pembayaran b
         JOIN pendaftaran p ON p.id_pendaftaran = b.id_pendaftaran
         WHERE b.jenis = 'pendaftaran' AND p.id_siswa = :id"
    );
    $stmt->execute([':id' => $idSiswa]);
    $bayarPendaftaran = $stmt->fetchAll();

    $stmt = db()->prepare(
        "SELECT b.*, 'program' AS sumber,
                CONCAT(g.nama_program, ' (', per.tahun_ajaran, ' ', per.semester, ')') AS referensi
         FROM pembayaran b
         JOIN riwayat_program rp ON rp.id_riwayat = b.id_riwayat
         JOIN program g ON g.id_program = rp.id_program
         JOIN periode per ON per.id_periode = rp.id_periode
         WHERE b.jenis = 'program' AND rp.id_siswa = :id"
    );
    $stmt->execute([':id' => $idSiswa]);
    $bayarProgram = $stmt->fetchAll();

    $semua = array_merge($bayarPendaftaran, $bayarProgram);
    usort($semua, function (array $a, array $b): int {
        $cmp = strcmp((string) $b['tanggal_bayar'], (string) $a['tanggal_bayar']);
        return $cmp !== 0 ? $cmp : ((int) $b['id_pembayaran'] <=> (int) $a['id_pembayaran']);
    });
    return $semua;
}
