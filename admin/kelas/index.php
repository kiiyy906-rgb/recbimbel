<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

if (is_post()) {
    require_csrf();
    $action = post('action');
    $id = post_int('id');
    $row = $id ? kelas_by_id($id) : null;
    if ($row === null) {
        flash('danger', 'Kelas tidak ditemukan.');
        redirect(admin_url('kelas/index.php'));
    }

    if ($action === 'toggle') {
        $baru = (int) $row['aktif'] !== 1;
        kelas_set_aktif($id, $baru);
        log_aktivitas('ubah_status_kelas', 'kelas', $id,
            ($baru ? 'Aktifkan' : 'Nonaktifkan') . ' kelas ' . $row['nama_kelas']);
        flash('success', 'Status kelas diubah menjadi ' . ($baru ? 'aktif' : 'nonaktif') . '.');
    } elseif ($action === 'hapus') {
        try {
            kelas_hapus($id);
            log_aktivitas('hapus_kelas', 'kelas', $id, 'Hapus kelas ' . $row['nama_kelas']);
            flash('success', 'Kelas berhasil dihapus.');
        } catch (Throwable $e) {
            if (pdo_foreign_key($e)) {
                flash('danger', 'Kelas tidak dapat dihapus karena sudah dipakai pada program siswa. Nonaktifkan saja.');
            } else {
                throw $e;
            }
        }
    }
    $kembali = get_int('id_periode') ? '?id_periode=' . get_int('id_periode') : '';
    redirect(admin_url('kelas/index.php' . $kembali));
}

$periodeList = periode_all();
$periodeAktif = periode_aktif();

$idPeriode = get_int('id_periode');
if ($idPeriode <= 0) {
    $idPeriode = $periodeAktif ? (int) $periodeAktif['id_periode'] : ($periodeList ? (int) $periodeList[0]['id_periode'] : 0);
}

$q = get('q');
$page = max(1, get_int('page', 1));
$perPage = PER_PAGE;
$total = kelas_list($idPeriode > 0 ? $idPeriode : null, $q, 1, 0)['total'];
$meta = pagination_meta($total, $perPage, $page);
$list = kelas_list($idPeriode > 0 ? $idPeriode : null, $q, $perPage, $meta['offset']);

$pageTitle = 'Kelas';
$active = 'kelas';
require VIEW_PATH . '/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="get" action="<?= e(admin_url('kelas/index.php')) ?>" class="d-flex flex-wrap gap-2">
        <select name="id_periode" class="form-select" style="min-width:230px;">
            <option value="">Semua periode</option>
            <?php foreach ($periodeList as $p): ?>
                <option value="<?= (int) $p['id_periode'] ?>" <?= selected($p['id_periode'], $idPeriode) ?>>
                    <?= e($p['tahun_ajaran']) ?> - <?= e($p['semester']) ?><?= (int) $p['aktif'] === 1 ? ' (aktif)' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="text" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari kelas / program / pengajar..." style="min-width:230px;">
        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-funnel"></i> Filter</button>
        <?php if ($q !== '' || get_int('id_periode')): ?>
            <a href="<?= e(admin_url('kelas/index.php')) ?>" class="btn btn-light border">Reset</a>
        <?php endif; ?>
    </form>
    <a href="<?= e(admin_url('kelas/tambah.php?id_periode=' . $idPeriode)) ?>" class="btn btn-brand">
        <i class="bi bi-plus-lg me-1"></i> Tambah Kelas
    </a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kelas</th>
                    <th>Program</th>
                    <th>Pengajar</th>
                    <th>Jenjang</th>
                    <th>Jenis</th>
                    <th>Jadwal</th>
                    <th class="text-center">Peserta</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$list['rows']): ?>
                    <tr><td colspan="9"><div class="empty-state"><i class="bi bi-easel"></i>Belum ada kelas pada filter ini.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($list['rows'] as $row): ?>
                    <tr>
                        <td>
                            <span class="fw-semibold"><?= e($row['nama_kelas']) ?></span>
                            <div class="text-muted" style="font-size:.72rem;"><?= e($row['tahun_ajaran']) ?> &middot; <?= e($row['semester']) ?></div>
                        </td>
                        <td><?= e($row['nama_program']) ?></td>
                        <td><?= e($row['nama_pengajar'] ?: '-') ?></td>
                        <td><?= e($row['jenjang']) ?></td>
                        <td><span class="badge <?= $row['jenis_kelas'] === 'reguler' ? 'text-bg-primary' : 'text-bg-info' ?>"><?= e(ucfirst($row['jenis_kelas'])) ?></span></td>
                        <td>
                            <?= e($row['hari'] ?: '-') ?>
                            <div class="text-muted" style="font-size:.72rem;"><?= e(jam_rentang($row['jam_mulai'], $row['jam_selesai'])) ?></div>
                        </td>
                        <td class="text-center">
                            <?= angka($row['jumlah_siswa']) ?><?= $row['kapasitas'] ? ' / ' . angka($row['kapasitas']) : '' ?>
                        </td>
                        <td><?= (int) $row['aktif'] === 1 ? status_badge('aktif') : status_badge('nonaktif') ?></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= e(admin_url('kelas/edit.php?id=' . (int) $row['id_kelas'] . '&id_periode=' . $idPeriode)) ?>"
                               class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                            <form method="post" action="<?= e(admin_url('kelas/index.php?id_periode=' . $idPeriode)) ?>" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int) $row['id_kelas'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-<?= (int) $row['aktif'] === 1 ? 'warning' : 'success' ?>"
                                        title="<?= (int) $row['aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                    <i class="bi bi-<?= (int) $row['aktif'] === 1 ? 'pause-circle' : 'play-circle' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= e(admin_url('kelas/index.php?id_periode=' . $idPeriode)) ?>" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="hapus">
                                <input type="hidden" name="id" value="<?= (int) $row['id_kelas'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"
                                        data-confirm="Hapus kelas <?= e($row['nama_kelas']) ?>?">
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
            <?= pagination_links($meta, ['q' => $q, 'id_periode' => $idPeriode]) ?>
        </div>
    <?php endif; ?>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
