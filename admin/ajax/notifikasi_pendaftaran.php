<?php
/**
 * Endpoint AJAX admin: daftar & jumlah pendaftaran yang menunggu verifikasi.
 * Dipakai oleh lonceng notifikasi realtime di header admin (polling).
 */
require_once __DIR__ . '/../../app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (admin_user() === null) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Sesi login telah berakhir. Silakan login kembali.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Lepaskan kunci sesi agar polling tidak menghambat request admin lain.
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$items = [];
foreach (pendaftaran_menunggu_terbaru(10) as $row) {
    $total = pendaftaran_total_awal($row);
    $items[] = [
        'id_pendaftaran'       => (int) $row['id_pendaftaran'],
        'no_pendaftaran'       => $row['no_pendaftaran'],
        'nama_calon'           => $row['nama_calon'],
        'kategori'             => $row['kategori'],
        'kategori_label'       => $row['kategori'] === 'baru' ? 'Siswa Baru' : 'Siswa Lama',
        'jalur'                => $row['jalur'],
        'tanggal_daftar'       => $row['tanggal_daftar'],
        'tanggal_daftar_label' => datetime_id($row['tanggal_daftar']),
        'total'                => $total,
        'total_label'          => rupiah($total),
        'paket'                => $row['paket'],
        'jenis_kelas'          => $row['jenis_kelas'],
        'nama_program'         => $row['nama_program'],
        'program_list'         => $row['program_list'] ?? $row['nama_program'],
    ];
}

echo json_encode([
    'ok'          => true,
    'count'       => pendaftaran_menunggu_count(),
    'items'       => $items,
    'server_time' => date('Y-m-d H:i:s'),
], JSON_UNESCAPED_UNICODE);
