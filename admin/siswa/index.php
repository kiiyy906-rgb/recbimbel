<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

if (is_post()) {
    require_csrf();
    $id = post_int('id');
    $row = $id ? siswa_by_id($id) : null;
    if ($row === null) {
        flash('danger', 'Data siswa tidak ditemukan.');
        redirect(admin_url('siswa/index.php'));
    }

    $statusBaru = $row['status'] === 'aktif' ? 'nonaktif' : 'aktif';
    siswa_set_status($id, $statusBaru);
    log_aktivitas($statusBaru === 'nonaktif' ? 'nonaktifkan_siswa' : 'aktifkan_siswa', 'siswa', $id,
        ($statusBaru === 'nonaktif' ? 'Nonaktifkan' : 'Aktifkan') . ' siswa ' . $row['kode_siswa'] . ' - ' . $row['nama_lengkap']);
    flash('success', 'Siswa ' . $row['nama_lengkap'] . ' berhasil di' . ($statusBaru === 'nonaktif' ? 'nonaktifkan' : 'aktifkan') . '.');

    $kembali = post('kembali');
    redirect($kembali === 'detail' ? admin_url('siswa/detail.php?id=' . $id) : admin_url('siswa/index.php'));
}

$q = get('q');
$status = get('status');
if (!in_array($status, ['aktif', 'nonaktif'], true)) {
    $status = '';
}
$page = max(1, get_int('page', 1));
$perPage = PER_PAGE;
$total = siswa_list($q, $status, 1, 0)['total'];
$meta = pagination_meta($total, $perPage, $page);
$list = siswa_list($q, $status, $perPage, $meta['offset']);

$pageTitle = 'Siswa';
$active = 'siswa';
require VIEW_PATH . '/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="get" action="<?= e(admin_url('siswa/index.php')) ?>" class="d-flex flex-wrap gap-2">
        <input type="text" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari nama / kode / no HP..." style="min-width:230px;">
        <select name="status" class="form-select" style="width:auto;">
            <option value="">Semua status</option>
            <option value="aktif" <?= selected('aktif', $status) ?>>Aktif</option>
            <option value="nonaktif" <?= selected('nonaktif', $status) ?>>Nonaktif</option>
        </select>
        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i> Cari</button>
        <?php if ($q !== '' || $status !== ''): ?>
            <a href="<?= e(admin_url('siswa/index.php')) ?>" class="btn btn-light border">Reset</a>
        <?php endif; ?>
    </form>
    <a href="<?= e(admin_url('siswa/tambah.php')) ?>" class="btn btn-brand">
        <i class="bi bi-person-plus me-1"></i> Tambah Siswa
    </a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode Siswa</th>
                    <th>Nama Lengkap</th>
                    <th>Jenjang</th>
                    <th>Wali / No HP</th>
                    <th class="text-center">Program</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$list['rows']): ?>
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-people"></i>Data siswa tidak ditemukan.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($list['rows'] as $row): ?>
                    <tr>
                        <td><span class="fw-semibold"><?= e($row['kode_siswa']) ?></span></td>
                        <td>
                            <a href="<?= e(admin_url('siswa/detail.php?id=' . (int) $row['id_siswa'])) ?>" class="fw-semibold text-dark">
                                <?= e($row['nama_lengkap']) ?>
                            </a>
                            <div class="text-muted" style="font-size:.72rem;"><?= e(jenis_kelamin_label($row['jenis_kelamin'])) ?></div>
                        </td>
                        <td><?= e($row['jenjang']) ?></td>
                        <td>
                            <?= e($row['nama_wali'] ?: '-') ?>
                            <div class="text-muted" style="font-size:.72rem;"><?= e($row['no_hp_wali'] ?: '-') ?></div>
                        </td>
                        <td class="text-center"><?= angka($row['jumlah_program']) ?></td>
                        <td><?= status_badge($row['status']) ?></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= e(admin_url('siswa/detail.php?id=' . (int) $row['id_siswa'])) ?>"
                               class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                            <a href="<?= e(admin_url('siswa/edit.php?id=' . (int) $row['id_siswa'])) ?>"
                               class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                            <form method="post" action="<?= e(admin_url('siswa/index.php')) ?>" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $row['id_siswa'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-<?= $row['status'] === 'aktif' ? 'warning' : 'success' ?>"
                                        data-confirm="<?= $row['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?> siswa <?= e($row['nama_lengkap']) ?>?">
                                    <i class="bi bi-<?= $row['status'] === 'aktif' ? 'pause-circle' : 'play-circle' ?>"></i>
                                    <?= $row['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($meta['total'] > 0): ?>
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2 border-top">
            <span class="text-muted small">Menampilkan <?= $meta['from'] ?>-<?= $meta['to'] ?> dari <?= $meta['total'] ?> data</span>
            <?= pagination_links($meta, ['q' => $q, 'status' => $status]) ?>
        </div>
    <?php endif; ?>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
