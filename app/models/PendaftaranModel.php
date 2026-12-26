<?php
/**
 * Model pendaftaran (jalur online dan langsung).
 */

function pendaftaran_list(array $f, int $limit = 10, int $offset = 0): array
{
    $where = [];
    $params = [];

    if (!empty($f['status']) && in_array($f['status'], ['menunggu_pembayaran', 'terverifikasi', 'dibatalkan'], true)) {
        $where[] = 'p.status = :status';
        $params[':status'] = $f['status'];
    }
    if (!empty($f['jalur']) && in_array($f['jalur'], ['online', 'langsung'], true)) {
        $where[] = 'p.jalur = :jalur';
        $params[':jalur'] = $f['jalur'];
    }
    if (!empty($f['id_periode'])) {
        $where[] = 'p.id_periode = :periode';
        $params[':periode'] = (int) $f['id_periode'];
    }
    if (!empty($f['q'])) {
        $where[] = '(p.nama_calon LIKE :q1 OR p.no_pendaftaran LIKE :q2 OR p.no_hp_wali LIKE :q3 OR p.kode_siswa_input LIKE :q4)';
        $params[':q1'] = '%' . $f['q'] . '%';
        $params[':q2'] = '%' . $f['q'] . '%';
        $params[':q3'] = '%' . $f['q'] . '%';
        $params[':q4'] = '%' . $f['q'] . '%';
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = db()->prepare("SELECT COUNT(*) FROM pendaftaran p $whereSql");
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();

    $stmt = db()->prepare(
        "SELECT p.*, per.tahun_ajaran, per.semester, s.kode_siswa,
                (SELECT b.no_kuitansi FROM pembayaran b
                 WHERE b.id_pendaftaran = p.id_pendaftaran AND b.jenis = 'pendaftaran'
                 ORDER BY b.id_pembayaran DESC LIMIT 1) AS no_kuitansi
         FROM pendaftaran p
         JOIN periode per ON per.id_periode = p.id_periode
         LEFT JOIN siswa s ON s.id_siswa = p.id_siswa
         $whereSql
         ORDER BY p.tanggal_daftar DESC, p.id_pendaftaran DESC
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

function pendaftaran_menunggu_count(): int
{
    return (int) db()->query(
        "SELECT COUNT(*) FROM pendaftaran WHERE status = 'menunggu_pembayaran'"
    )->fetchColumn();
}

/**
 * Pendaftaran terbaru yang menunggu verifikasi (untuk notifikasi realtime admin).
 *
 * @return array<int, array<string, mixed>>
 */
function pendaftaran_menunggu_terbaru(int $limit = 10): array
{
    $limit = max(1, min(50, $limit));
    $stmt = db()->query(
        "SELECT p.id_pendaftaran, p.no_pendaftaran, p.nama_calon, p.kategori, p.jalur,
                p.tanggal_daftar, p.biaya, p.paket, p.jenis_kelas, p.tarif,
                g.nama_program,
                (SELECT GROUP_CONCAT(g2.nama_program ORDER BY g2.nama_program SEPARATOR ', ')
                 FROM pendaftaran_program pp
                 JOIN program g2 ON g2.id_program = pp.id_program
                 WHERE pp.id_pendaftaran = p.id_pendaftaran) AS program_list
         FROM pendaftaran p
         LEFT JOIN program g ON g.id_program = p.id_program
         WHERE p.status = 'menunggu_pembayaran'
         ORDER BY p.tanggal_daftar DESC, p.id_pendaftaran DESC
         LIMIT $limit"
    );
    return $stmt->fetchAll();
}

function pendaftaran_by_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT p.*, per.tahun_ajaran, per.semester, s.kode_siswa, s.status AS status_siswa,
                adm.nama AS admin_verifikasi, g.nama_program
         FROM pendaftaran p
         JOIN periode per ON per.id_periode = p.id_periode
         LEFT JOIN siswa s ON s.id_siswa = p.id_siswa
         LEFT JOIN admin adm ON adm.id_admin = p.id_admin_verifikasi
         LEFT JOIN program g ON g.id_program = p.id_program
         WHERE p.id_pendaftaran = :id'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function pendaftaran_by_no(string $no): ?array
{
    $stmt = db()->prepare(
        'SELECT p.*, per.tahun_ajaran, per.semester, s.kode_siswa, g.nama_program
         FROM pendaftaran p
         JOIN periode per ON per.id_periode = p.id_periode
         LEFT JOIN siswa s ON s.id_siswa = p.id_siswa
         LEFT JOIN program g ON g.id_program = p.id_program
         WHERE p.no_pendaftaran = :no LIMIT 1'
    );
    $stmt->execute([':no' => $no]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function pendaftaran_pembayaran(int $idPendaftaran): array
{
    $stmt = db()->prepare(
        "SELECT b.*, a.nama AS admin_nama
         FROM pembayaran b
         LEFT JOIN admin a ON a.id_admin = b.id_admin
         WHERE b.id_pendaftaran = :id AND b.jenis = 'pendaftaran'
         ORDER BY b.id_pembayaran DESC"
    );
    $stmt->execute([':id' => $idPendaftaran]);
    return $stmt->fetchAll();
}

function pendaftaran_biaya(string $kategori): float
{
    $kunci = $kategori === 'lama' ? 'biaya_pendaftaran_lama' : 'biaya_pendaftaran_baru';
    return (float) pengaturan_get($kunci, '0');
}

/**
 * Normalisasi pilihan program dari data pendaftaran.
 * Mendukung pilihan tunggal (id_program) maupun banyak program (programs[]).
 *
 * @return array<int, array{id_program:int, jenis_kelas:string, paket:string, tarif:float}>
 */
function pendaftaran_programs_dari_data(array $d): array
{
    $hasil = [];
    $items = $d['programs'] ?? null;

    if (is_array($items)) {
        foreach ($items as $it) {
            $id = (int) ($it['id_program'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $hasil[$id] = [
                'id_program'  => $id,
                'jenis_kelas' => (string) ($it['jenis_kelas'] ?? ($d['jenis_kelas'] ?? '')),
                'paket'       => (string) ($it['paket'] ?? ($d['paket'] ?? '')),
                'tarif'       => (float) ($it['tarif'] ?? ($d['tarif'] ?? 0)),
            ];
        }
    }

    if (!$hasil && !empty($d['id_program']) && !is_array($d['id_program'])) {
        $id = (int) $d['id_program'];
        $hasil[$id] = [
            'id_program'  => $id,
            'jenis_kelas' => (string) ($d['jenis_kelas'] ?? ''),
            'paket'       => (string) ($d['paket'] ?? ''),
            'tarif'       => (float) ($d['tarif'] ?? 0),
        ];
    }

    return array_values($hasil);
}

/**
 * Validasi pilihan program/jenis kelas/paket pendaftaran (siswa baru maupun lama).
 * Program boleh lebih dari satu; tarif selalu diambil dari tabel tarif.
 *
 * @return array{0:string[], 1:?array{id_program:int, jenis_kelas:string, paket:string, tarif:float, programs:array<int, array{id_program:int, jenis_kelas:string, paket:string, tarif:float}>}}
 */
function pendaftaran_validasi_paket(array $d): array
{
    $errors = [];
    $ids = $d['id_program'] ?? [];
    if (!is_array($ids)) {
        $ids = [$ids];
    }
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($v) => $v > 0)));
    $jenis = (string) ($d['jenis_kelas'] ?? '');
    $paket = (string) ($d['paket'] ?? '');

    if (!$ids) {
        $errors[] = 'Program belajar wajib dipilih (boleh lebih dari satu).';
    } else {
        foreach ($ids as $idProgram) {
            $program = program_by_id($idProgram);
            if ($program === null || (int) $program['aktif'] !== 1) {
                $errors[] = 'Ada program belajar yang dipilih tidak tersedia atau sudah nonaktif.';
                break;
            }
        }
    }
    if (!in_array($jenis, ['reguler', 'privat'], true)) {
        $errors[] = 'Jenis kelas (reguler/privat) wajib dipilih.';
    }
    if (!in_array($paket, ['semester', 'harian'], true)) {
        $errors[] = 'Paket belajar (semester/harian) wajib dipilih.';
    }

    $tarif = null;
    if (!$errors) {
        $tarif = tarif_get($jenis, $paket);
        if ($tarif === null) {
            $errors[] = 'Tarif untuk jenis kelas dan paket yang dipilih belum tersedia. Silakan hubungi admin.';
        }
    }

    if ($errors) {
        return [$errors, null];
    }

    $programs = [];
    foreach ($ids as $idProgram) {
        $programs[] = [
            'id_program'  => $idProgram,
            'jenis_kelas' => $jenis,
            'paket'       => $paket,
            'tarif'       => (float) $tarif['harga'],
        ];
    }

    return [[], [
        'id_program'  => $programs[0]['id_program'],
        'jenis_kelas' => $jenis,
        'paket'       => $paket,
        'tarif'       => (float) $tarif['harga'],
        'programs'    => $programs,
    ]];
}

/**
 * Daftar program yang dipilih pada sebuah pendaftaran.
 *
 * @return array<int, array<string, mixed>>
 */
function pendaftaran_program_list(int $idPendaftaran): array
{
    if ($idPendaftaran <= 0) {
        return [];
    }
    $stmt = db()->prepare(
        'SELECT pp.*, g.nama_program
         FROM pendaftaran_program pp
         JOIN program g ON g.id_program = pp.id_program
         WHERE pp.id_pendaftaran = :id
         ORDER BY g.nama_program'
    );
    $stmt->execute([':id' => $idPendaftaran]);
    return $stmt->fetchAll();
}

/**
 * Menyimpan baris pilihan program pendaftaran (dipanggil di dalam transaksi).
 */
function pendaftaran_insert_program(PDO $pdo, int $idPendaftaran, array $programs): void
{
    if ($idPendaftaran <= 0 || !$programs) {
        return;
    }
    $stmt = $pdo->prepare(
        'INSERT INTO pendaftaran_program (id_pendaftaran, id_program, jenis_kelas, paket, tarif)
         VALUES (:id, :program, :jenis, :paket, :tarif)'
    );
    foreach ($programs as $it) {
        $idProgram = (int) ($it['id_program'] ?? 0);
        if ($idProgram <= 0) {
            continue;
        }
        $stmt->execute([
            ':id'      => $idPendaftaran,
            ':program' => $idProgram,
            ':jenis'   => (string) ($it['jenis_kelas'] ?? ''),
            ':paket'   => (string) ($it['paket'] ?? ''),
            ':tarif'   => (float) ($it['tarif'] ?? 0),
        ]);
    }
}

/**
 * Biaya paket yang dibayar di muka saat pendaftaran.
 * Pilihan lebih dari satu program tidak menambah biaya paket: paket semester
 * dibayar sekali sebesar tarif (berlaku untuk semua program terpilih),
 * sedangkan paket harian dibayar per pertemuan.
 */
function pendaftaran_tagihan_paket(array $p): float
{
    $items = pendaftaran_program_list((int) ($p['id_pendaftaran'] ?? 0));
    if ($items) {
        foreach ($items as $it) {
            if (($it['paket'] ?? '') === 'semester') {
                return (float) ($it['tarif'] ?? 0);
            }
        }
        return 0.0;
    }

    return ($p['paket'] ?? '') === 'semester' ? (float) ($p['tarif'] ?? 0) : 0.0;
}

/**
 * Total yang harus dibayar saat pendaftaran (pendaftaran + paket semester).
 */
function pendaftaran_total_awal(array $p): float
{
    return (float) ($p['biaya'] ?? 0) + pendaftaran_tagihan_paket($p);
}

/**
 * Daftar riwayat program yang tertaut pada pendaftaran
 * (berdasarkan siswa + periode + seluruh program yang dipilih).
 *
 * @return array<int, array<string, mixed>>
 */
function pendaftaran_riwayat_list(array $p): array
{
    if (empty($p['id_siswa'])) {
        return [];
    }

    $programs = pendaftaran_program_list((int) ($p['id_pendaftaran'] ?? 0));
    $ids = [];
    foreach ($programs as $it) {
        $ids[] = (int) $it['id_program'];
    }
    if (!$ids && !empty($p['id_program'])) {
        $ids[] = (int) $p['id_program'];
    }
    if (!$ids) {
        return [];
    }
    $ids = array_values(array_unique($ids));

    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        "SELECT rp.*, g.nama_program
         FROM riwayat_program rp
         JOIN program g ON g.id_program = rp.id_program
         WHERE rp.id_siswa = ? AND rp.id_periode = ? AND rp.id_program IN ($in)
         ORDER BY g.nama_program"
    );
    $stmt->execute(array_merge([(int) $p['id_siswa'], (int) $p['id_periode']], $ids));
    return $stmt->fetchAll();
}

/**
 * Riwayat program pertama yang tertaut pada pendaftaran (kompatibilitas).
 */
function pendaftaran_riwayat(array $p): ?array
{
    $list = pendaftaran_riwayat_list($p);
    return $list[0] ?? null;
}

/**
 * Membuat riwayat_program dari pilihan paket pendaftaran (dipanggil di dalam transaksi).
 * Bila riwayat untuk siswa + periode + program sudah ada, tidak membuat duplikat.
 *
 * @return array{id_riwayat:int, dibuat:bool, tarif:float}
 */
function pendaftaran_insert_riwayat(PDO $pdo, array $p, int $idSiswa, int $idAdmin, string $tanggalMulai): array
{
    if (empty($p['id_program']) || empty($p['jenis_kelas']) || empty($p['paket'])) {
        return ['id_riwayat' => 0, 'dibuat' => false, 'tarif' => 0.0];
    }

    $cek = $pdo->prepare(
        'SELECT id_riwayat, tarif FROM riwayat_program
         WHERE id_siswa = :siswa AND id_periode = :periode AND id_program = :program LIMIT 1'
    );
    $cek->execute([
        ':siswa'   => $idSiswa,
        ':periode' => (int) $p['id_periode'],
        ':program' => (int) $p['id_program'],
    ]);
    $ada = $cek->fetch();
    if ($ada !== false && $ada !== null) {
        return ['id_riwayat' => (int) $ada['id_riwayat'], 'dibuat' => false, 'tarif' => (float) $ada['tarif']];
    }

    $catatan = (isset($p['catatan_otomatis']) && $p['catatan_otomatis'] !== '')
        ? (string) $p['catatan_otomatis']
        : 'Dibuat otomatis dari pendaftaran ' . ($p['no_pendaftaran'] ?? '');

    $ins = $pdo->prepare(
        'INSERT INTO riwayat_program
         (id_siswa, id_periode, id_program, id_kelas, jenis_kelas, paket, tarif,
          tanggal_mulai, status, catatan, id_admin)
         VALUES (:siswa, :periode, :program, NULL, :jenis, :paket, :tarif,
                 :mulai, \'aktif\', :catatan, :admin)'
    );
    $ins->execute([
        ':siswa'   => $idSiswa,
        ':periode' => (int) $p['id_periode'],
        ':program' => (int) $p['id_program'],
        ':jenis'   => $p['jenis_kelas'],
        ':paket'   => $p['paket'],
        ':tarif'   => (float) $p['tarif'],
        ':mulai'   => $tanggalMulai !== '' ? $tanggalMulai : null,
        ':catatan' => $catatan,
        ':admin'   => $idAdmin,
    ]);

    return ['id_riwayat' => (int) $pdo->lastInsertId(), 'dibuat' => true, 'tarif' => (float) $p['tarif']];
}

/**
 * Apakah riwayat program sudah memiliki pembayaran program terverifikasi?
 */
function pendaftaran_riwayat_ada_pembayaran(PDO $pdo, int $idRiwayat): bool
{
    if ($idRiwayat <= 0) {
        return false;
    }
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM pembayaran
         WHERE id_riwayat = :id AND jenis = 'program' AND status = 'terverifikasi'"
    );
    $stmt->execute([':id' => $idRiwayat]);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Menyimpan baris pembayaran program (dipanggil di dalam transaksi).
 */
function pendaftaran_insert_pembayaran_program(PDO $pdo, int $idRiwayat, float $jumlah, string $metode, string $tanggalBayar, int $idAdmin, ?string $keterangan): string
{
    $noKuitansi = generate_nomor('kuitansi', prefix_nomor_kuitansi($tanggalBayar));
    $stmt = $pdo->prepare(
        "INSERT INTO pembayaran
         (no_kuitansi, jenis, id_pendaftaran, id_riwayat, tanggal_bayar, tanggal_pertemuan,
          jumlah, metode, status, keterangan, id_admin)
         VALUES (:no, 'program', NULL, :id_riwayat, :tgl, NULL,
                 :jumlah, :metode, 'terverifikasi', :ket, :admin)"
    );
    $stmt->execute([
        ':no'         => $noKuitansi,
        ':id_riwayat' => $idRiwayat,
        ':tgl'        => $tanggalBayar,
        ':jumlah'     => $jumlah,
        ':metode'     => $metode,
        ':ket'        => $keterangan !== null && $keterangan !== '' ? $keterangan : null,
        ':admin'      => $idAdmin,
    ]);
    return $noKuitansi;
}

/**
 * Membuat riwayat program beserta pembayaran paket untuk sebuah pendaftaran.
 *
 * Pilihan lebih dari satu program tidak menambah biaya paket:
 * - Paket semester: tarif paket dibayar sekali (satu pembayaran program pada
 *   program utama). Program tambahan yang baru dibuat dicatat dengan tarif 0
 *   dan catatan "termasuk paket semester" sehingga tidak menimbulkan tagihan baru.
 * - Paket harian: setiap program dibuatkan riwayat dengan tarif per pertemuan,
 *   tanpa pembayaran di muka.
 *
 * @param array<int, array<string, mixed>> $programs
 * @return array{id_riwayat:int, id_riwayat_list:array<int, int>, kuitansi:array<int, string>}
 */
function pendaftaran_proses_program(PDO $pdo, array $p, array $programs, int $idSiswa, int $idAdmin, string $metode, string $tanggalBayar): array
{
    if (!$programs) {
        return ['id_riwayat' => 0, 'id_riwayat_list' => [], 'kuitansi' => []];
    }

    $idUtama = (int) ($p['id_program'] ?? 0);
    if ($idUtama <= 0) {
        $idUtama = (int) ($programs[0]['id_program'] ?? 0);
    }
    // Program utama diproses lebih dulu agar pembayaran paket semester tercatat di sana.
    usort($programs, function (array $a, array $b) use ($idUtama): int {
        $ua = (int) ($a['id_program'] ?? 0) === $idUtama ? 0 : 1;
        $ub = (int) ($b['id_program'] ?? 0) === $idUtama ? 0 : 1;
        return $ua <=> $ub ?: ((int) ($a['id_program'] ?? 0) <=> (int) ($b['id_program'] ?? 0));
    });

    $noPendaftaran = (string) ($p['no_pendaftaran'] ?? '');
    $idRiwayat = 0;
    $idRiwayatList = [];
    $kuitansi = [];

    foreach ($programs as $itemProgram) {
        $paket = (string) ($itemProgram['paket'] ?? '');
        $utama = (int) ($itemProgram['id_program'] ?? 0) === $idUtama;

        $dataRiwayat = $itemProgram + $p;
        if ($paket === 'semester' && !$utama) {
            // Program tambahan tidak menambah biaya paket semester.
            $dataRiwayat['tarif'] = 0.0;
            $dataRiwayat['catatan_otomatis'] = 'Dibuat otomatis dari pendaftaran ' . $noPendaftaran
                . ' (program tambahan, termasuk paket semester tanpa biaya tambahan)';
        }

        $riwayat = pendaftaran_insert_riwayat($pdo, $dataRiwayat, $idSiswa, $idAdmin, $tanggalBayar);
        if ($idRiwayat === 0) {
            $idRiwayat = (int) $riwayat['id_riwayat'];
        }
        if ((int) $riwayat['id_riwayat'] > 0) {
            $idRiwayatList[] = (int) $riwayat['id_riwayat'];
        }

        if ($paket === 'semester' && $utama) {
            $tarifBayar = (float) ($riwayat['tarif'] ?? 0);
            if ($tarifBayar > 0
                && ($riwayat['dibuat'] || !pendaftaran_riwayat_ada_pembayaran($pdo, (int) $riwayat['id_riwayat']))) {
                $kuitansi[] = pendaftaran_insert_pembayaran_program(
                    $pdo,
                    (int) $riwayat['id_riwayat'],
                    $tarifBayar,
                    $metode,
                    $tanggalBayar,
                    $idAdmin,
                    'Pembayaran paket semester ' . $noPendaftaran
                );
            }
        }
    }

    return ['id_riwayat' => $idRiwayat, 'id_riwayat_list' => $idRiwayatList, 'kuitansi' => $kuitansi];
}

/**
 * Menggabungkan catatan lama dengan catatan baru (maks. 255 karakter).
 */
function pendaftaran_gabung_catatan(?string $lama, string $baru): ?string
{
    $baru = trim($baru);
    if ($baru === '') {
        return $lama;
    }
    $hasil = ($lama !== null && $lama !== '') ? $lama . ' | ' . $baru : $baru;
    return mb_substr($hasil, 0, 255);
}

/**
 * Menyimpan baris pembayaran pendaftaran (dipanggil di dalam transaksi).
 */
function pendaftaran_insert_pembayaran(PDO $pdo, int $idPendaftaran, float $jumlah, string $metode, string $tanggalBayar, int $idAdmin, ?string $keterangan): string
{
    $noKuitansi = generate_nomor('kuitansi', prefix_nomor_kuitansi($tanggalBayar));
    $stmt = $pdo->prepare(
        "INSERT INTO pembayaran
         (no_kuitansi, jenis, id_pendaftaran, id_riwayat, tanggal_bayar, tanggal_pertemuan,
          jumlah, metode, status, keterangan, id_admin)
         VALUES (:no, 'pendaftaran', :id_pendaftaran, NULL, :tgl, NULL,
                 :jumlah, :metode, 'terverifikasi', :ket, :admin)"
    );
    $stmt->execute([
        ':no'             => $noKuitansi,
        ':id_pendaftaran' => $idPendaftaran,
        ':tgl'            => $tanggalBayar,
        ':jumlah'         => $jumlah,
        ':metode'         => $metode,
        ':ket'            => $keterangan !== null && $keterangan !== '' ? $keterangan : null,
        ':admin'          => $idAdmin,
    ]);
    return $noKuitansi;
}

/**
 * Pendaftaran online oleh calon siswa (tanpa login).
 * Mengembalikan [id_pendaftaran, no_pendaftaran].
 */
function pendaftaran_create_online(array $d): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $no = generate_nomor('pendaftaran', prefix_nomor_pendaftaran());
        $stmt = $pdo->prepare(
            "INSERT INTO pendaftaran
             (no_pendaftaran, id_periode, jalur, kategori, id_siswa, kode_siswa_input,
              id_program, jenis_kelas, paket, tarif,
              nama_calon, jenis_kelamin, tempat_lahir, tanggal_lahir, alamat, jenjang,
              asal_sekolah, nama_wali, no_hp_wali, biaya, status, tanggal_daftar)
             VALUES (:no, :periode, 'online', :kategori, :id_siswa, :kode_input,
                     :program, :jenis_kelas, :paket, :tarif,
                     :nama, :jk, :tempat, :tgl, :alamat, :jenjang,
                     :sekolah, :wali, :hp, :biaya, 'menunggu_pembayaran', NOW())"
        );
        $stmt->execute([
            ':no'          => $no,
            ':periode'     => (int) $d['id_periode'],
            ':kategori'    => $d['kategori'],
            ':id_siswa'    => $d['id_siswa'] ?: null,
            ':kode_input'  => $d['kode_siswa_input'] ?: null,
            ':program'     => !empty($d['id_program']) ? (int) $d['id_program'] : null,
            ':jenis_kelas' => !empty($d['jenis_kelas']) ? $d['jenis_kelas'] : null,
            ':paket'       => !empty($d['paket']) ? $d['paket'] : null,
            ':tarif'       => isset($d['tarif']) ? (float) $d['tarif'] : null,
            ':nama'        => $d['nama_calon'],
            ':jk'         => $d['jenis_kelamin'],
            ':tempat'     => $d['tempat_lahir'] !== '' ? $d['tempat_lahir'] : null,
            ':tgl'        => $d['tanggal_lahir'] !== '' ? $d['tanggal_lahir'] : null,
            ':alamat'     => $d['alamat'] !== '' ? $d['alamat'] : null,
            ':jenjang'    => $d['jenjang'],
            ':sekolah'    => $d['asal_sekolah'] !== '' ? $d['asal_sekolah'] : null,
            ':wali'       => $d['nama_wali'] !== '' ? $d['nama_wali'] : null,
            ':hp'         => $d['no_hp_wali'],
            ':biaya'      => (float) $d['biaya'],
        ]);
        $id = (int) $pdo->lastInsertId();
        pendaftaran_insert_program($pdo, $id, pendaftaran_programs_dari_data($d));
        $pdo->commit();
        return [$id, $no];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Input pendaftaran langsung oleh admin: data siswa + pendaftaran + pembayaran
 * dalam satu transaksi, status langsung terverifikasi.
 *
 * @return array{id_pendaftaran:int, no_pendaftaran:string, no_kuitansi:string, no_kuitansi_program:?string, id_siswa:int, kode_siswa:string, id_riwayat:int}
 */
function pendaftaran_create_langsung(array $d, int $idAdmin): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $kodeSiswa = '';
        $idSiswa = 0;

        if ($d['kategori'] === 'lama') {
            $siswa = siswa_by_kode((string) $d['kode_siswa']);
            if ($siswa === null) {
                throw new BisnisException('Kode siswa tidak ditemukan. Periksa kembali kode siswa lama.');
            }
            if ($siswa['status'] !== 'aktif') {
                throw new BisnisException('Siswa dengan kode ' . $siswa['kode_siswa'] . ' berstatus nonaktif. Aktifkan kembali terlebih dahulu.');
            }
            $idSiswa = (int) $siswa['id_siswa'];
            $kodeSiswa = $siswa['kode_siswa'];

            // Data identitas diambil dari data induk siswa.
            $bio = siswa_ke_biodata($siswa);
            $d['nama_calon']    = $bio['nama'];
            $d['jenis_kelamin'] = $bio['jenis_kelamin'];
            $d['tempat_lahir']  = $bio['tempat_lahir'];
            $d['tanggal_lahir'] = $bio['tanggal_lahir'];
            $d['alamat']        = $bio['alamat'];
            $d['jenjang']       = $bio['jenjang'];
            $d['asal_sekolah']  = $bio['asal_sekolah'];
            $d['nama_wali']     = $bio['nama_wali'];
            // No HP wali boleh diperbarui dari form (kontak yang bisa dihubungi).
            if (($d['no_hp_wali'] ?? '') === '') {
                $d['no_hp_wali'] = $bio['no_hp_wali'];
            }
        } else {
            $kolom = biodata_ke_kolom([
                'nama'          => $d['nama_calon'],
                'jenis_kelamin' => $d['jenis_kelamin'],
                'tempat_lahir'  => $d['tempat_lahir'],
                'tanggal_lahir' => $d['tanggal_lahir'],
                'alamat'        => $d['alamat'],
                'jenjang'       => $d['jenjang'],
                'asal_sekolah'  => $d['asal_sekolah'],
                'nama_wali'     => $d['nama_wali'],
                'no_hp_wali'    => $d['no_hp_wali'],
            ]);
            $idSiswa = siswa_create($kolom);
            $kodeSiswa = (string) siswa_by_id($idSiswa)['kode_siswa'];
        }

        $no = generate_nomor('pendaftaran', prefix_nomor_pendaftaran());
        $programs = pendaftaran_programs_dari_data($d);
        $utama = $programs[0] ?? null;
        $stmt = $pdo->prepare(
            "INSERT INTO pendaftaran
             (no_pendaftaran, id_periode, jalur, kategori, id_siswa, kode_siswa_input,
              id_program, jenis_kelas, paket, tarif,
              nama_calon, jenis_kelamin, tempat_lahir, tanggal_lahir, alamat, jenjang,
              asal_sekolah, nama_wali, no_hp_wali, biaya, status, tanggal_daftar,
              id_admin_verifikasi, tanggal_verifikasi, catatan)
             VALUES (:no, :periode, 'langsung', :kategori, :id_siswa, :kode_input,
                     :program, :jenis_kelas, :paket, :tarif,
                     :nama, :jk, :tempat, :tgl, :alamat, :jenjang,
                     :sekolah, :wali, :hp, :biaya, 'terverifikasi', NOW(),
                     :admin, NOW(), :catatan)"
        );
        $stmt->execute([
            ':no'          => $no,
            ':periode'     => (int) $d['id_periode'],
            ':kategori'    => $d['kategori'],
            ':id_siswa'    => $idSiswa,
            ':kode_input'  => $d['kategori'] === 'lama' ? $kodeSiswa : null,
            ':program'     => $utama['id_program'] ?? null,
            ':jenis_kelas' => $utama['jenis_kelas'] ?? null,
            ':paket'       => $utama['paket'] ?? null,
            ':tarif'       => $utama['tarif'] ?? null,
            ':nama'        => $d['nama_calon'],
            ':jk'         => $d['jenis_kelamin'],
            ':tempat'     => $d['tempat_lahir'] !== '' ? $d['tempat_lahir'] : null,
            ':tgl'        => $d['tanggal_lahir'] !== '' ? $d['tanggal_lahir'] : null,
            ':alamat'     => $d['alamat'] !== '' ? $d['alamat'] : null,
            ':jenjang'    => $d['jenjang'],
            ':sekolah'    => $d['asal_sekolah'] !== '' ? $d['asal_sekolah'] : null,
            ':wali'       => $d['nama_wali'] !== '' ? $d['nama_wali'] : null,
            ':hp'         => $d['no_hp_wali'],
            ':biaya'      => (float) $d['biaya'],
            ':admin'      => $idAdmin,
            ':catatan'    => ($d['catatan'] ?? '') !== '' ? mb_substr((string) $d['catatan'], 0, 255) : null,
        ]);
        $idPendaftaran = (int) $pdo->lastInsertId();
        pendaftaran_insert_program($pdo, $idPendaftaran, $programs);

        $noKuitansi = pendaftaran_insert_pembayaran(
            $pdo,
            $idPendaftaran,
            (float) $d['biaya'],
            $d['metode'],
            $d['tanggal_bayar'],
            $idAdmin,
            ($d['keterangan_bayar'] ?? '') !== '' ? (string) $d['keterangan_bayar'] : 'Pembayaran pendaftaran'
        );

        $hasilProgram = pendaftaran_proses_program(
            $pdo,
            [
                'id_program'     => $utama['id_program'] ?? 0,
                'no_pendaftaran' => $no,
                'id_periode'     => (int) $d['id_periode'],
            ],
            $programs,
            $idSiswa,
            $idAdmin,
            (string) $d['metode'],
            (string) $d['tanggal_bayar']
        );

        $pdo->commit();
        return [
            'id_pendaftaran'      => $idPendaftaran,
            'no_pendaftaran'      => $no,
            'no_kuitansi'         => $noKuitansi,
            'no_kuitansi_program' => $hasilProgram['kuitansi'] ? implode(', ', $hasilProgram['kuitansi']) : null,
            'id_siswa'            => $idSiswa,
            'kode_siswa'          => $kodeSiswa,
            'id_riwayat'          => $hasilProgram['id_riwayat'],
            'id_riwayat_list'     => $hasilProgram['id_riwayat_list'],
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Verifikasi pendaftaran online:
 * - siswa baru : buat data siswa + kode otomatis
 * - bila memilih paket: buat riwayat_program; paket semester sekaligus
 *   mencatat pembayaran program sebesar tarif (paket harian tidak)
 * - buat baris pembayaran pendaftaran (terverifikasi)
 * - update pendaftaran menjadi terverifikasi
 * Semua dalam satu transaksi.
 *
 * @return array{no_kuitansi:string, no_kuitansi_program:?string, id_siswa:int, kode_siswa:string, id_riwayat:int}
 */
function pendaftaran_verifikasi(int $idPendaftaran, int $idAdmin, string $metode, string $tanggalBayar, string $catatan = ''): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM pendaftaran WHERE id_pendaftaran = :id FOR UPDATE');
        $stmt->execute([':id' => $idPendaftaran]);
        $p = $stmt->fetch();
        if ($p === false) {
            throw new BisnisException('Pendaftaran tidak ditemukan.');
        }
        if ($p['status'] !== 'menunggu_pembayaran') {
            throw new BisnisException('Pendaftaran ini sudah diproses sebelumnya (status saat ini: '
                . str_replace('_', ' ', $p['status']) . ').');
        }

        $idSiswa = (int) ($p['id_siswa'] ?? 0);
        $kodeSiswa = '';

        if ($p['kategori'] === 'baru') {
            if ($idSiswa > 0) {
                $siswa = siswa_by_id($idSiswa);
                if ($siswa === null) {
                    throw new BisnisException('Data siswa terkait tidak ditemukan.');
                }
                $kodeSiswa = $siswa['kode_siswa'];
            } else {
                $idSiswa = siswa_create([
                    'nama_lengkap'  => $p['nama_calon'],
                    'jenis_kelamin' => $p['jenis_kelamin'],
                    'tempat_lahir'  => (string) ($p['tempat_lahir'] ?? ''),
                    'tanggal_lahir' => (string) ($p['tanggal_lahir'] ?? ''),
                    'alamat'        => (string) ($p['alamat'] ?? ''),
                    'jenjang'       => $p['jenjang'],
                    'asal_sekolah'  => (string) ($p['asal_sekolah'] ?? ''),
                    'nama_wali'     => (string) ($p['nama_wali'] ?? ''),
                    'no_hp_wali'    => (string) ($p['no_hp_wali'] ?? ''),
                ]);
                $kodeSiswa = (string) siswa_by_id($idSiswa)['kode_siswa'];
            }
        } else {
            // Siswa lama: id_siswa sudah terisi saat mendaftar; fallback cari lewat kode.
            if ($idSiswa <= 0 && !empty($p['kode_siswa_input'])) {
                $siswa = siswa_by_kode((string) $p['kode_siswa_input']);
                if ($siswa !== null) {
                    $idSiswa = (int) $siswa['id_siswa'];
                }
            }
            if ($idSiswa <= 0) {
                throw new BisnisException('Data siswa lama untuk pendaftaran ini tidak ditemukan.');
            }
            $siswa = siswa_by_id($idSiswa);
            if ($siswa === null) {
                throw new BisnisException('Data siswa lama untuk pendaftaran ini tidak ditemukan.');
            }
            $kodeSiswa = $siswa['kode_siswa'];
        }

        // Buat program siswa sesuai pilihan paket saat mendaftar (siswa baru maupun lama).
        $programs = pendaftaran_program_list($idPendaftaran);
        if (!$programs && !empty($p['id_program'])) {
            $programs = [[
                'id_program'  => (int) $p['id_program'],
                'jenis_kelas' => (string) ($p['jenis_kelas'] ?? ''),
                'paket'       => (string) ($p['paket'] ?? ''),
                'tarif'       => (float) ($p['tarif'] ?? 0),
            ]];
        }

        $hasilProgram = pendaftaran_proses_program(
            $pdo,
            $p,
            $programs,
            $idSiswa,
            $idAdmin,
            $metode,
            $tanggalBayar
        );

        $noKuitansi = pendaftaran_insert_pembayaran(
            $pdo,
            $idPendaftaran,
            (float) $p['biaya'],
            $metode,
            $tanggalBayar,
            $idAdmin,
            'Pembayaran biaya pendaftaran ' . $p['no_pendaftaran']
        );

        $upd = $pdo->prepare(
            "UPDATE pendaftaran
             SET id_siswa = :id_siswa, status = 'terverifikasi',
                 id_admin_verifikasi = :admin, tanggal_verifikasi = NOW(), catatan = :catatan
             WHERE id_pendaftaran = :id"
        );
        $upd->execute([
            ':id_siswa' => $idSiswa,
            ':admin'    => $idAdmin,
            ':catatan'  => pendaftaran_gabung_catatan($p['catatan'] ?? null, $catatan),
            ':id'       => $idPendaftaran,
        ]);

        $pdo->commit();
        return [
            'no_kuitansi'         => $noKuitansi,
            'no_kuitansi_program' => $hasilProgram['kuitansi'] ? implode(', ', $hasilProgram['kuitansi']) : null,
            'id_siswa'            => $idSiswa,
            'kode_siswa'          => $kodeSiswa,
            'id_riwayat'          => $hasilProgram['id_riwayat'],
            'id_riwayat_list'     => $hasilProgram['id_riwayat_list'],
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Membatalkan pendaftaran yang masih menunggu pembayaran.
 */
function pendaftaran_batalkan(int $idPendaftaran, int $idAdmin, string $alasan = ''): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM pendaftaran WHERE id_pendaftaran = :id FOR UPDATE');
        $stmt->execute([':id' => $idPendaftaran]);
        $p = $stmt->fetch();
        if ($p === false) {
            throw new BisnisException('Pendaftaran tidak ditemukan.');
        }
        if ($p['status'] !== 'menunggu_pembayaran') {
            throw new BisnisException('Hanya pendaftaran berstatus menunggu pembayaran yang dapat dibatalkan.');
        }

        $catatan = trim($alasan) !== '' ? 'Dibatalkan: ' . trim($alasan) : 'Dibatalkan oleh admin';
        $upd = $pdo->prepare(
            "UPDATE pendaftaran SET status = 'dibatalkan', catatan = :catatan WHERE id_pendaftaran = :id"
        );
        $upd->execute([
            ':catatan' => pendaftaran_gabung_catatan($p['catatan'] ?? null, $catatan),
            ':id'      => $idPendaftaran,
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
