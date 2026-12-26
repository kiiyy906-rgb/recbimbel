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
// Export CSV (semua baris terverifikasi sesuai filter)
// ---------------------------------------------------------------------
if (get('aksi') === 'export') {
    $rows = laporan_pembayaran_rows($f);
    $csv = [];
    foreach ($rows as $i => $r) {
        $csv[] = [
            $i + 1,
            $r['no_kuitansi'],
            $r['tanggal_bayar'],
            $r['jenis'],
            $r['nama_siswa'] ?: '-',
            $r['tahun_ajaran'] ?: '-',
            $r['semester'] ?: '-',
            $r['metode'],
            (float) $r['jumlah'],
            $r['status'],
        ];
    }
    log_aktivitas('export_laporan', 'laporan', null,
        'Export CSV laporan pembayaran (' . count($csv) . ' baris): ' . $deskripsiFilter);
    csv_download(
        'laporan_pembayaran_' . date('Ymd_His') . '.csv',
        ['No', 'No. Kuitansi', 'Tanggal Bayar', 'Jenis', 'Nama Siswa', 'Tahun Ajaran', 'Semester', 'Metode', 'Jumlah', 'Status'],
        $csv
    );
}

$cetak = get('cetak') === '1';
$total = laporan_pembayaran_total($f);
$ringkasan = laporan_pembayaran_ringkasan($f);
$meta = null;
if ($cetak) {
    $rows = laporan_pembayaran_rows($f);
} else {
    $page = max(1, get_int('page', 1));
    $meta = pagination_meta($total, PER_PAGE, $page);
    $rows = laporan_pembayaran_rows($f, PER_PAGE, $meta['offset']);
}

$urlDasar = admin_url('laporan/pembayaran.php');
$urlCetak = $urlDasar . '?' . http_build_query($query + ['cetak' => 1]);
$urlExport = $urlDasar . '?' . http_build_query($query + ['aksi' => 'export']);

$periodeList = periode_all();
$judulLaporan = 'Laporan Pembayaran';
$pageTitle = 'Laporan Pembayaran';
$active = 'laporan-pembayaran';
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
                    <label for="dari" class="form-label">Tanggal Bayar (dari)</label>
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
            <i class="bi bi-funnel me-1"></i><?= e($deskripsiFilter) ?> &middot; <strong><?= angka($total) ?></strong> transaksi terverifikasi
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
                <div class="stat-label">Total Pembayaran</div>
                <div class="stat-value"><?= rupiah($ringkasan['total']) ?></div>
                <div class="small text-muted"><?= angka($ringkasan['jumlah']) ?> transaksi terverifikasi</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-label">Total per Jenis: Pendaftaran</div>
                <div class="stat-value text-primary"><?= rupiah($ringkasan['pendaftaran']) ?></div>
                <div class="small text-muted"><?= angka($ringkasan['jumlah_pendaftaran']) ?> transaksi</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-label">Total per Jenis: Program</div>
                <div class="stat-value text-success"><?= rupiah($ringkasan['program']) ?></div>
                <div class="small text-muted"><?= angka($ringkasan['jumlah_program']) ?> transaksi</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-label">Per Metode Bayar</div>
                <div class="small">
                    <div class="d-flex justify-content-between"><span class="text-muted">Tunai</span><span class="fw-semibold"><?= rupiah($ringkasan['tunai']) ?></span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Transfer</span><span class="fw-semibold"><?= rupiah($ringkasan['transfer']) ?></span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">QRIS</span><span class="fw-semibold"><?= rupiah($ringkasan['qris']) ?></span></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-file-earmark-spreadsheet me-1 text-brand"></i> <?= e($judulLaporan) ?> <span class="badge text-bg-light border ms-1">terverifikasi</span></span>
        <span class="small text-muted"><?= e($deskripsiFilter) ?></span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal Bayar</th>
                    <th>No. Kuitansi</th>
                    <th>Jenis</th>
                    <th>Nama Siswa</th>
                    <th>Periode</th>
                    <th>Metode</th>
                    <th class="text-end">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state"><i class="bi bi-receipt"></i>Belum ada pembayaran terverifikasi sesuai filter.</div>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php $no = $cetak ? 0 : (int) $meta['from'] - 1; ?>
                <?php foreach ($rows as $r): ?>
                    <?php $no++; ?>
                    <tr>
                        <td><?= $no ?></td>
                        <td class="text-nowrap"><?= e(tanggal_id($r['tanggal_bayar'])) ?></td>
                        <td class="fw-semibold">
                            <a href="<?= e(admin_url('pembayaran/cetak.php?id=' . (int) $r['id_pembayaran'])) ?>" target="_blank" rel="noopener" class="text-dark">
                                <?= e($r['no_kuitansi']) ?>
                            </a>
                        </td>
                        <td>
                            <span class="badge <?= $r['jenis'] === 'pendaftaran' ? 'text-bg-primary' : 'text-bg-success' ?>">
                                <?= $r['jenis'] === 'pendaftaran' ? 'Pendaftaran' : 'Program' ?>
                            </span>
                            <?php if ($r['jenis'] === 'program' && !empty($r['tanggal_pertemuan'])): ?>
                                <div class="text-muted" style="font-size:.72rem;">Pertemuan: <?= e(tanggal_id($r['tanggal_pertemuan'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= e($r['nama_siswa'] ?: '-') ?></td>
                        <td class="text-nowrap"><?= e($r['tahun_ajaran'] ?: '-') ?> &middot; <?= e($r['semester'] ?: '-') ?></td>
                        <td><?= e(metode_label($r['metode'])) ?></td>
                        <td class="text-end text-nowrap fw-semibold"><?= rupiah($r['jumlah']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <?php if ($rows): ?>
                <tfoot>
                    <tr class="fw-bold table-light">
                        <td colspan="7" class="text-end">Total Pembayaran Terverifikasi (sesuai filter)</td>
                        <td class="text-end text-nowrap"><?= rupiah($ringkasan['total']) ?></td>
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
        Catatan: Laporan ini hanya memuat pembayaran berstatus <strong>terverifikasi</strong>.
        Rincian per jenis: Pendaftaran <strong><?= rupiah($ringkasan['pendaftaran']) ?></strong> (<?= angka($ringkasan['jumlah_pendaftaran']) ?> transaksi) &middot;
        Program <strong><?= rupiah($ringkasan['program']) ?></strong> (<?= angka($ringkasan['jumlah_program']) ?> transaksi).
    </div>
    <script>window.addEventListener('load', function () { window.print(); });</script>
<?php endif; ?>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
