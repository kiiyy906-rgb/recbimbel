<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$periodeList = periode_all();
$programList = program_all();
$pengajarList = pengajar_all_aktif();

$periodeAktif = periode_aktif();
$data = [
    'id_periode'   => get_int('id_periode') ?: ($periodeAktif['id_periode'] ?? ''),
    'id_program'   => '',
    'id_pengajar'  => '',
    'nama_kelas'   => '',
    'jenjang'      => '',
    'jenis_kelas'  => '',
    'hari'         => '',
    'jam_mulai'    => '',
    'jam_selesai'  => '',
    'kapasitas'    => '',
    'aktif'        => 1,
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
        $id = kelas_simpan(null, $data);
        log_aktivitas('tambah_kelas', 'kelas', $id, 'Tambah kelas ' . $data['nama_kelas']);
        flash('success', 'Kelas berhasil ditambahkan.');
        redirect(admin_url('kelas/index.php?id_periode=' . (int) $data['id_periode']));
    }
}

$isEdit = false;
$pageTitle = 'Tambah Kelas';
$active = 'kelas';
require VIEW_PATH . '/admin_header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-10">
        <form method="post" action="<?= e(admin_url('kelas/tambah.php')) ?>" novalidate>
            <?= csrf_field() ?>
            <?php require __DIR__ . '/_form.php'; ?>
        </form>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
