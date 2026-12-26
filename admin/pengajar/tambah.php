<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$errors = [];
$data = [
    'nama_pengajar'       => '',
    'bidang'              => '',
    'pendidikan_terakhir' => '',
    'no_hp'               => '',
    'aktif'               => 1,
];

if (is_post()) {
    require_csrf();
    $data = [
        'nama_pengajar'       => post('nama_pengajar'),
        'bidang'              => post('bidang'),
        'pendidikan_terakhir' => post('pendidikan_terakhir'),
        'no_hp'               => post('no_hp'),
        'aktif'               => isset($_POST['aktif']) ? 1 : 0,
    ];

    if ($data['nama_pengajar'] === '' || mb_strlen($data['nama_pengajar']) > 100) {
        $errors[] = 'Nama pengajar wajib diisi (maksimal 100 karakter).';
    }
    if (!in_array($data['bidang'], ['Bahasa Inggris', 'Umum'], true)) {
        $errors[] = 'Bidang wajib dipilih (Bahasa Inggris atau Umum).';
    }
    if (mb_strlen($data['pendidikan_terakhir']) > 100) {
        $errors[] = 'Pendidikan terakhir maksimal 100 karakter.';
    }
    if ($data['no_hp'] !== '' && !valid_phone($data['no_hp'])) {
        $errors[] = 'No. HP tidak valid (9-15 digit angka).';
    }

    if (!$errors) {
        $id = pengajar_simpan(null, $data);
        log_aktivitas('tambah_pengajar', 'pengajar', $id, 'Tambah pengajar ' . $data['nama_pengajar']);
        flash('success', 'Pengajar berhasil ditambahkan.');
        redirect(admin_url('pengajar/index.php'));
    }
}

$isEdit = false;
$pageTitle = 'Tambah Pengajar';
$active = 'pengajar';
require VIEW_PATH . '/admin_header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="post" action="<?= e(admin_url('pengajar/tambah.php')) ?>" novalidate>
            <?= csrf_field() ?>
            <?php require __DIR__ . '/_form.php'; ?>
        </form>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
