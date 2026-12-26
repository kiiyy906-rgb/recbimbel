<?php
/**
 * Model laporan (pendaftaran, pembayaran, program siswa) berbasis view SQL:
 * - v_laporan_pendaftaran
 * - v_laporan_pembayaran
 * - v_laporan_riwayat_program
 */

/**
 * Menormalkan input filter laporan dari query string.
 * Periode dipilih lewat id_periode lalu diterjemahkan menjadi tahun_ajaran + semester
 * (kolom yang tersedia pada ketiga view laporan).
 *
 * @return array{id_periode:int, tahun_ajaran:string, semester:string, dari:string, sampai:string, id_program:int, nama_program:string, status:string, peringatan:array}
 */
function laporan_filter(array $in): array
{
    $out = [
        'id_periode'   => 0,
        'tahun_ajaran' => '',
        'semester'     => '',
        'dari'         => '',
        'sampai'       => '',
        'id_program'   => 0,
        'nama_program' => '',
        'status'       => '',
        'peringatan'   => [],
    ];

    $idPeriode = (int) ($in['id_periode'] ?? 0);
    if ($idPeriode > 0) {
        $p = periode_by_id($idPeriode);
        if ($p !== null) {
            $out['id_periode']   = $idPeriode;
            $out['tahun_ajaran'] = (string) $p['tahun_ajaran'];
            $out['semester']     = (string) $p['semester'];
        }
    }

    $dari = trim((string) ($in['dari'] ?? ''));
    $sampai = trim((string) ($in['sampai'] ?? ''));
    if ($dari !== '' && !valid_date($dari)) {
        $out['peringatan'][] = 'Tanggal awal tidak valid dan diabaikan (format yang benar: YYYY-MM-DD).';
        $dari = '';
    }
    if ($sampai !== '' && !valid_date($sampai)) {
        $out['peringatan'][] = 'Tanggal akhir tidak valid dan diabaikan (format yang benar: YYYY-MM-DD).';
        $sampai = '';
    }
    if ($dari !== '' && $sampai !== '' && $dari > $sampai) {
        $out['peringatan'][] = 'Tanggal awal melebihi tanggal akhir, sehingga rentang tanggal diabaikan.';
        $dari = '';
        $sampai = '';
    }
    $out['dari'] = $dari;
    $out['sampai'] = $sampai;

    $idProgram = (int) ($in['id_program'] ?? 0);
    if ($idProgram > 0) {
        $prog = program_by_id($idProgram);
        if ($prog !== null) {
            $out['id_program']   = $idProgram;
            $out['nama_program'] = (string) $prog['nama_program'];
        }
    }

    $status = (string) ($in['status'] ?? '');
    if (in_array($status, ['aktif', 'selesai', 'pindah', 'berhenti'], true)) {
        $out['status'] = $status;
    }

    return $out;
}

/**
 * Ringkasan filter dalam bentuk teks untuk header cetak.
 */
function laporan_deskripsi_filter(array $f, bool $denganTanggal = true): string
{
    $bagian = [];
    $bagian[] = $f['id_periode'] > 0
        ? 'Periode ' . $f['tahun_ajaran'] . ' - ' . $f['semester']
        : 'Semua periode';

    if ($denganTanggal) {
        if ($f['dari'] !== '' && $f['sampai'] !== '') {
            $bagian[] = 'Tanggal ' . tanggal_id($f['dari']) . ' s.d. ' . tanggal_id($f['sampai']);
        } elseif ($f['dari'] !== '') {
            $bagian[] = 'Sejak ' . tanggal_id($f['dari']);
        } elseif ($f['sampai'] !== '') {
            $bagian[] = 'Sampai ' . tanggal_id($f['sampai']);
        } else {
            $bagian[] = 'Semua tanggal';
        }
    }

    if ($f['id_program'] > 0) {
        $bagian[] = 'Program ' . $f['nama_program'];
    }
    if ($f['status'] !== '') {
        $bagian[] = 'Status ' . ucfirst($f['status']);
    }

    return implode(' | ', $bagian);
}

// =====================================================================
// LAPORAN PENDAFTARAN (v_laporan_pendaftaran)
// =====================================================================

function laporan_pendaftaran_where(array $f): array
{
    $where = [];
    $params = [];
    if ($f['id_periode'] > 0) {
        $where[] = 'v.tahun_ajaran = :ta AND v.semester = :sem';
        $params[':ta'] = $f['tahun_ajaran'];
        $params[':sem'] = $f['semester'];
    }
    if ($f['dari'] !== '') {
        $where[] = 'DATE(v.tanggal_daftar) >= :dari';
        $params[':dari'] = $f['dari'];
    }
    if ($f['sampai'] !== '') {
        $where[] = 'DATE(v.tanggal_daftar) <= :sampai';
        $params[':sampai'] = $f['sampai'];
    }
    return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
}

function laporan_pendaftaran_total(array $f): int
{
    [$where, $params] = laporan_pendaftaran_where($f);
    $stmt = db()->prepare("SELECT COUNT(*) FROM v_laporan_pendaftaran v $where");
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function laporan_pendaftaran_rows(array $f, int $limit = 0, int $offset = 0): array
{
    [$where, $params] = laporan_pendaftaran_where($f);
    $sql = "SELECT v.* FROM v_laporan_pendaftaran v $where ORDER BY v.tanggal_daftar DESC, v.id_pendaftaran DESC";
    if ($limit > 0) {
        $sql .= ' LIMIT :limit OFFSET :offset';
    }
    $stmt = db()->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    if ($limit > 0) {
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    }
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * @return array{jumlah:int, baru:int, lama:int, online:int, langsung:int, terverifikasi:int, menunggu:int, dibatalkan:int, total_biaya:float, total_biaya_terverifikasi:float}
 */
function laporan_pendaftaran_ringkasan(array $f): array
{
    [$where, $params] = laporan_pendaftaran_where($f);
    $stmt = db()->prepare(
        "SELECT COUNT(*) AS jumlah,
                COALESCE(SUM(CASE WHEN v.kategori = 'baru' THEN 1 ELSE 0 END), 0) AS baru,
                COALESCE(SUM(CASE WHEN v.kategori = 'lama' THEN 1 ELSE 0 END), 0) AS lama,
                COALESCE(SUM(CASE WHEN v.jalur = 'online' THEN 1 ELSE 0 END), 0) AS online,
                COALESCE(SUM(CASE WHEN v.jalur = 'langsung' THEN 1 ELSE 0 END), 0) AS langsung,
                COALESCE(SUM(CASE WHEN v.status = 'terverifikasi' THEN 1 ELSE 0 END), 0) AS terverifikasi,
                COALESCE(SUM(CASE WHEN v.status = 'menunggu_pembayaran' THEN 1 ELSE 0 END), 0) AS menunggu,
                COALESCE(SUM(CASE WHEN v.status = 'dibatalkan' THEN 1 ELSE 0 END), 0) AS dibatalkan,
                COALESCE(SUM(v.biaya), 0) AS total_biaya,
                COALESCE(SUM(CASE WHEN v.status = 'terverifikasi' THEN v.biaya ELSE 0 END), 0) AS total_biaya_terverifikasi
         FROM v_laporan_pendaftaran v $where"
    );
    $stmt->execute($params);
    $row = $stmt->fetch() ?: [];
    return [
        'jumlah'                    => (int) ($row['jumlah'] ?? 0),
        'baru'                      => (int) ($row['baru'] ?? 0),
        'lama'                      => (int) ($row['lama'] ?? 0),
        'online'                    => (int) ($row['online'] ?? 0),
        'langsung'                  => (int) ($row['langsung'] ?? 0),
        'terverifikasi'             => (int) ($row['terverifikasi'] ?? 0),
        'menunggu'                  => (int) ($row['menunggu'] ?? 0),
        'dibatalkan'                => (int) ($row['dibatalkan'] ?? 0),
        'total_biaya'               => (float) ($row['total_biaya'] ?? 0),
        'total_biaya_terverifikasi' => (float) ($row['total_biaya_terverifikasi'] ?? 0),
    ];
}

// =====================================================================
// LAPORAN PEMBAYARAN (v_laporan_pembayaran) - hanya terverifikasi
// =====================================================================

function laporan_pembayaran_where(array $f): array
{
    $where = ["v.status = 'terverifikasi'"];
    $params = [];
    if ($f['id_periode'] > 0) {
        $where[] = 'v.tahun_ajaran = :ta AND v.semester = :sem';
        $params[':ta'] = $f['tahun_ajaran'];
        $params[':sem'] = $f['semester'];
    }
    if ($f['dari'] !== '') {
        $where[] = 'v.tanggal_bayar >= :dari';
        $params[':dari'] = $f['dari'];
    }
    if ($f['sampai'] !== '') {
        $where[] = 'v.tanggal_bayar <= :sampai';
        $params[':sampai'] = $f['sampai'];
    }
    return ['WHERE ' . implode(' AND ', $where), $params];
}

function laporan_pembayaran_total(array $f): int
{
    [$where, $params] = laporan_pembayaran_where($f);
    $stmt = db()->prepare("SELECT COUNT(*) FROM v_laporan_pembayaran v $where");
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function laporan_pembayaran_rows(array $f, int $limit = 0, int $offset = 0): array
{
    [$where, $params] = laporan_pembayaran_where($f);
    $sql = "SELECT v.* FROM v_laporan_pembayaran v $where ORDER BY v.tanggal_bayar DESC, v.id_pembayaran DESC";
    if ($limit > 0) {
        $sql .= ' LIMIT :limit OFFSET :offset';
    }
    $stmt = db()->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    if ($limit > 0) {
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    }
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Total pembayaran terverifikasi per jenis (pendaftaran / program) dan per metode.
 *
 * @return array{jumlah:int, total:float, pendaftaran:float, program:float, jumlah_pendaftaran:int, jumlah_program:int, tunai:float, transfer:float, qris:float}
 */
function laporan_pembayaran_ringkasan(array $f): array
{
    [$where, $params] = laporan_pembayaran_where($f);
    $stmt = db()->prepare(
        "SELECT COUNT(*) AS jumlah,
                COALESCE(SUM(v.jumlah), 0) AS total,
                COALESCE(SUM(CASE WHEN v.jenis = 'pendaftaran' THEN v.jumlah ELSE 0 END), 0) AS pendaftaran,
                COALESCE(SUM(CASE WHEN v.jenis = 'program' THEN v.jumlah ELSE 0 END), 0) AS program,
                COALESCE(SUM(CASE WHEN v.jenis = 'pendaftaran' THEN 1 ELSE 0 END), 0) AS jumlah_pendaftaran,
                COALESCE(SUM(CASE WHEN v.jenis = 'program' THEN 1 ELSE 0 END), 0) AS jumlah_program,
                COALESCE(SUM(CASE WHEN v.metode = 'tunai' THEN v.jumlah ELSE 0 END), 0) AS tunai,
                COALESCE(SUM(CASE WHEN v.metode = 'transfer' THEN v.jumlah ELSE 0 END), 0) AS transfer,
                COALESCE(SUM(CASE WHEN v.metode = 'qris' THEN v.jumlah ELSE 0 END), 0) AS qris
         FROM v_laporan_pembayaran v $where"
    );
    $stmt->execute($params);
    $row = $stmt->fetch() ?: [];
    return [
        'jumlah'             => (int) ($row['jumlah'] ?? 0),
        'total'              => (float) ($row['total'] ?? 0),
        'pendaftaran'        => (float) ($row['pendaftaran'] ?? 0),
        'program'            => (float) ($row['program'] ?? 0),
        'jumlah_pendaftaran' => (int) ($row['jumlah_pendaftaran'] ?? 0),
        'jumlah_program'     => (int) ($row['jumlah_program'] ?? 0),
        'tunai'              => (float) ($row['tunai'] ?? 0),
        'transfer'           => (float) ($row['transfer'] ?? 0),
        'qris'               => (float) ($row['qris'] ?? 0),
    ];
}

// =====================================================================
// LAPORAN PROGRAM SISWA (v_laporan_riwayat_program)
// =====================================================================

function laporan_riwayat_where(array $f): array
{
    $where = [];
    $params = [];
    if ($f['id_periode'] > 0) {
        $where[] = 'v.tahun_ajaran = :ta AND v.semester = :sem';
        $params[':ta'] = $f['tahun_ajaran'];
        $params[':sem'] = $f['semester'];
    }
    if ($f['id_program'] > 0) {
        $where[] = 'v.nama_program = :prog';
        $params[':prog'] = $f['nama_program'];
    }
    if ($f['status'] !== '') {
        $where[] = 'v.status = :status';
        $params[':status'] = $f['status'];
    }
    return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
}

function laporan_riwayat_total(array $f): int
{
    [$where, $params] = laporan_riwayat_where($f);
    $stmt = db()->prepare("SELECT COUNT(*) FROM v_laporan_riwayat_program v $where");
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function laporan_riwayat_rows(array $f, int $limit = 0, int $offset = 0): array
{
    [$where, $params] = laporan_riwayat_where($f);
    $sql = "SELECT v.*,
                   (v.tarif - v.total_dibayar) AS sisa
            FROM v_laporan_riwayat_program v $where
            ORDER BY v.tahun_ajaran DESC, v.semester DESC, v.nama_lengkap ASC, v.id_riwayat DESC";
    if ($limit > 0) {
        $sql .= ' LIMIT :limit OFFSET :offset';
    }
    $stmt = db()->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    if ($limit > 0) {
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    }
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * @return array{jumlah:int, semester:int, harian:int, aktif:int, lunas:int, total_tarif:float, total_dibayar:float, tunggakan:float}
 */
function laporan_riwayat_ringkasan(array $f): array
{
    [$where, $params] = laporan_riwayat_where($f);
    $stmt = db()->prepare(
        "SELECT COUNT(*) AS jumlah,
                COALESCE(SUM(CASE WHEN v.paket = 'semester' THEN 1 ELSE 0 END), 0) AS semester,
                COALESCE(SUM(CASE WHEN v.paket = 'harian' THEN 1 ELSE 0 END), 0) AS harian,
                COALESCE(SUM(CASE WHEN v.status = 'aktif' THEN 1 ELSE 0 END), 0) AS aktif,
                COALESCE(SUM(CASE WHEN v.paket = 'semester' AND v.total_dibayar >= v.tarif THEN 1 ELSE 0 END), 0) AS lunas,
                COALESCE(SUM(v.tarif), 0) AS total_tarif,
                COALESCE(SUM(v.total_dibayar), 0) AS total_dibayar,
                COALESCE(SUM(CASE WHEN v.paket = 'semester' AND v.tarif > v.total_dibayar
                                  THEN v.tarif - v.total_dibayar ELSE 0 END), 0) AS tunggakan
         FROM v_laporan_riwayat_program v $where"
    );
    $stmt->execute($params);
    $row = $stmt->fetch() ?: [];
    return [
        'jumlah'        => (int) ($row['jumlah'] ?? 0),
        'semester'      => (int) ($row['semester'] ?? 0),
        'harian'        => (int) ($row['harian'] ?? 0),
        'aktif'         => (int) ($row['aktif'] ?? 0),
        'lunas'         => (int) ($row['lunas'] ?? 0),
        'total_tarif'   => (float) ($row['total_tarif'] ?? 0),
        'total_dibayar' => (float) ($row['total_dibayar'] ?? 0),
        'tunggakan'     => (float) ($row['tunggakan'] ?? 0),
    ];
}
