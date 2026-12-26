<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$id = get_int('id');
$row = $id ? siswa_by_id($id) : null;
if ($row === null) {
    not_found('Data siswa tidak ditemukan.');
}

$errors = [];
$data = [
    'nama'          => $row['nama_lengkap'],
    'jenis_kelamin' => $row['jenis_kelamin'],
    'tempat_lahir'  => $row['tempat_lahir'] ?? '',
    'tanggal_lahir' => $row['tanggal_lahir'] ?? '',
    'alamat'        => $row['alamat'] ?? '',
    'jenjang'       => $row['jenjang'],
    'asal_sekolah'  => $row['asal_sekolah'] ?? '',
    'nama_wali'     => $row['nama_wali'] ?? '',
    'no_hp_wali'    => $row['no_hp_wali'] ?? '',
];

if (is_post()) {
    require_csrf();
    foreach (array_keys($data) as $k) {
        $data[$k] = post($k);
    }

    $errors = validasi_biodata($data, false);
    if (!$errors) {
        siswa_update($id, biodata_ke_kolom($data));
        log_aktivitas('ubah_siswa', 'siswa', $id, 'Ubah siswa ' . $row['kode_siswa'] . ' - ' . $data['nama']);
        flash('success', 'Data siswa berhasil diperbarui.');
        redirect(admin_url('siswa/detail.php?id=' . $id));
    }
}

$isEdit = true;
$pageTitle = 'Edit Siswa';
$active = 'siswa';
require VIEW_PATH . '/admin_header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <form method="post" action="<?= e(admin_url('siswa/edit.php?id=' . $id)) ?>" novalidate>
            <?= csrf_field() ?>
            <?php require __DIR__ . '/_form.php'; ?>
        </form>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
