<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$errors = [];
$data = [
    'tahun_ajaran'    => '',
    'semester'        => '',
    'tanggal_mulai'   => '',
    'tanggal_selesai' => '',
    'aktif'           => 1,
];

if (is_post()) {
    require_csrf();
    $data = [
        'tahun_ajaran'    => post('tahun_ajaran'),
        'semester'        => post('semester'),
        'tanggal_mulai'   => post('tanggal_mulai'),
        'tanggal_selesai' => post('tanggal_selesai'),
        'aktif'           => isset($_POST['aktif']) ? 1 : 0,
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
            $id = periode_simpan(null, $data);
            if (!empty($data['aktif'])) {
                periode_set_aktif($id);
            }
            log_aktivitas('tambah_periode', 'periode', $id, 'Tambah periode ' . $data['tahun_ajaran'] . ' ' . $data['semester']);
            flash('success', 'Periode berhasil ditambahkan.');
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

$isEdit = false;
$pageTitle = 'Tambah Periode';
$active = 'periode';
require VIEW_PATH . '/admin_header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="post" action="<?= e(admin_url('periode/tambah.php')) ?>" novalidate>
            <?= csrf_field() ?>
            <?php require __DIR__ . '/_form.php'; ?>
        </form>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
