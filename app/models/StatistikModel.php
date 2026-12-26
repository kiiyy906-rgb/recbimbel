<?php
/**
 * Statistik ringkas untuk dashboard admin.
 */

function statistik_dashboard(): array
{
    $pdo = db();

    $menunggu = (int) $pdo->query(
        "SELECT COUNT(*) FROM pendaftaran WHERE status = 'menunggu_pembayaran'"
    )->fetchColumn();

    $siswaAktif = (int) $pdo->query(
        "SELECT COUNT(*) FROM siswa WHERE status = 'aktif'"
    )->fetchColumn();

    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(jumlah), 0) FROM pembayaran
         WHERE status = 'terverifikasi'
           AND YEAR(tanggal_bayar) = YEAR(CURDATE())
           AND MONTH(tanggal_bayar) = MONTH(CURDATE())"
    );
    $stmt->execute();
    $pembayaranBulanIni = (float) $stmt->fetchColumn();

    $totalSiswa = (int) $pdo->query('SELECT COUNT(*) FROM siswa')->fetchColumn();
    $pendaftaranBulanIni = (int) $pdo->query(
        'SELECT COUNT(*) FROM pendaftaran
         WHERE YEAR(tanggal_daftar) = YEAR(CURDATE())
           AND MONTH(tanggal_daftar) = MONTH(CURDATE())'
    )->fetchColumn();

    $terbaru = $pdo->query(
        "SELECT p.id_pendaftaran, p.no_pendaftaran, p.nama_calon, p.kategori, p.jalur,
                p.biaya, p.status, p.tanggal_daftar, per.tahun_ajaran, per.semester
         FROM pendaftaran p
         JOIN periode per ON per.id_periode = p.id_periode
         ORDER BY p.tanggal_daftar DESC, p.id_pendaftaran DESC
         LIMIT 5"
    )->fetchAll();

    return [
        'menunggu'             => $menunggu,
        'siswa_aktif'          => $siswaAktif,
        'total_siswa'          => $totalSiswa,
        'pembayaran_bulan_ini' => $pembayaranBulanIni,
        'pendaftaran_bulan_ini'=> $pendaftaranBulanIni,
        'terbaru'              => $terbaru,
    ];
}
