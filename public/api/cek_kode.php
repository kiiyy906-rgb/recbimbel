<?php
/**
 * Endpoint AJAX publik: memeriksa kode siswa untuk pendaftaran siswa lama.
 * Mengembalikan JSON.
 */
require_once __DIR__ . '/../../app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function json_out(array $data): never
{
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Batas pemeriksaan kode per IP untuk mengurangi penyalahgunaan.
if (rate_limit_count('cek_kode', 30) >= 30) {
    json_out(['ok' => false, 'message' => 'Terlalu banyak pemeriksaan kode. Coba lagi beberapa saat lagi.']);
}

$kode = strtoupper(trim((string) ($_GET['kode'] ?? '')));
if ($kode === '' || !preg_match('/^[A-Z0-9]{4,20}$/', $kode)) {
    json_out(['ok' => false, 'message' => 'Format kode siswa tidak valid.']);
}

log_aktivitas('cek_kode', null, null, 'Pemeriksaan kode siswa');

$siswa = siswa_by_kode($kode);
if ($siswa === null) {
    json_out(['ok' => false, 'message' => 'Kode siswa tidak ditemukan. Periksa kembali atau pilih siswa baru.']);
}
if ($siswa['status'] !== 'aktif') {
    json_out(['ok' => false, 'message' => 'Kode siswa ini berstatus nonaktif. Silakan hubungi admin.']);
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
