<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$id = get_int('id');
$row = $id ? periode_by_id($id) : null;
if ($row === null) {
    not_found('Periode tidak ditemukan.');
}

$errors = [];
$data = [
    'tahun_ajaran'    => $row['tahun_ajaran'],
    'semester'        => $row['semester'],
    'tanggal_mulai'   => $row['tanggal_mulai'] ?? '',
    'tanggal_selesai' => $row['tanggal_selesai'] ?? '',
    'aktif'           => (int) $row['aktif'],
];

if (is_post()) {
    require_csrf();
    $data = [
        'tahun_ajaran'    => post('tahun_ajaran'),
        'semester'        => post('semester'),
        'tanggal_mulai'   => post('tanggal_mulai'),
        'tanggal_selesai' => post('tanggal_selesai'),
        'aktif'           => (int) $row['aktif'],
    ];

    if (!preg_match('#^\d{4}/\d{4}$#', $data['tahun_ajaran'])) {
        $errors[] = 'Tahun ajaran harus berformat 2026/2027.';
    }
    if (!in_array($data['semester'], ['Ganjil', 'Genap'], true)) {
        $errors[] = 'Semester wajib dipilih (Ganjil atau Genap).';
    }
    if ($data['tanggal_mulai'] !== '' && !valid_date($data['tanggal_mulai'])) {
        $errors[] = 'Tanggal mulai tidak valid.';
    }
    if ($data['tanggal_selesai'] !== '' && !valid_date($data['tanggal_selesai'])) {
        $errors[] = 'Tanggal selesai tidak valid.';
    }
    if ($data['tanggal_mulai'] !== '' && $data['tanggal_selesai'] !== ''
        && $data['tanggal_selesai'] < $data['tanggal_mulai']) {
        $errors[] = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
    }

    if (!$errors) {
        try {
            periode_simpan($id, $data);
            log_aktivitas('ubah_periode', 'periode', $id, 'Ubah periode ' . $data['tahun_ajaran'] . ' ' . $data['semester']);
            flash('success', 'Periode berhasil diperbarui.');
            redirect(admin_url('periode/index.php'));
        } catch (Throwable $e) {
            if (pdo_duplicate($e)) {
                $errors[] = 'Periode dengan tahun ajaran dan semester tersebut sudah ada.';
            } else {
                throw $e;
            }
        }
    }
}

$isEdit = true;
$pageTitle = 'Edit Periode';
$active = 'periode';
require VIEW_PATH . '/admin_header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="post" action="<?= e(admin_url('periode/edit.php?id=' . $id)) ?>" novalidate>
            <?= csrf_field() ?>
            <?php require __DIR__ . '/_form.php'; ?>
        </form>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
