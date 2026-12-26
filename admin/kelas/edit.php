<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$id = get_int('id');
$row = $id ? kelas_by_id($id) : null;
if ($row === null) {
    not_found('Kelas tidak ditemukan.');
}

$periodeList = periode_all();
$programList = program_all();
$pengajarList = pengajar_all_aktif();
// Pastikan pengajar yang sudah terpasang tetap muncul walau nonaktif.
if (!empty($row['id_pengajar'])) {
    $sudahAda = false;
    foreach ($pengajarList as $g) {
        if ((int) $g['id_pengajar'] === (int) $row['id_pengajar']) {
            $sudahAda = true;
            break;
        }
    }
    if (!$sudahAda) {
        $g = pengajar_by_id((int) $row['id_pengajar']);
        if ($g) {
            $pengajarList[] = $g;
        }
    }
}

$data = [
    'id_periode'  => $row['id_periode'],
    'id_program'  => $row['id_program'],
    'id_pengajar' => $row['id_pengajar'] ?? '',
    'nama_kelas'  => $row['nama_kelas'],
    'jenjang'     => $row['jenjang'],
    'jenis_kelas' => $row['jenis_kelas'],
    'hari'        => $row['hari'] ?? '',
    'jam_mulai'   => $row['jam_mulai'] ?? '',
    'jam_selesai' => $row['jam_selesai'] ?? '',
    'kapasitas'   => $row['kapasitas'] ?? '',
    'aktif'       => (int) $row['aktif'],
];
$errors = [];

if (is_post()) {
    require_csrf();
    $data = [
        'id_periode'  => post_int('id_periode'),
        'id_program'  => post_int('id_program'),
        'id_pengajar' => post_int('id_pengajar'),
        'nama_kelas'  => post('nama_kelas'),
        'jenjang'     => post('jenjang'),
        'jenis_kelas' => post('jenis_kelas'),
        'hari'        => post('hari'),
        'jam_mulai'   => post('jam_mulai'),
        'jam_selesai' => post('jam_selesai'),
        'kapasitas'   => post('kapasitas'),
        'aktif'       => isset($_POST['aktif']) ? 1 : 0,
    ];

    $errors = kelas_validasi($data);
    if (!$errors) {
        kelas_simpan($id, $data);
        log_aktivitas('ubah_kelas', 'kelas', $id, 'Ubah kelas ' . $data['nama_kelas']);
        flash('success', 'Kelas berhasil diperbarui.');
        redirect(admin_url('kelas/index.php?id_periode=' . (int) $data['id_periode']));
    }
}

$isEdit = true;
$pageTitle = 'Edit Kelas';
$active = 'kelas';
require VIEW_PATH . '/admin_header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-10">
        <form method="post" action="<?= e(admin_url('kelas/edit.php?id=' . $id)) ?>" novalidate>
            <?= csrf_field() ?>
            <?php require __DIR__ . '/_form.php'; ?>
        </form>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
