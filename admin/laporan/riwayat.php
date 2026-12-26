<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$f = laporan_filter([
    'id_periode' => get_int('id_periode'),
    'id_program' => get_int('id_program'),
    'status'     => get('status'),
]);
$deskripsiFilter = laporan_deskripsi_filter($f, false);

$query = array_filter([
    'id_periode' => $f['id_periode'] ?: '',
    'id_program' => $f['id_program'] ?: '',
    'status'     => $f['status'],
], fn($v) => $v !== '' && $v !== null);

// ---------------------------------------------------------------------
// Export CSV (semua baris sesuai filter)
// ---------------------------------------------------------------------
if (get('aksi') === 'export') {
    $rows = laporan_riwayat_rows($f);
    $csv = [];
    foreach ($rows as $i => $r) {
        $sisa = $r['paket'] === 'semester' ? max(0, (float) $r['tarif'] - (float) $r['total_dibayar']) : '';
        $csv[] = [
            $i + 1,
            $r['kode_siswa'],
            $r['nama_lengkap'],
            $r['tahun_ajaran'],
            $r['semester'],
            $r['nama_program'],
            $r['jenis_kelas'],
            $r['paket'],
            (float) $r['tarif'],
            (float) $r['total_dibayar'],
            $sisa === '' ? '' : (float) $sisa,
            $r['status'],
        ];
    }
    log_aktivitas('export_laporan', 'laporan', null,
        'Export CSV laporan program siswa (' . count($csv) . ' baris): ' . $deskripsiFilter);
    csv_download(
        'laporan_program_siswa_' . date('Ymd_His') . '.csv',
        ['No', 'Kode Siswa', 'Nama Siswa', 'Tahun Ajaran', 'Semester', 'Program', 'Jenis Kelas', 'Paket', 'Tarif', 'Total Dibayar', 'Sisa Tagihan (Semester)', 'Status'],
        $csv
    );
}

$cetak = get('cetak') === '1';
$total = laporan_riwayat_total($f);
$ringkasan = laporan_riwayat_ringkasan($f);
$meta = null;
if ($cetak) {
    $rows = laporan_riwayat_rows($f);
} else {
    $page = max(1, get_int('page', 1));
    $meta = pagination_meta($total, PER_PAGE, $page);
    $rows = laporan_riwayat_rows($f, PER_PAGE, $meta['offset']);
}

$urlDasar = admin_url('laporan/riwayat.php');
$urlCetak = $urlDasar . '?' . http_build_query($query + ['cetak' => 1]);
$urlExport = $urlDasar . '?' . http_build_query($query + ['aksi' => 'export']);

$periodeList = periode_all();
$programList = program_all();
$judulLaporan = 'Laporan Program Siswa';
$pageTitle = 'Laporan Program Siswa';
$active = 'laporan-riwayat';
require VIEW_PATH . '/admin_header.php';
require VIEW_PATH . '/laporan_print.php';
?>

<div class="no-print">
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
                <div class="col-md-3">
                    <label for="id_program" class="form-label">Program</label>
                    <select class="form-select" id="id_program" name="id_program">
                        <option value="">Semua program</option>
                        <?php foreach ($programList as $p): ?>
                            <option value="<?= (int) $p['id_program'] ?>" <?= selected($p['id_program'], $f['id_program']) ?>>
                                <?= e($p['nama_program']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="status" class="form-label">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">Semua status</option>
                        <?php foreach (['aktif', 'selesai', 'pindah', 'berhenti'] as $st): ?>
                            <option value="<?= e($st) ?>" <?= selected($st, $f['status']) ?>><?= e(ucfirst($st)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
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
            <i class="bi bi-funnel me-1"></i><?= e($deskripsiFilter) ?> &middot; <strong><?= angka($total) ?></strong> program siswa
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
                <div class="stat-label">Jumlah Program Siswa</div>
                <div class="stat-value"><?= angka($ringkasan['jumlah']) ?></div>
                <div class="small text-muted">Semester <?= angka($ringkasan['semester']) ?> &middot; Harian <?= angka($ringkasan['harian']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-label">Total Tarif</div>
                <div class="stat-value"><?= rupiah($ringkasan['total_tarif']) ?></div>
                <div class="small text-muted">nilai tarif yang disalin saat program dipilih</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-label">Total Dibayar</div>
                <div class="stat-value text-success"><?= rupiah($ringkasan['total_dibayar']) ?></div>
                <div class="small text-muted">pembayaran terverifikasi</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-label">Tunggakan Semester</div>
                <div class="stat-value text-danger"><?= rupiah($ringkasan['tunggakan']) ?></div>
                <div class="small text-muted">Lunas <?= angka($ringkasan['lunas']) ?> dari <?= angka($ringkasan['semester']) ?> paket semester</div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-file-earmark-bar-graph me-1 text-brand"></i> <?= e($judulLaporan) ?></span>
        <span class="small text-muted"><?= e($deskripsiFilter) ?></span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Siswa</th>
                    <th>Nama Siswa</th>
                    <th>Periode</th>
                    <th>Program</th>
                    <th>Jenis Kelas</th>
                    <th>Paket</th>
                    <th class="text-end">Tarif</th>
                    <th class="text-end">Total Dibayar</th>
                    <th class="text-end">Sisa Tagihan</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="11">
                            <div class="empty-state"><i class="bi bi-diagram-3"></i>Belum ada program siswa sesuai filter.</div>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php $no = $cetak ? 0 : (int) $meta['from'] - 1; ?>
                <?php foreach ($rows as $r): ?>
                    <?php
                    $no++;
                    $isSemester = $r['paket'] === 'semester';
                    $tarif = (float) $r['tarif'];
                    $dibayar = (float) $r['total_dibayar'];
                    $sisa = max(0, $tarif - $dibayar);
                    $lunas = $isSemester && $sisa <= 0.009;
                    ?>
                    <tr>
                        <td><?= $no ?></td>
                        <td><?= e($r['kode_siswa']) ?></td>
                        <td class="fw-semibold"><?= e($r['nama_lengkap']) ?></td>
                        <td class="text-nowrap"><?= e($r['tahun_ajaran']) ?> &middot; <?= e($r['semester']) ?></td>
                        <td><?= e($r['nama_program']) ?></td>
                        <td><?= e(ucfirst($r['jenis_kelas'])) ?></td>
                        <td><?= e(ucfirst($r['paket'])) ?></td>
                        <td class="text-end text-nowrap"><?= rupiah($tarif) ?></td>
                        <td class="text-end text-nowrap fw-semibold"><?= rupiah($dibayar) ?></td>
                        <td class="text-end text-nowrap">
                            <?php if (!$isSemester): ?>
                                <span class="text-muted">-</span>
                            <?php elseif ($lunas): ?>
                                <span class="badge text-bg-success">Lunas</span>
                            <?php else: ?>
                                <?= rupiah($sisa) ?>
                            <?php endif; ?>
                        </td>
                        <td><?= status_badge($r['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <?php if ($rows): ?>
                <tfoot>
                    <tr class="fw-bold table-light">
                        <td colspan="7" class="text-end">Total (sesuai filter)</td>
                        <td class="text-end text-nowrap"><?= rupiah($ringkasan['total_tarif']) ?></td>
                        <td class="text-end text-nowrap"><?= rupiah($ringkasan['total_dibayar']) ?></td>
                        <td class="text-end text-nowrap"><?= rupiah($ringkasan['tunggakan']) ?></td>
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
        Catatan: Kolom Sisa Tagihan hanya berlaku untuk paket semester; paket harian dibayar per pertemuan sebesar tarif.
        Total tarif dan total dibayar mencakup seluruh program siswa sesuai filter.
    </div>
    <script>window.addEventListener('load', function () { window.print(); });</script>
<?php endif; ?>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
