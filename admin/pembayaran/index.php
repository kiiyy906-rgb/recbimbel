<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$filter = [
    'jenis'      => get('jenis'),
    'id_periode' => get_int('id_periode'),
    'q'          => get('q'),
];
if (!in_array($filter['jenis'], ['pendaftaran', 'program'], true)) {
    $filter['jenis'] = '';
}

$periodeList = periode_all();
$page = max(1, get_int('page', 1));
$perPage = PER_PAGE;
$total = pembayaran_list($filter, 1, 0)['total'];
$meta = pagination_meta($total, $perPage, $page);
$list = pembayaran_list($filter, $perPage, $meta['offset']);
$ringkasan = pembayaran_total_list($filter);

$query = array_filter([
    'jenis'      => $filter['jenis'],
    'id_periode' => $filter['id_periode'] ?: '',
    'q'          => $filter['q'],
], fn($v) => $v !== '' && $v !== null);

$pageTitle = 'Pembayaran';
$active = 'pembayaran';
require VIEW_PATH . '/admin_header.php';
?>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-brand-soft text-brand"><i class="bi bi-cash-stack"></i></div>
                <div>
                    <div class="stat-label">Total Terverifikasi <?= $query ? '(sesuai filter)' : '' ?></div>
                    <div class="stat-value"><?= rupiah($ringkasan['total']) ?></div>
                    <div class="small text-muted"><?= angka($ringkasan['jumlah']) ?> transaksi</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-clipboard-check"></i></div>
                <div>
                    <div class="stat-label">Pembayaran Pendaftaran</div>
                    <div class="stat-value"><?= rupiah($ringkasan['pendaftaran']) ?></div>
                    <div class="small text-muted">biaya pendaftaran / daftar ulang</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-mortarboard"></i></div>
                <div>
                    <div class="stat-label">Pembayaran Program</div>
                    <div class="stat-value"><?= rupiah($ringkasan['program']) ?></div>
                    <div class="small text-muted">semester &amp; harian</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="get" action="<?= e(admin_url('pembayaran/index.php')) ?>" class="d-flex flex-wrap gap-2">
        <input type="text" class="form-control" name="q" value="<?= e($filter['q']) ?>" placeholder="Cari no. kuitansi / nama siswa..." style="min-width:230px;">
        <select name="jenis" class="form-select" style="width:auto;">
            <option value="">Semua jenis</option>
            <option value="pendaftaran" <?= selected('pendaftaran', $filter['jenis']) ?>>Pendaftaran</option>
            <option value="program" <?= selected('program', $filter['jenis']) ?>>Program</option>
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
            <a href="<?= e(admin_url('pembayaran/index.php')) ?>" class="btn btn-light border">Reset</a>
        <?php endif; ?>
    </form>
    <a href="<?= e(admin_url('pembayaran/tambah.php')) ?>" class="btn btn-brand">
        <i class="bi bi-plus-lg me-1"></i> Catat Pembayaran Program
    </a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Tanggal Bayar</th>
                    <th>No. Kuitansi</th>
                    <th>Nama</th>
                    <th>Jenis</th>
                    <th>Referensi</th>
                    <th>Metode</th>
                    <th class="text-end">Jumlah</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$list['rows']): ?>
                    <tr><td colspan="8"><div class="empty-state"><i class="bi bi-receipt"></i>Data pembayaran tidak ditemukan.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($list['rows'] as $row): ?>
                    <tr>
                        <td><?= e(tanggal_id($row['tanggal_bayar'])) ?></td>
                        <td class="fw-semibold"><?= e($row['no_kuitansi']) ?></td>
                        <td>
                            <span class="fw-semibold"><?= e($row['nama_siswa'] ?: '-') ?></span>
                            <div class="text-muted" style="font-size:.72rem;"><?= e($row['tahun_ajaran'] ?: '-') ?> &middot; <?= e($row['semester'] ?: '-') ?></div>
                        </td>
                        <td>
                            <span class="badge <?= $row['jenis'] === 'pendaftaran' ? 'text-bg-primary' : 'text-bg-success' ?>">
                                <?= $row['jenis'] === 'pendaftaran' ? 'Pendaftaran' : 'Program' ?>
                            </span>
                        </td>
                        <td class="small">
                            <?php if ($row['jenis'] === 'program'): ?>
                                <?= e($row['nama_program'] ?: 'Program') ?>
                                <?php if (!empty($row['tanggal_pertemuan'])): ?>
                                    <div class="text-muted" style="font-size:.72rem;">Pertemuan: <?= e(tanggal_id($row['tanggal_pertemuan'])) ?></div>
                                <?php endif; ?>
                            <?php else: ?>
                                Pendaftaran <?= e($row['no_pendaftaran'] ?: '') ?>
                            <?php endif; ?>
                        </td>
                        <td><?= e(metode_label($row['metode'])) ?></td>
                        <td class="text-end fw-semibold"><?= rupiah($row['jumlah']) ?></td>
                        <td class="text-end text-nowrap">
                            <?php if ($row['jenis'] === 'program' && $row['id_riwayat']): ?>
                                <a href="<?= e(admin_url('riwayat/detail.php?id=' . (int) $row['id_riwayat'])) ?>"
                                   class="btn btn-sm btn-outline-secondary" title="Detail program siswa"><i class="bi bi-diagram-3"></i></a>
                            <?php elseif ($row['id_pendaftaran']): ?>
                                <a href="<?= e(admin_url('pendaftaran/detail.php?id=' . (int) $row['id_pendaftaran'])) ?>"
                                   class="btn btn-sm btn-outline-secondary" title="Detail pendaftaran"><i class="bi bi-clipboard-check"></i></a>
                            <?php endif; ?>
                            <a href="<?= e(admin_url('pembayaran/cetak.php?id=' . (int) $row['id_pembayaran'])) ?>"
                               target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak kuitansi"><i class="bi bi-printer"></i> Kuitansi</a>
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
