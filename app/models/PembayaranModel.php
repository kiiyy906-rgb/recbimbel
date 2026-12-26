<?php
/**
 * Model pembayaran (pendaftaran & program).
 */

/**
 * Menyusun FROM/JOIN + WHERE untuk filter daftar pembayaran.
 *
 * @return array{0:string, 1:array}
 */
function pembayaran_filter_base(array $f): array
{
    $where = [];
    $params = [];

    if (!empty($f['jenis']) && in_array($f['jenis'], ['pendaftaran', 'program'], true)) {
        $where[] = 'b.jenis = :jenis';
        $params[':jenis'] = $f['jenis'];
    }
    if (!empty($f['id_periode'])) {
        $where[] = 'COALESCE(pr.id_periode, pr2.id_periode) = :periode';
        $params[':periode'] = (int) $f['id_periode'];
    }
    if (!empty($f['q'])) {
        $where[] = '(b.no_kuitansi LIKE :q1 OR COALESCE(s.nama_lengkap, pd.nama_calon) LIKE :q2)';
        $params[':q1'] = '%' . $f['q'] . '%';
        $params[':q2'] = '%' . $f['q'] . '%';
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $base = 'FROM pembayaran b
             LEFT JOIN pendaftaran pd ON pd.id_pendaftaran = b.id_pendaftaran
             LEFT JOIN periode pr ON pr.id_periode = pd.id_periode
             LEFT JOIN riwayat_program rp ON rp.id_riwayat = b.id_riwayat
             LEFT JOIN siswa s ON s.id_siswa = rp.id_siswa
             LEFT JOIN periode pr2 ON pr2.id_periode = rp.id_periode
             LEFT JOIN program g ON g.id_program = rp.id_program
             ' . $whereSql;

    return [$base, $params];
}

function pembayaran_list(array $f, int $limit = 10, int $offset = 0): array
{
    [$base, $params] = pembayaran_filter_base($f);

    $stmt = db()->prepare('SELECT COUNT(*) ' . $base);
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();

    $stmt = db()->prepare(
        "SELECT b.*, COALESCE(s.nama_lengkap, pd.nama_calon) AS nama_siswa,
                pd.no_pendaftaran,
                COALESCE(pr.tahun_ajaran, pr2.tahun_ajaran) AS tahun_ajaran,
                COALESCE(pr.semester, pr2.semester) AS semester,
                g.nama_program, rp.id_siswa AS id_siswa_riwayat
         $base
         ORDER BY b.tanggal_bayar DESC, b.id_pembayaran DESC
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
 * Total pembayaran terverifikasi sesuai filter yang sama dengan pembayaran_list().
 *
 * @return array{total:float, pendaftaran:float, program:float, jumlah:int}
 */
function pembayaran_total_list(array $f): array
{
    [$base, $params] = pembayaran_filter_base($f);
    $stmt = db()->prepare(
        "SELECT COALESCE(SUM(CASE WHEN b.status = 'terverifikasi' THEN b.jumlah ELSE 0 END), 0) AS total_verifikasi,
                COALESCE(SUM(CASE WHEN b.status = 'terverifikasi' AND b.jenis = 'pendaftaran' THEN b.jumlah ELSE 0 END), 0) AS total_pendaftaran,
                COALESCE(SUM(CASE WHEN b.status = 'terverifikasi' AND b.jenis = 'program' THEN b.jumlah ELSE 0 END), 0) AS total_program,
                COUNT(*) AS jumlah
         $base"
    );
    $stmt->execute($params);
    $row = $stmt->fetch();
    return [
        'total'       => (float) ($row['total_verifikasi'] ?? 0),
        'pendaftaran' => (float) ($row['total_pendaftaran'] ?? 0),
        'program'     => (float) ($row['total_program'] ?? 0),
        'jumlah'      => (int) ($row['jumlah'] ?? 0),
    ];
}

function pembayaran_by_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT b.*, a.nama AS admin_nama,
                COALESCE(s.nama_lengkap, pd.nama_calon) AS nama_siswa,
                COALESCE(s.kode_siswa, ps.kode_siswa) AS kode_siswa,
                COALESCE(pr.tahun_ajaran, pr2.tahun_ajaran) AS tahun_ajaran,
                COALESCE(pr.semester, pr2.semester) AS semester,
                g.nama_program, rp.paket, rp.jenis_kelas, rp.tarif AS tarif_program,
                rp.id_periode AS id_periode_riwayat, rp.id_siswa AS id_siswa_riwayat,
                k.nama_kelas, pd.no_pendaftaran, pd.id_periode AS id_periode_pendaftaran,
                pd.kategori AS kategori_pendaftaran, pd.jenjang AS jenjang_pendaftaran,
                pd.nama_wali, pd.no_hp_wali, s.jenjang AS jenjang_siswa
         FROM pembayaran b
         LEFT JOIN admin a ON a.id_admin = b.id_admin
         LEFT JOIN pendaftaran pd ON pd.id_pendaftaran = b.id_pendaftaran
         LEFT JOIN periode pr ON pr.id_periode = pd.id_periode
         LEFT JOIN siswa ps ON ps.id_siswa = pd.id_siswa
         LEFT JOIN riwayat_program rp ON rp.id_riwayat = b.id_riwayat
         LEFT JOIN siswa s ON s.id_siswa = rp.id_siswa
         LEFT JOIN periode pr2 ON pr2.id_periode = rp.id_periode
         LEFT JOIN program g ON g.id_program = rp.id_program
         LEFT JOIN kelas k ON k.id_kelas = rp.id_kelas
         WHERE b.id_pembayaran = :id'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function pembayaran_by_riwayat(int $idRiwayat): array
{
    $stmt = db()->prepare(
        "SELECT b.*, a.nama AS admin_nama
         FROM pembayaran b
         LEFT JOIN admin a ON a.id_admin = b.id_admin
         WHERE b.id_riwayat = :id AND b.jenis = 'program'
         ORDER BY b.tanggal_bayar DESC, b.id_pembayaran DESC"
    );
    $stmt->execute([':id' => $idRiwayat]);
    return $stmt->fetchAll();
}

function pembayaran_total_riwayat(int $idRiwayat): float
{
    $stmt = db()->prepare(
        "SELECT COALESCE(SUM(jumlah), 0) FROM pembayaran
         WHERE id_riwayat = :id AND jenis = 'program' AND status = 'terverifikasi'"
    );
    $stmt->execute([':id' => $idRiwayat]);
    return (float) $stmt->fetchColumn();
}

/**
 * Total pembayaran terverifikasi untuk satu riwayat sampai dengan transaksi tertentu
 * (inklusif), diurutkan menurut tanggal_bayar lalu id_pembayaran.
 */
function pembayaran_total_riwayat_sampai(int $idRiwayat, string $tanggalBayar, int $idPembayaran): float
{
    $stmt = db()->prepare(
        "SELECT COALESCE(SUM(jumlah), 0) FROM pembayaran
         WHERE id_riwayat = :id AND jenis = 'program' AND status = 'terverifikasi'
           AND (tanggal_bayar < :tgl OR (tanggal_bayar = :tgl2 AND id_pembayaran <= :pid))"
    );
    $stmt->execute([
        ':id'   => $idRiwayat,
        ':tgl'  => $tanggalBayar,
        ':tgl2' => $tanggalBayar,
        ':pid'  => $idPembayaran,
    ]);
    return (float) $stmt->fetchColumn();
}

/**
 * Mencatat pembayaran program.
 * - Paket harian : wajib tanggal_pertemuan, satu catatan per pertemuan, jumlah = tarif.
 * - Paket semester: boleh beberapa kali pembayaran (cicilan) hingga lunas.
 *
 * @param array $d kunci: tanggal_bayar, jumlah, metode, tanggal_pertemuan, keterangan
 * @return array{id_pembayaran:int, no_kuitansi:string, total:float, tarif:float, paket:string}
 */
function pembayaran_create_program(int $idRiwayat, array $d, int $idAdmin): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM riwayat_program WHERE id_riwayat = :id FOR UPDATE');
        $stmt->execute([':id' => $idRiwayat]);
        $rp = $stmt->fetch();
        if ($rp === false) {
            throw new BisnisException('Program siswa tidak ditemukan.');
        }
        if (in_array($rp['status'], ['berhenti', 'pindah'], true)) {
            throw new BisnisException('Program siswa berstatus ' . $rp['status']
                . ', sehingga tidak dapat menerima pembayaran baru.');
        }

        $tanggalBayar = (string) ($d['tanggal_bayar'] ?? '');
        if (!valid_date($tanggalBayar)) {
            throw new BisnisException('Tanggal pembayaran tidak valid.');
        }
        if ($tanggalBayar > date('Y-m-d')) {
            throw new BisnisException('Tanggal pembayaran tidak boleh melebihi hari ini.');
        }
        if (!in_array($d['metode'] ?? '', ['tunai', 'transfer', 'qris'], true)) {
            throw new BisnisException('Metode pembayaran wajib dipilih.');
        }

        $jumlah = round((float) ($d['jumlah'] ?? 0), 2);
        $tarif = round((float) $rp['tarif'], 2);
        if ($jumlah <= 0) {
            throw new BisnisException('Jumlah pembayaran harus lebih besar dari nol.');
        }

        $totalStmt = $pdo->prepare(
            "SELECT COALESCE(SUM(jumlah), 0) FROM pembayaran
             WHERE id_riwayat = :r AND jenis = 'program' AND status = 'terverifikasi'"
        );
        $totalStmt->execute([':r' => $idRiwayat]);
        $totalLama = round((float) $totalStmt->fetchColumn(), 2);

        $tanggalPertemuan = null;
        if ($rp['paket'] === 'harian') {
            $tanggalPertemuan = (string) ($d['tanggal_pertemuan'] ?? '');
            if ($tanggalPertemuan === '' || !valid_date($tanggalPertemuan)) {
                throw new BisnisException('Tanggal pertemuan wajib diisi dengan format tanggal yang valid untuk paket harian.');
            }
            if (abs($jumlah - $tarif) > 0.009) {
                throw new BisnisException('Untuk paket harian, jumlah pembayaran harus sama dengan tarif per pertemuan ('
                    . rupiah($tarif) . ').');
            }
            $cek = $pdo->prepare(
                "SELECT COUNT(*) FROM pembayaran
                 WHERE id_riwayat = :r AND jenis = 'program' AND tanggal_pertemuan = :t"
            );
            $cek->execute([':r' => $idRiwayat, ':t' => $tanggalPertemuan]);
            if ((int) $cek->fetchColumn() > 0) {
                throw new BisnisException('Pembayaran untuk pertemuan tanggal '
                    . tanggal_id($tanggalPertemuan) . ' sudah dicatat. Satu pertemuan hanya boleh satu catatan pembayaran.');
            }
        } else {
            // Paket semester: boleh dicicil, maksimal sebesar sisa tagihan.
            $sisa = round($tarif - $totalLama, 2);
            if ($sisa <= 0.009) {
                throw new BisnisException('Program paket semester ini sudah lunas (total dibayar '
                    . rupiah($totalLama) . ' dari tarif ' . rupiah($tarif) . ').');
            }
            if ($jumlah > $sisa + 0.009) {
                throw new BisnisException('Jumlah pembayaran (' . rupiah($jumlah)
                    . ') melebihi sisa tagihan (' . rupiah($sisa) . ').');
            }
        }

        $noKuitansi = generate_nomor('kuitansi', prefix_nomor_kuitansi($tanggalBayar));
        $ins = $pdo->prepare(
            "INSERT INTO pembayaran
             (no_kuitansi, jenis, id_pendaftaran, id_riwayat, tanggal_bayar, tanggal_pertemuan,
              jumlah, metode, status, keterangan, id_admin)
             VALUES (:no, 'program', NULL, :id_riwayat, :tgl, :pertemuan,
                     :jumlah, :metode, 'terverifikasi', :ket, :admin)"
        );
        $ins->execute([
            ':no'         => $noKuitansi,
            ':id_riwayat' => $idRiwayat,
            ':tgl'        => $tanggalBayar,
            ':pertemuan'  => $tanggalPertemuan,
            ':jumlah'     => $jumlah,
            ':metode'     => $d['metode'],
            ':ket'        => ($d['keterangan'] ?? '') !== '' ? $d['keterangan'] : null,
            ':admin'      => $idAdmin,
        ]);
        $idPembayaran = (int) $pdo->lastInsertId();

        $totalStmt->execute([':r' => $idRiwayat]);
        $total = round((float) $totalStmt->fetchColumn(), 2);

        $pdo->commit();
        return [
            'id_pembayaran' => $idPembayaran,
            'no_kuitansi'   => $noKuitansi,
            'total'         => $total,
            'tarif'         => $tarif,
            'paket'         => $rp['paket'],
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
