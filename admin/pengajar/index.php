<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

if (is_post()) {
    require_csrf();
    $action = post('action');
    $id = post_int('id');
    $row = $id ? pengajar_by_id($id) : null;
    if ($row === null) {
        flash('danger', 'Data pengajar tidak ditemukan.');
        redirect(admin_url('pengajar/index.php'));
    }

    if ($action === 'toggle') {
        $baru = (int) $row['aktif'] !== 1;
        pengajar_set_aktif($id, $baru);
        log_aktivitas('ubah_status_pengajar', 'pengajar', $id,
            ($baru ? 'Aktifkan' : 'Nonaktifkan') . ' pengajar ' . $row['nama_pengajar']);
        flash('success', 'Status pengajar ' . $row['nama_pengajar'] . ' diubah menjadi ' . ($baru ? 'aktif' : 'nonaktif') . '.');
    } elseif ($action === 'hapus') {
        try {
            pengajar_hapus($id);
            log_aktivitas('hapus_pengajar', 'pengajar', $id, 'Hapus pengajar ' . $row['nama_pengajar']);
            flash('success', 'Pengajar berhasil dihapus.');
        } catch (Throwable $e) {
            if (pdo_foreign_key($e)) {
                flash('danger', 'Pengajar tidak dapat dihapus karena masih dipakai pada kelas. Nonaktifkan saja.');
            } else {
                throw $e;
            }
        }
    }
    redirect(admin_url('pengajar/index.php'));
}

$q = get('q');
$page = max(1, get_int('page', 1));
$perPage = PER_PAGE;
$total = pengajar_list($q, 1, 0)['total'];
$meta = pagination_meta($total, $perPage, $page);
$list = pengajar_list($q, $perPage, $meta['offset']);

$pageTitle = 'Pengajar';
$active = 'pengajar';
require VIEW_PATH . '/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="get" action="<?= e(admin_url('pengajar/index.php')) ?>" class="d-flex gap-2">
        <input type="text" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari nama / pendidikan..." style="min-width:240px;">
        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
        <?php if ($q !== ''): ?>
            <a href="<?= e(admin_url('pengajar/index.php')) ?>" class="btn btn-light border">Reset</a>
        <?php endif; ?>
    </form>
    <a href="<?= e(admin_url('pengajar/tambah.php')) ?>" class="btn btn-brand">
        <i class="bi bi-plus-lg me-1"></i> Tambah Pengajar
    </a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nama Pengajar</th>
                    <th>Bidang</th>
                    <th>Pendidikan Terakhir</th>
                    <th>No. HP</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$list['rows']): ?>
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-person-x"></i>Data pengajar tidak ditemukan.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($list['rows'] as $i => $row): ?>
                    <tr>
                        <td class="text-muted"><?= $meta['from'] + $i ?></td>
                        <td class="fw-semibold"><?= e($row['nama_pengajar']) ?></td>
                        <td>
                            <span class="badge <?= $row['bidang'] === 'Bahasa Inggris' ? 'text-bg-primary' : 'text-bg-info' ?>">
                                <?= e($row['bidang']) ?>
                            </span>
                        </td>
                        <td><?= e($row['pendidikan_terakhir'] ?: '-') ?></td>
                        <td><?= e($row['no_hp'] ?: '-') ?></td>
                        <td><?= (int) $row['aktif'] === 1 ? status_badge('aktif') : status_badge('nonaktif') ?></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= e(admin_url('pengajar/edit.php?id=' . (int) $row['id_pengajar'])) ?>"
                               class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                            <form method="post" action="<?= e(admin_url('pengajar/index.php')) ?>" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int) $row['id_pengajar'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-<?= (int) $row['aktif'] === 1 ? 'warning' : 'success' ?>"
                                        title="<?= (int) $row['aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                    <i class="bi bi-<?= (int) $row['aktif'] === 1 ? 'pause-circle' : 'play-circle' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= e(admin_url('pengajar/index.php')) ?>" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="hapus">
                                <input type="hidden" name="id" value="<?= (int) $row['id_pengajar'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"
                                        data-confirm="Hapus pengajar <?= e($row['nama_pengajar']) ?>?">
                                    <i class="bi bi-trash"></i>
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
            <?= pagination_links($meta, ['q' => $q]) ?>
        </div>
    <?php endif; ?>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
