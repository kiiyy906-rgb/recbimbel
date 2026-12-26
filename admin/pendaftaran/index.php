<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$filter = [
    'status'     => get('status'),
    'jalur'      => get('jalur'),
    'id_periode' => get_int('id_periode'),
    'q'          => get('q'),
];
if (!in_array($filter['status'], ['menunggu_pembayaran', 'terverifikasi', 'dibatalkan'], true)) {
    $filter['status'] = '';
}
if (!in_array($filter['jalur'], ['online', 'langsung'], true)) {
    $filter['jalur'] = '';
}

$periodeList = periode_all();
$page = max(1, get_int('page', 1));
$perPage = PER_PAGE;
$total = pendaftaran_list($filter, 1, 0)['total'];
$meta = pagination_meta($total, $perPage, $page);
$list = pendaftaran_list($filter, $perPage, $meta['offset']);

$query = array_filter([
    'status'     => $filter['status'],
    'jalur'      => $filter['jalur'],
    'id_periode' => $filter['id_periode'] ?: '',
    'q'          => $filter['q'],
], fn($v) => $v !== '' && $v !== null);

$pageTitle = 'Pendaftaran';
$active = 'pendaftaran';
require VIEW_PATH . '/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="get" action="<?= e(admin_url('pendaftaran/index.php')) ?>" class="d-flex flex-wrap gap-2">
        <input type="text" class="form-control" name="q" value="<?= e($filter['q']) ?>" placeholder="Cari nama / no pendaftaran / HP..." style="min-width:220px;">
        <select name="status" class="form-select" style="width:auto;">
            <option value="">Semua status</option>
            <option value="menunggu_pembayaran" <?= selected('menunggu_pembayaran', $filter['status']) ?>>Menunggu Pembayaran</option>
            <option value="terverifikasi" <?= selected('terverifikasi', $filter['status']) ?>>Terverifikasi</option>
            <option value="dibatalkan" <?= selected('dibatalkan', $filter['status']) ?>>Dibatalkan</option>
        </select>
        <select name="jalur" class="form-select" style="width:auto;">
            <option value="">Semua jalur</option>
            <option value="online" <?= selected('online', $filter['jalur']) ?>>Online</option>
            <option value="langsung" <?= selected('langsung', $filter['jalur']) ?>>Langsung</option>
        </select>
        <select name="id_periode" class="form-select" style="width:auto;">
            <option value="">Semua periode</option>
            <?php foreach ($periodeList as $p): ?>
                <option value="<?= (int) $p['id_periode'] ?>" <?= selected($p['id_periode'], $filter['id_periode']) ?>>
                    <?= e($p['tahun_ajaran']) ?> - <?= e($p['semester']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-funnel"></i> Filter</button>
        <?php if ($query): ?>
            <a href="<?= e(admin_url('pendaftaran/index.php')) ?>" class="btn btn-light border">Reset</a>
        <?php endif; ?>
    </form>
    <a href="<?= e(admin_url('pendaftaran/tambah.php')) ?>" class="btn btn-brand">
        <i class="bi bi-plus-lg me-1"></i> Input Pendaftaran Langsung
    </a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>No. Pendaftaran</th>
                    <th>Nama Calon</th>
                    <th>Kategori</th>
                    <th>Jalur</th>
                    <th>Periode</th>
                    <th class="text-end">Biaya</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$list['rows']): ?>
                    <tr><td colspan="8"><div class="empty-state"><i class="bi bi-clipboard-x"></i>Data pendaftaran tidak ditemukan.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($list['rows'] as $row): ?>
                    <tr>
                        <td>
                            <span class="fw-semibold"><?= e($row['no_pendaftaran']) ?></span>
                            <div class="text-muted" style="font-size:.72rem;"><?= e(datetime_id($row['tanggal_daftar'])) ?></div>
                        </td>
                        <td>
                            <a href="<?= e(admin_url('pendaftaran/detail.php?id=' . (int) $row['id_pendaftaran'])) ?>" class="fw-semibold text-dark">
                                <?= e($row['nama_calon']) ?>
                            </a>
                            <div class="text-muted" style="font-size:.72rem;"><?= e($row['no_hp_wali']) ?></div>
                        </td>
                        <td>
                            <?= $row['kategori'] === 'baru' ? 'Siswa Baru' : 'Siswa Lama' ?>
                            <?php if (!empty($row['kode_siswa'])): ?>
                                <div class="text-muted" style="font-size:.72rem;"><?= e($row['kode_siswa']) ?></div>
                            <?php elseif (!empty($row['kode_siswa_input'])): ?>
                                <div class="text-muted" style="font-size:.72rem;"><?= e($row['kode_siswa_input']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= $row['jalur'] === 'online' ? 'text-bg-info' : 'text-bg-secondary' ?>">
                                <?= $row['jalur'] === 'online' ? 'Online' : 'Langsung' ?>
                            </span>
                        </td>
                        <td><?= e($row['tahun_ajaran']) ?><div class="text-muted" style="font-size:.72rem;"><?= e($row['semester']) ?></div></td>
                        <td class="text-end"><?= rupiah($row['biaya']) ?></td>
                        <td><?= status_badge($row['status']) ?></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= e(admin_url('pendaftaran/detail.php?id=' . (int) $row['id_pendaftaran'])) ?>"
                               class="btn btn-sm btn-outline-secondary" title="Detail / Verifikasi"><i class="bi bi-eye"></i></a>
                            <?php if ($row['status'] === 'terverifikasi'): ?>
                                <a href="<?= e(admin_url('pendaftaran/cetak.php?id=' . (int) $row['id_pendaftaran'])) ?>"
                                   target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak bukti pendaftaran"><i class="bi bi-printer"></i></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($meta['total'] > 0): ?>
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2 border-top">
            <span class="text-muted small">Menampilkan <?= $meta['from'] ?>-<?= $meta['to'] ?> dari <?= $meta['total'] ?> data</span>
            <?= pagination_links($meta, $query) ?>
        </div>
    <?php endif; ?>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
