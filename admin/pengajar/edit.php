<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$id = get_int('id');
$row = $id ? pengajar_by_id($id) : null;
if ($row === null) {
    not_found('Data pengajar tidak ditemukan.');
}

$errors = [];
$data = [
    'nama_pengajar'       => $row['nama_pengajar'],
    'bidang'              => $row['bidang'],
    'pendidikan_terakhir' => $row['pendidikan_terakhir'] ?? '',
    'no_hp'               => $row['no_hp'] ?? '',
    'aktif'               => (int) $row['aktif'],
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
        pengajar_simpan($id, $data);
        log_aktivitas('ubah_pengajar', 'pengajar', $id, 'Ubah pengajar ' . $data['nama_pengajar']);
        flash('success', 'Data pengajar berhasil diperbarui.');
        redirect(admin_url('pengajar/index.php'));
    }
}

$isEdit = true;
$pageTitle = 'Edit Pengajar';
$active = 'pengajar';
require VIEW_PATH . '/admin_header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="post" action="<?= e(admin_url('pengajar/edit.php?id=' . $id)) ?>" novalidate>
            <?= csrf_field() ?>
            <?php require __DIR__ . '/_form.php'; ?>
        </form>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
