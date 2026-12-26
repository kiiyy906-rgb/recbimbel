<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$id = get_int('id');
$row = $id ? riwayat_by_id($id) : null;
if ($row === null) {
    not_found('Data program siswa tidak ditemukan.');
}

if (is_post()) {
    require_csrf();
    if (post('action') === 'hapus') {
        try {
            riwayat_hapus($id);
            log_aktivitas('hapus_program_siswa', 'riwayat_program', $id,
                'Hapus program siswa ' . $row['kode_siswa'] . ' - ' . $row['nama_program']);
            flash('success', 'Program siswa berhasil dihapus.');
            redirect(admin_url('riwayat/index.php'));
        } catch (BisnisException $e) {
            flash('danger', $e->getMessage());
        } catch (Throwable $e) {
            error_log('[REC] hapus program siswa: ' . $e->getMessage());
            flash('danger', 'Program siswa gagal dihapus karena kendala sistem.');
        }
        redirect(admin_url('riwayat/detail.php?id=' . $id));
    }
}

$pembayaran = pembayaran_by_riwayat($id);
$totalDibayar = pembayaran_total_riwayat($id);
$tarif = (float) $row['tarif'];
$sisa = max(0, $tarif - $totalDibayar);
$isSemester = $row['paket'] === 'semester';
$isHarian = $row['paket'] === 'harian';
$lunas = $isSemester && $sisa <= 0.009;
$statusDitutup = in_array($row['status'], ['berhenti', 'pindah'], true);
$bolehBayar = !$statusDitutup && !$lunas;
$persen = $tarif > 0 ? min(100, (int) round($totalDibayar / $tarif * 100)) : 0;

$pageTitle = 'Detail Program Siswa';
$active = 'riwayat';
require VIEW_PATH . '/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="<?= e(admin_url('riwayat/index.php')) ?>" class="btn btn-light border btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Daftar Program Siswa
    </a>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(admin_url('riwayat/edit.php?id=' . $id)) ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-pencil me-1"></i> Edit Status
        </a>
        <?php if (!$pembayaran): ?>
            <form method="post" action="<?= e(admin_url('riwayat/detail.php?id=' . $id)) ?>" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="hapus">
                <button type="submit" class="btn btn-outline-danger btn-sm"
                        data-confirm="Hapus program <?= e($row['nama_program']) ?> untuk <?= e($row['nama_lengkap']) ?>? Tindakan ini tidak dapat dibatalkan.">
                    <i class="bi bi-trash me-1"></i> Hapus Program
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-diagram-3 me-1 text-brand"></i> <?= e($row['nama_program']) ?></span>
                <?= status_badge($row['status']) ?>
            </div>
            <div class="card-body">
                <dl class="row detail-list mb-0">
                    <div class="col-sm-6">
                        <dt>Siswa</dt>
                        <dd>
                            <a href="<?= e(admin_url('siswa/detail.php?id=' . (int) $row['id_siswa'])) ?>" class="fw-semibold">
                                <?= e($row['nama_lengkap']) ?>
                            </a>
                            <span class="text-muted">(<?= e($row['kode_siswa']) ?>)</span>
                            <?php if ($row['status_siswa'] !== 'aktif'): ?>
                                <span class="badge text-bg-secondary ms-1">siswa nonaktif</span>
                            <?php endif; ?>
                        </dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Periode</dt>
                        <dd><?= e($row['tahun_ajaran']) ?> &middot; <?= e($row['semester']) ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Kelas</dt>
                        <dd>
                            <?= e($row['nama_kelas'] ?: '-') ?>
                            <?php if (!empty($row['nama_kelas']) && !empty($row['hari'])): ?>
                                <div class="small text-muted"><?= e($row['hari']) ?><?= $row['jam_mulai'] ? ', ' . e(jam_rentang($row['jam_mulai'], $row['jam_selesai'])) : '' ?></div>
                            <?php endif; ?>
                        </dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Jenis Kelas / Paket</dt>
                        <dd><?= e(ucfirst($row['jenis_kelas'])) ?> / <?= e(ucfirst($row['paket'])) ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Tarif (disalin saat dipilih)</dt>
                        <dd class="fw-bold"><?= rupiah($tarif) ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Tanggal Mulai</dt>
                        <dd><?= e($row['tanggal_mulai'] ? tanggal_id($row['tanggal_mulai']) : '-') ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Dipilih Oleh</dt>
                        <dd><?= e($row['admin_nama'] ?: '-') ?>, <?= e(datetime_id($row['created_at'])) ?></dd>
                    </div>
                    <div class="col-12">
                        <dt>Catatan</dt>
                        <dd class="mb-0"><?= e($row['catatan'] ?: '-') ?></dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="card" id="pembayaran">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-cash-stack me-1 text-brand"></i> Riwayat Pembayaran Program</span>
                <span class="badge text-bg-light border"><?= count($pembayaran) ?> transaksi</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal Bayar</th>
                            <th>No. Kuitansi</th>
                            <?php if ($isHarian): ?><th>Tanggal Pertemuan</th><?php endif; ?>
                            <th>Metode</th>
                            <th class="text-end">Jumlah</th>
                            <th>Keterangan</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$pembayaran): ?>
                            <tr>
                                <td colspan="<?= $isHarian ? 7 : 6 ?>">
                                    <div class="empty-state py-4"><i class="bi bi-receipt"></i>Belum ada pembayaran untuk program ini.</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($pembayaran as $b): ?>
                            <tr>
                                <td><?= e(tanggal_id($b['tanggal_bayar'])) ?></td>
                                <td class="fw-semibold"><?= e($b['no_kuitansi']) ?></td>
                                <?php if ($isHarian): ?>
                                    <td><?= e($b['tanggal_pertemuan'] ? tanggal_id($b['tanggal_pertemuan']) : '-') ?></td>
                                <?php endif; ?>
                                <td><?= e(metode_label($b['metode'])) ?></td>
                                <td class="text-end fw-semibold"><?= rupiah($b['jumlah']) ?></td>
                                <td class="small text-muted">
                                    <?= e($b['keterangan'] ?: '-') ?>
                                    <?php if (!empty($b['admin_nama'])): ?>
                                        <div style="font-size:.72rem;">oleh <?= e($b['admin_nama']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="<?= e(admin_url('pembayaran/cetak.php?id=' . (int) $b['id_pembayaran'])) ?>"
                                       target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak kuitansi">
                                        <i class="bi bi-printer"></i> Kuitansi
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-wallet2 me-1 text-brand"></i> Ringkasan Pembayaran</div>
            <div class="card-body">
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted small">Tarif Program</span>
                    <span class="fw-semibold"><?= rupiah($tarif) ?></span>
                </div>
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted small">Total Dibayar</span>
                    <span class="fw-bold text-brand"><?= rupiah($totalDibayar) ?></span>
                </div>
                <div class="progress my-2" style="height:8px;" role="progressbar" aria-label="Progres pembayaran"
                     aria-valuenow="<?= $persen ?>" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar bg-success" style="width: <?= $persen ?>%;"></div>
                </div>

                <?php if ($isSemester): ?>
                    <div class="d-flex justify-content-between py-1 border-top">
                        <span class="text-muted small">Sisa Tagihan</span>
                        <?php if ($lunas): ?>
                            <span class="badge text-bg-success">Lunas</span>
                        <?php else: ?>
                            <span class="fw-bold text-danger"><?= rupiah($sisa) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="small text-muted mt-2">
                        Paket semester dapat dibayar beberapa kali (cicilan) hingga total mencapai tarif.
                    </div>
                <?php else: ?>
                    <div class="d-flex justify-content-between py-1 border-top">
                        <span class="text-muted small">Pertemuan Tercatat</span>
                        <span class="fw-bold"><?= count($pembayaran) ?> pertemuan</span>
                    </div>
                    <div class="small text-muted mt-2">
                        Paket harian dicatat satu kali untuk setiap tanggal pertemuan sebesar
                        <?= rupiah($tarif) ?> per pertemuan.
                    </div>
                <?php endif; ?>

                <?php if ($statusDitutup): ?>
                    <div class="alert alert-warning small mt-3 mb-0">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Program berstatus <strong><?= e($row['status']) ?></strong>, sehingga tidak dapat menerima pembayaran baru.
                    </div>
                <?php elseif ($bolehBayar): ?>
                    <a href="<?= e(admin_url('pembayaran/tambah.php?id_riwayat=' . $id)) ?>" class="btn btn-brand w-100 mt-3">
                        <i class="bi bi-plus-circle me-1"></i> Catat Pembayaran
                    </a>
                <?php else: ?>
                    <div class="alert alert-success small mt-3 mb-0">
                        <i class="bi bi-check-circle me-1"></i> Program paket semester ini sudah lunas.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
