<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$aksiList = log_aksi_list();

$filter = [
    'aksi'   => get('aksi'),
    'q'      => get('q'),
    'dari'   => get('dari'),
    'sampai' => get('sampai'),
];
if (!in_array($filter['aksi'], $aksiList, true)) {
    $filter['aksi'] = '';
}

$peringatan = [];
if ($filter['dari'] !== '' && !valid_date($filter['dari'])) {
    $peringatan[] = 'Tanggal awal tidak valid dan diabaikan (format yang benar: YYYY-MM-DD).';
    $filter['dari'] = '';
}
if ($filter['sampai'] !== '' && !valid_date($filter['sampai'])) {
    $peringatan[] = 'Tanggal akhir tidak valid dan diabaikan (format yang benar: YYYY-MM-DD).';
    $filter['sampai'] = '';
}
if ($filter['dari'] !== '' && $filter['sampai'] !== '' && $filter['dari'] > $filter['sampai']) {
    $peringatan[] = 'Tanggal awal melebihi tanggal akhir, sehingga rentang tanggal diabaikan.';
    $filter['dari'] = '';
    $filter['sampai'] = '';
}

$page = max(1, get_int('page', 1));
$total = log_list($filter, 1, 0)['total'];
$meta = pagination_meta($total, PER_PAGE, $page);
$list = log_list($filter, PER_PAGE, $meta['offset']);

$query = array_filter([
    'aksi'   => $filter['aksi'],
    'q'      => $filter['q'],
    'dari'   => $filter['dari'],
    'sampai' => $filter['sampai'],
], fn($v) => $v !== '' && $v !== null);

$pageTitle = 'Log Aktivitas';
$active = 'log';
require VIEW_PATH . '/admin_header.php';
?>

<?php foreach ($peringatan as $w): ?>
    <div class="alert alert-warning py-2 small"><i class="bi bi-exclamation-triangle me-1"></i><?= e($w) ?></div>
<?php endforeach; ?>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" action="<?= e(admin_url('log/index.php')) ?>" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="aksi" class="form-label">Aksi</label>
                <select class="form-select" id="aksi" name="aksi">
                    <option value="">Semua aksi</option>
                    <?php foreach ($aksiList as $a): ?>
                        <option value="<?= e($a) ?>" <?= selected($a, $filter['aksi']) ?>><?= e(log_aksi_label($a)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="q" class="form-label">Pencarian</label>
                <input type="text" class="form-control" id="q" name="q" value="<?= e($filter['q']) ?>" placeholder="Keterangan / admin / IP...">
            </div>
            <div class="col-md-2 col-6">
                <label for="dari" class="form-label">Dari tanggal</label>
                <input type="date" class="form-control" id="dari" name="dari" value="<?= e($filter['dari']) ?>">
            </div>
            <div class="col-md-2 col-6">
                <label for="sampai" class="form-label">Sampai</label>
                <input type="date" class="form-control" id="sampai" name="sampai" value="<?= e($filter['sampai']) ?>">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-outline-secondary flex-grow-1"><i class="bi bi-funnel"></i> Filter</button>
                <?php if ($query): ?>
                    <a href="<?= e(admin_url('log/index.php')) ?>" class="btn btn-light border" title="Reset filter"><i class="bi bi-x-lg"></i></a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-clock-history me-1 text-brand"></i> Riwayat Aktivitas Sistem</span>
        <span class="badge text-bg-light border"><?= angka($total) ?> catatan</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th style="width:70px;">No</th>
                    <th>Waktu</th>
                    <th>Admin</th>
                    <th>Aksi</th>
                    <th>Data</th>
                    <th>Keterangan</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$list['rows']): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty-state"><i class="bi bi-journal-x"></i>Belum ada aktivitas yang tercatat sesuai filter.</div>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php $no = (int) $meta['from'] - 1; ?>
                <?php foreach ($list['rows'] as $row): ?>
                    <?php $no++; ?>
                    <tr>
                        <td><?= $no ?></td>
                        <td class="text-nowrap small"><?= e(datetime_id($row['created_at'])) ?></td>
                        <td class="small">
                            <?php if (!empty($row['admin_nama'])): ?>
                                <span class="fw-semibold"><?= e($row['admin_nama']) ?></span>
                                <div class="text-muted" style="font-size:.72rem;">@<?= e($row['admin_username']) ?></div>
                            <?php else: ?>
                                <span class="text-muted">Publik / Sistem</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge text-bg-light border fw-semibold"><?= e(log_aksi_label($row['aksi'])) ?></span>
                        </td>
                        <td class="small text-muted">
                            <?= e($row['tabel'] ?: '-') ?><?= $row['id_data'] !== null ? ' #' . (int) $row['id_data'] : '' ?>
                        </td>
                        <td class="small"><?= e($row['keterangan'] ?: '-') ?></td>
                        <td class="small text-muted text-nowrap"><?= e($row['ip_address'] ?: '-') ?></td>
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
