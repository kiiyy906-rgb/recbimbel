<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$f = laporan_filter([
    'id_periode' => get_int('id_periode'),
    'dari'       => get('dari'),
    'sampai'     => get('sampai'),
]);
$deskripsiFilter = laporan_deskripsi_filter($f);

$query = array_filter([
    'id_periode' => $f['id_periode'] ?: '',
    'dari'       => $f['dari'],
    'sampai'     => $f['sampai'],
], fn($v) => $v !== '' && $v !== null);

// ---------------------------------------------------------------------
// Export CSV (semua baris sesuai filter, tanpa paginasi)
// ---------------------------------------------------------------------
if (get('aksi') === 'export') {
    $rows = laporan_pendaftaran_rows($f);
    $csv = [];
    foreach ($rows as $i => $r) {
        $csv[] = [
            $i + 1,
            $r['no_pendaftaran'],
            $r['tanggal_daftar'],
            $r['tahun_ajaran'],
            $r['semester'],
            $r['jalur'],
            $r['kategori'],
            $r['nama_calon'],
            $r['jenjang'],
            $r['kode_siswa'] ?: '-',
            (float) $r['biaya'],
            $r['status'],
        ];
    }
    log_aktivitas('export_laporan', 'laporan', null,
        'Export CSV laporan pendaftaran (' . count($csv) . ' baris): ' . $deskripsiFilter);
    csv_download(
        'laporan_pendaftaran_' . date('Ymd_His') . '.csv',
        ['No', 'No. Pendaftaran', 'Tanggal Daftar', 'Tahun Ajaran', 'Semester', 'Jalur', 'Kategori', 'Nama Calon', 'Jenjang', 'Kode Siswa', 'Biaya', 'Status'],
        $csv
    );
}

$cetak = get('cetak') === '1';
$total = laporan_pendaftaran_total($f);
$ringkasan = laporan_pendaftaran_ringkasan($f);
$meta = null;
if ($cetak) {
    $rows = laporan_pendaftaran_rows($f);
} else {
    $page = max(1, get_int('page', 1));
    $meta = pagination_meta($total, PER_PAGE, $page);
    $rows = laporan_pendaftaran_rows($f, PER_PAGE, $meta['offset']);
}

$urlDasar = admin_url('laporan/pendaftaran.php');
$urlCetak = $urlDasar . '?' . http_build_query($query + ['cetak' => 1]);
$urlExport = $urlDasar . '?' . http_build_query($query + ['aksi' => 'export']);

$periodeList = periode_all();
$judulLaporan = 'Laporan Pendaftaran';
$pageTitle = 'Laporan Pendaftaran';
$active = 'laporan-pendaftaran';
require VIEW_PATH . '/admin_header.php';
require VIEW_PATH . '/laporan_print.php';
?>

<div class="no-print">
    <?php foreach ($f['peringatan'] as $w): ?>
        <div class="alert alert-warning py-2 small"><i class="bi bi-exclamation-triangle me-1"></i><?= e($w) ?></div>
    <?php endforeach; ?>

    <div class="card mb-3">
        <div class="card-body">
            <form method="get" action="<?= e($urlDasar) ?>" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="id_periode" class="form-label">Periode</label>
                    <select class="form-select" id="id_periode" name="id_periode">
                        <option value="">Semua periode</option>
                        <?php foreach ($periodeList as $p): ?>
                            <option value="<?= (int) $p['id_periode'] ?>" <?= selected($p['id_periode'], $f['id_periode']) ?>>
                                <?= e($p['tahun_ajaran']) ?> - <?= e($p['semester']) ?><?= (int) $p['aktif'] === 1 ? ' (aktif)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 col-6">
                    <label for="dari" class="form-label">Tanggal Daftar (dari)</label>
                    <input type="date" class="form-control" id="dari" name="dari" value="<?= e($f['dari']) ?>">
                </div>
                <div class="col-md-3 col-6">
                    <label for="sampai" class="form-label">Sampai</label>
                    <input type="date" class="form-control" id="sampai" name="sampai" value="<?= e($f['sampai']) ?>">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-secondary flex-grow-1"><i class="bi bi-funnel"></i> Filter</button>
                    <?php if ($query): ?>
                        <a href="<?= e($urlDasar) ?>" class="btn btn-light border" title="Reset filter"><i class="bi bi-x-lg"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="text-muted small">
            <i class="bi bi-funnel me-1"></i><?= e($deskripsiFilter) ?> &middot; <strong><?= angka($total) ?></strong> pendaftaran
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= e($urlCetak) ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                <i class="bi bi-printer me-1"></i> Cetak / PDF
            </a>
            <a href="<?= e($urlExport) ?>" class="btn btn-outline-brand">
                <i class="bi bi-filetype-csv me-1"></i> Export CSV
            </a>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-label">Jumlah Pendaftaran</div>
                <div class="stat-value"><?= angka($ringkasan['jumlah']) ?></div>
                <div class="small text-muted">Baru <?= angka($ringkasan['baru']) ?> &middot; Lama <?= angka($ringkasan['lama']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-label">Terverifikasi</div>
                <div class="stat-value text-success"><?= angka($ringkasan['terverifikasi']) ?></div>
                <div class="small text-muted">Online <?= angka($ringkasan['online']) ?> &middot; Langsung <?= angka($ringkasan['langsung']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-label">Menunggu / Dibatalkan</div>
                <div class="stat-value"><?= angka($ringkasan['menunggu']) ?> <span class="fs-6 fw-normal text-muted">/ <?= angka($ringkasan['dibatalkan']) ?></span></div>
                <div class="small text-muted">menunggu pembayaran / dibatalkan</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-label">Total Biaya Pendaftaran</div>
                <div class="stat-value"><?= rupiah($ringkasan['total_biaya_terverifikasi']) ?></div>
                <div class="small text-muted">terverifikasi &middot; seluruh data: <?= rupiah($ringkasan['total_biaya']) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-file-earmark-text me-1 text-brand"></i> <?= e($judulLaporan) ?></span>
        <span class="small text-muted"><?= e($deskripsiFilter) ?></span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>No</th>
                    <th>No. Pendaftaran</th>
                    <th>Tanggal Daftar</th>
                    <th>Periode</th>
                    <th>Jalur</th>
                    <th>Kategori</th>
                    <th>Nama Calon</th>
                    <th>Jenjang</th>
                    <th>Kode Siswa</th>
                    <th class="text-end">Biaya</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="11">
                            <div class="empty-state"><i class="bi bi-file-earmark-x"></i>Belum ada data pendaftaran sesuai filter.</div>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php $no = $cetak ? 0 : (int) $meta['from'] - 1; ?>
                <?php foreach ($rows as $r): ?>
                    <?php $no++; ?>
                    <tr>
                        <td><?= $no ?></td>
                        <td class="fw-semibold">
                            <a href="<?= e(admin_url('pendaftaran/detail.php?id=' . (int) $r['id_pendaftaran'])) ?>" class="text-dark">
                                <?= e($r['no_pendaftaran']) ?>
                            </a>
                        </td>
                        <td class="text-nowrap"><?= e(datetime_id($r['tanggal_daftar'])) ?></td>
                        <td class="text-nowrap"><?= e($r['tahun_ajaran']) ?> &middot; <?= e($r['semester']) ?></td>
                        <td><?= e(ucfirst($r['jalur'])) ?></td>
                        <td><?= e(ucfirst($r['kategori'])) ?></td>
                        <td><?= e($r['nama_calon']) ?></td>
                        <td><?= e($r['jenjang']) ?></td>
                        <td><?= e($r['kode_siswa'] ?: '-') ?></td>
                        <td class="text-end text-nowrap"><?= rupiah($r['biaya']) ?></td>
                        <td><?= status_badge($r['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <?php if ($rows): ?>
                <tfoot>
                    <tr class="fw-bold table-light">
                        <td colspan="9" class="text-end">Total Biaya (sesuai filter)</td>
                        <td class="text-end text-nowrap"><?= rupiah($ringkasan['total_biaya']) ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
    <?php if (!$cetak && $meta['total'] > 0): ?>
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2 border-top no-print">
            <span class="text-muted small">Menampilkan <?= $meta['from'] ?>-<?= $meta['to'] ?> dari <?= $meta['total'] ?> data</span>
            <?= pagination_links($meta, $query) ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($cetak): ?>
    <div class="mt-4 pt-2 text-muted small print-only">
        Catatan: Total biaya pada laporan ini mencakup seluruh pendaftaran sesuai filter (termasuk yang belum terverifikasi
        atau dibatalkan). Total biaya terverifikasi: <strong><?= rupiah($ringkasan['total_biaya_terverifikasi']) ?></strong>.
    </div>
    <script>window.addEventListener('load', function () { window.print(); });</script>
<?php endif; ?>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
