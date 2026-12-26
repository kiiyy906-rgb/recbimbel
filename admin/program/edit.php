<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$id = get_int('id');
$row = $id ? program_by_id($id) : null;
if ($row === null) {
    not_found('Program tidak ditemukan.');
}

$errors = [];
$data = [
    'nama_program' => $row['nama_program'],
    'deskripsi'    => $row['deskripsi'] ?? '',
    'aktif'        => (int) $row['aktif'],
];

if (is_post()) {
    require_csrf();
    $data = [
        'nama_program' => post('nama_program'),
        'deskripsi'    => post('deskripsi'),
        'aktif'        => isset($_POST['aktif']) ? 1 : 0,
    ];

    if ($data['nama_program'] === '' || mb_strlen($data['nama_program']) > 100) {
        $errors[] = 'Nama program wajib diisi (maksimal 100 karakter).';
    }
    if (mb_strlen($data['deskripsi']) > 255) {
        $errors[] = 'Deskripsi maksimal 255 karakter.';
    }

    if (!$errors) {
        try {
            program_simpan($id, $data);
            log_aktivitas('ubah_program', 'program', $id, 'Ubah program ' . $data['nama_program']);
            flash('success', 'Program berhasil diperbarui.');
            redirect(admin_url('program/index.php'));
        } catch (Throwable $e) {
            if (pdo_duplicate($e)) {
                $errors[] = 'Nama program sudah ada. Gunakan nama lain.';
            } else {
                throw $e;
            }
        }
    }
}

$isEdit = true;
$pageTitle = 'Edit Program';
$active = 'program';
require VIEW_PATH . '/admin_header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="post" action="<?= e(admin_url('program/edit.php?id=' . $id)) ?>" novalidate>
            <?= csrf_field() ?>
            <?php require __DIR__ . '/_form.php'; ?>
        </form>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
