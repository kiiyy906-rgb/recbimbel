<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

if (is_post()) {
    require_csrf();
    $action = post('action');
    $id = post_int('id');
    $row = $id ? periode_by_id($id) : null;

    if ($row === null) {
        flash('danger', 'Periode tidak ditemukan.');
        redirect(admin_url('periode/index.php'));
    }

    if ($action === 'aktifkan') {
        periode_set_aktif($id);
        log_aktivitas('aktifkan_periode', 'periode', $id, 'Periode ' . $row['tahun_ajaran'] . ' ' . $row['semester'] . ' diaktifkan');
        flash('success', 'Periode ' . $row['tahun_ajaran'] . ' ' . $row['semester'] . ' sekarang aktif.');
    } elseif ($action === 'hapus') {
        if ((int) $row['aktif'] === 1) {
            flash('danger', 'Periode aktif tidak boleh dihapus. Aktifkan periode lain terlebih dahulu.');
        } else {
            try {
                periode_hapus($id);
                log_aktivitas('hapus_periode', 'periode', $id, 'Hapus periode ' . $row['tahun_ajaran'] . ' ' . $row['semester']);
                flash('success', 'Periode berhasil dihapus.');
            } catch (Throwable $e) {
                if (pdo_foreign_key($e)) {
                    flash('danger', 'Periode tidak dapat dihapus karena sudah dipakai pada kelas, pendaftaran, atau program siswa.');
                } else {
                    throw $e;
                }
            }
        }
    }

    redirect(admin_url('periode/index.php'));
}

$periodeList = periode_all();
$aktif = periode_aktif();

$pageTitle = 'Periode';
$active = 'periode';
require VIEW_PATH . '/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <p class="text-muted mb-0 small">Kelola tahun ajaran dan semester. Hanya satu periode yang boleh aktif.</p>
        <?php if ($aktif): ?>
            <span class="badge text-bg-success mt-1">Periode aktif: <?= e($aktif['tahun_ajaran']) ?> &middot; <?= e($aktif['semester']) ?></span>
        <?php else: ?>
            <span class="badge text-bg-warning text-dark mt-1">Belum ada periode aktif</span>
        <?php endif; ?>
    </div>
    <a href="<?= e(admin_url('periode/tambah.php')) ?>" class="btn btn-brand">
        <i class="bi bi-plus-lg me-1"></i> Tambah Periode
    </a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Tahun Ajaran</th>
                    <th>Semester</th>
                    <th>Tanggal</th>
                    <th class="text-center">Kelas</th>
                    <th class="text-center">Pendaftaran</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$periodeList): ?>
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-calendar-x"></i>Belum ada periode.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($periodeList as $p): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($p['tahun_ajaran']) ?></td>
                        <td><?= e($p['semester']) ?></td>
                        <td class="text-muted small">
                            <?= e(tanggal_id($p['tanggal_mulai'])) ?> &ndash; <?= e(tanggal_id($p['tanggal_selesai'])) ?>
                        </td>
                        <td class="text-center"><?= angka($p['jumlah_kelas']) ?></td>
                        <td class="text-center"><?= angka($p['jumlah_pendaftaran']) ?></td>
                        <td><?= (int) $p['aktif'] === 1 ? status_badge('aktif') : status_badge('nonaktif') ?></td>
                        <td class="text-end text-nowrap">
                            <?php if ((int) $p['aktif'] !== 1): ?>
                                <form method="post" action="<?= e(admin_url('periode/index.php')) ?>" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="aktifkan">
                                    <input type="hidden" name="id" value="<?= (int) $p['id_periode'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-success"
                                            data-confirm="Jadikan periode <?= e($p['tahun_ajaran']) ?> <?= e($p['semester']) ?> sebagai periode aktif?">
                                        <i class="bi bi-check2-circle"></i> Aktifkan
                                    </button>
                                </form>
                            <?php endif; ?>
                            <a href="<?= e(admin_url('periode/edit.php?id=' . (int) $p['id_periode'])) ?>"
                               class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                            <form method="post" action="<?= e(admin_url('periode/index.php')) ?>" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="hapus">
                                <input type="hidden" name="id" value="<?= (int) $p['id_periode'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                        data-confirm="Hapus periode <?= e($p['tahun_ajaran']) ?> <?= e($p['semester']) ?>?">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
