<?php
/**
 * Model log aktivitas admin.
 */

function log_filter_base(array $f): array
{
    $where = [];
    $params = [];
    if (!empty($f['aksi'])) {
        $where[] = 'l.aksi = :aksi';
        $params[':aksi'] = $f['aksi'];
    }
    if (!empty($f['q'])) {
        $where[] = '(l.keterangan LIKE :q1 OR l.tabel LIKE :q2 OR l.ip_address LIKE :q3 OR a.nama LIKE :q4 OR a.username LIKE :q5)';
        foreach ([1, 2, 3, 4, 5] as $n) {
            $params[':q' . $n] = '%' . $f['q'] . '%';
        }
    }
    if (!empty($f['dari'])) {
        $where[] = 'DATE(l.created_at) >= :dari';
        $params[':dari'] = $f['dari'];
    }
    if (!empty($f['sampai'])) {
        $where[] = 'DATE(l.created_at) <= :sampai';
        $params[':sampai'] = $f['sampai'];
    }
    $base = 'FROM log_aktivitas l LEFT JOIN admin a ON a.id_admin = l.id_admin '
        . ($where ? 'WHERE ' . implode(' AND ', $where) : '');
    return [$base, $params];
}

function log_list(array $f, int $limit = 10, int $offset = 0): array
{
    [$base, $params] = log_filter_base($f);

    $stmt = db()->prepare('SELECT COUNT(*) ' . $base);
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();

    $stmt = db()->prepare(
        "SELECT l.*, a.nama AS admin_nama, a.username AS admin_username
         $base
         ORDER BY l.created_at DESC, l.id_log DESC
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

/**
 * Daftar aksi unik yang pernah tercatat, untuk pilihan filter.
 */
function log_aksi_list(): array
{
    return db()->query('SELECT DISTINCT aksi FROM log_aktivitas ORDER BY aksi ASC')->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Label ramah untuk kode aksi log.
 */
function log_aksi_label(string $aksi): string
{
    $map = [
        'login'                 => 'Login',
        'login_gagal'           => 'Login gagal',
        'logout'                => 'Logout',
        'verifikasi_pendaftaran'=> 'Verifikasi pendaftaran',
        'batalkan_pendaftaran'  => 'Batalkan pendaftaran',
        'pendaftaran_langsung'  => 'Pendaftaran langsung',
        'tambah_siswa'          => 'Tambah siswa',
        'ubah_siswa'            => 'Ubah siswa',
        'nonaktifkan_siswa'     => 'Nonaktifkan siswa',
        'aktifkan_siswa'        => 'Aktifkan siswa',
        'tambah_pengajar'       => 'Tambah pengajar',
        'ubah_pengajar'         => 'Ubah pengajar',
        'ubah_status_pengajar'  => 'Ubah status pengajar',
        'hapus_pengajar'        => 'Hapus pengajar',
        'tambah_program'        => 'Tambah program',
        'ubah_program'          => 'Ubah program',
        'ubah_status_program'   => 'Ubah status program',
        'hapus_program'         => 'Hapus program',
        'ubah_tarif'            => 'Ubah tarif',
        'tambah_kelas'          => 'Tambah kelas',
        'ubah_kelas'            => 'Ubah kelas',
        'ubah_status_kelas'     => 'Ubah status kelas',
        'hapus_kelas'           => 'Hapus kelas',
        'tambah_periode'        => 'Tambah periode',
        'ubah_periode'          => 'Ubah periode',
        'aktifkan_periode'      => 'Aktifkan periode',
        'hapus_periode'         => 'Hapus periode',
        'setup_admin'           => 'Setup admin pertama',
        'daftar_online'         => 'Pendaftaran online',
        'daftar_online_coba'    => 'Percobaan pendaftaran online',
        'daftar_online_spam'    => 'Honeypot terisi',
        'cek_kode'              => 'Cek kode siswa',
        'pilih_program'         => 'Pilih program siswa',
        'ubah_program_siswa'    => 'Ubah program siswa',
        'hapus_program_siswa'   => 'Hapus program siswa',
        'pembayaran_program'    => 'Pembayaran program',
        'ubah_pengaturan'       => 'Ubah pengaturan',
        'unggah_qr'             => 'Unggah QR pembayaran',
        'hapus_qr'              => 'Hapus QR pembayaran',
        'export_laporan'        => 'Export laporan',
    ];
    return $map[$aksi] ?? ucwords(str_replace('_', ' ', $aksi));
}
