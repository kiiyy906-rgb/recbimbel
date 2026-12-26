<?php
/**
 * Endpoint AJAX admin: mencari data siswa berdasarkan kode siswa.
 */
require_once __DIR__ . '/../../app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function json_out(array $data): never
{
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (admin_user() === null) {
    http_response_code(401);
    json_out(['ok' => false, 'message' => 'Sesi login telah berakhir. Silakan login kembali.']);
}

$kode = strtoupper(trim((string) ($_GET['kode'] ?? '')));
if ($kode === '' || !preg_match('/^[A-Z0-9]{4,20}$/', $kode)) {
    json_out(['ok' => false, 'message' => 'Format kode siswa tidak valid.']);
}

$siswa = siswa_by_kode($kode);
if ($siswa === null) {
    json_out(['ok' => false, 'message' => 'Kode siswa tidak ditemukan.']);
}
if ($siswa['status'] !== 'aktif') {
    json_out(['ok' => false, 'message' => 'Siswa ini berstatus nonaktif. Aktifkan kembali melalui menu Siswa.']);
}

json_out([
    'ok'    => true,
    'siswa' => [
        'nama_lengkap'  => $siswa['nama_lengkap'],
        'jenis_kelamin' => $siswa['jenis_kelamin'],
        'jk_label'      => jenis_kelamin_label($siswa['jenis_kelamin']),
        'tempat_lahir'  => $siswa['tempat_lahir'] ?? '',
        'tanggal_lahir' => $siswa['tanggal_lahir'] ?? '',
        'alamat'        => $siswa['alamat'] ?? '',
        'jenjang'       => $siswa['jenjang'],
        'asal_sekolah'  => $siswa['asal_sekolah'] ?? '',
        'nama_wali'     => $siswa['nama_wali'] ?? '',
        'no_hp_wali'    => $siswa['no_hp_wali'] ?? '',
    ],
]);
