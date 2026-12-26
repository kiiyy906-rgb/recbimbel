<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$errors = [];
$data = [
    'nama'          => '',
    'jenis_kelamin' => '',
    'tempat_lahir'  => '',
    'tanggal_lahir' => '',
    'alamat'        => '',
    'jenjang'       => '',
    'asal_sekolah'  => '',
    'nama_wali'     => '',
    'no_hp_wali'    => '',
];

if (is_post()) {
    require_csrf();
    foreach (array_keys($data) as $k) {
        $data[$k] = post($k);
    }

    $errors = validasi_biodata($data, false);
    if (!$errors) {
        $id = siswa_create(biodata_ke_kolom($data));
        $row = siswa_by_id($id);
        log_aktivitas('tambah_siswa', 'siswa', $id, 'Tambah siswa ' . $row['kode_siswa'] . ' - ' . $row['nama_lengkap']);
        flash('success', 'Siswa berhasil ditambahkan dengan kode ' . $row['kode_siswa'] . '.');
        redirect(admin_url('siswa/detail.php?id=' . $id));
    }
}

$isEdit = false;
$pageTitle = 'Tambah Siswa';
$active = 'siswa';
require VIEW_PATH . '/admin_header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <form method="post" action="<?= e(admin_url('siswa/tambah.php')) ?>" novalidate>
            <?= csrf_field() ?>
            <?php require __DIR__ . '/_form.php'; ?>
        </form>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
