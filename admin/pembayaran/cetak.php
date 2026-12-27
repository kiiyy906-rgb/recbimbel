<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$id = get_int('id');
$b = $id ? pembayaran_by_id($id) : null;
if ($b === null) {
    not_found('Data pembayaran tidak ditemukan.');
}

$pengaturan = pengaturan_all(true);
$admin = admin_user();

$isPendaftaran = $b['jenis'] === 'pendaftaran';
$kembaliUrl = $isPendaftaran && $b['id_pendaftaran']
    ? admin_url('pendaftaran/detail.php?id=' . (int) $b['id_pendaftaran'])
    : ($b['id_riwayat'] ? admin_url('riwayat/detail.php?id=' . (int) $b['id_riwayat']) : admin_url('pembayaran/index.php'));

$totalProgram = null;
$sisaProgram = null;
if (!$isPendaftaran && $b['id_riwayat']) {
    $totalProgram = pembayaran_total_riwayat_sampai((int) $b['id_riwayat'], (string) $b['tanggal_bayar'], (int) $b['id_pembayaran']);
    if ($b['paket'] === 'semester') {
        $sisaProgram = max(0, (float) $b['tarif_program'] - $totalProgram);
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kuitansi <?= e($b['no_kuitansi']) ?> &middot; <?= e(APP_SHORT) ?></title>
    <link rel="icon" type="image/png" sizes="64x64" href="<?= e(asset('img/favicon.png')) ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="no-print d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <a href="<?= e($kembaliUrl) ?>" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
        <button type="button" class="btn btn-brand btn-sm" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Cetak
        </button>
    </div>

    <div class="kuitansi" style="max-width:800px;">
        <div class="kuitansi-head d-flex justify-content-between align-items-start gap-3 flex-wrap">
            <div class="d-flex align-items-center gap-2">
                <img class="brand-logo" src="<?= e(asset('img/logo-rec.jpg')) ?>" alt="" width="42" height="42">
                <div>
                    <div class="fw-bold"><?= e($pengaturan['nama_bimbel'] ?? APP_SHORT) ?></div>
                    <div class="small text-muted" style="max-width:360px;"><?= e($pengaturan['alamat'] ?? '') ?></div>
                    <div class="small text-muted">
                        WA: <?= e($pengaturan['kontak_wa_1'] ?? '-') ?><?= !empty($pengaturan['kontak_wa_2']) ? ' / ' . e($pengaturan['kontak_wa_2']) : '' ?>
                    </div>
                </div>
            </div>
            <div class="text-end">
                <div class="kuitansi-title">Kuitansi Pembayaran</div>
                <div class="small text-muted">No. <?= e($b['no_kuitansi']) ?></div>
                <div class="mt-1"><?= status_badge($b['status']) ?></div>
            </div>
        </div>

        <div class="row g-4 mb-3">
            <div class="col-md-6">
                <h2 class="h6 fw-bold text-uppercase small text-muted mb-2">Telah Diterima Dari</h2>
                <table class="table table-sm table-borderless mb-0" style="font-size:.9rem;">
                    <tr>
                        <td class="text-muted" style="width:40%;">Nama</td>
                        <td class="fw-semibold"><?= e($b['nama_siswa'] ?: '-') ?></td>
                    </tr>
                    <?php if (!empty($b['kode_siswa'])): ?>
                        <tr><td class="text-muted">Kode Siswa</td><td><?= e($b['kode_siswa']) ?></td></tr>
                    <?php endif; ?>
                    <tr>
                        <td class="text-muted">Jenjang</td>
                        <td><?= e($b['jenjang_siswa'] ?: ($b['jenjang_pendaftaran'] ?: '-')) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Periode</td>
                        <td><?= e($b['tahun_ajaran'] ?: '-') ?> &middot; <?= e($b['semester'] ?: '-') ?></td>
                    </tr>
                </table>
            </div>
            <div class="col-md-6">
                <h2 class="h6 fw-bold text-uppercase small text-muted mb-2">Rincian Pembayaran</h2>
                <table class="table table-sm table-borderless mb-0" style="font-size:.9rem;">
                    <tr>
                        <td class="text-muted" style="width:40%;">Tanggal Bayar</td>
                        <td class="fw-semibold"><?= e(tanggal_id($b['tanggal_bayar'])) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Metode</td>
                        <td><?= e(metode_label($b['metode'])) ?></td>
                    </tr>
                    <?php if (!$isPendaftaran && !empty($b['tanggal_pertemuan'])): ?>
                        <tr>
                            <td class="text-muted">Tanggal Pertemuan</td>
                            <td class="fw-semibold"><?= e(tanggal_id($b['tanggal_pertemuan'])) ?></td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td class="text-muted">Petugas</td>
                        <td><?= e($b['admin_nama'] ?: '-') ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <h2 class="h6 fw-bold text-uppercase small text-muted mb-2">Untuk Pembayaran</h2>
        <table class="table table-sm table-bordered mb-3" style="font-size:.9rem;">
            <thead>
                <tr>
                    <th style="width:55%;">Uraian</th>
                    <th>Keterangan</th>
                    <th class="text-end">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($isPendaftaran): ?>
                    <tr>
                        <td>
                            Biaya Pendaftaran <?= ($b['kategori_pendaftaran'] ?? '') === 'lama' ? 'Siswa Lama (Daftar Ulang)' : 'Siswa Baru' ?>
                            <div class="small text-muted">No. Pendaftaran: <?= e($b['no_pendaftaran'] ?: '-') ?></div>
                        </td>
                        <td class="small text-muted">
                            <?= e($b['keterangan'] ?: 'Pembayaran biaya pendaftaran') ?>
                        </td>
                        <td class="text-end fw-semibold"><?= rupiah($b['jumlah']) ?></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td>
                            Biaya Program <?= e($b['nama_program'] ?: '-') ?>
                            <div class="small text-muted">
                                <?= e(ucfirst((string) $b['jenis_kelas'])) ?> / Paket <?= e(ucfirst((string) $b['paket'])) ?>
                                <?php if (!empty($b['nama_kelas'])): ?> &middot; Kelas <?= e($b['nama_kelas']) ?><?php endif; ?>
                            </div>
                        </td>
                        <td class="small text-muted">
                            <?= e($b['keterangan'] ?: ($b['paket'] === 'harian' ? 'Pembayaran pertemuan' : 'Pembayaran program')) ?>
                        </td>
                        <td class="text-end fw-semibold"><?= rupiah($b['jumlah']) ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="kuitansi-total mb-3">
            <div>
                <div class="small text-muted text-uppercase fw-semibold" style="letter-spacing:.06em;">Jumlah Dibayar</div>
                <div class="small text-muted"><?= e(metode_label($b['metode'])) ?> &middot; <?= e(tanggal_id($b['tanggal_bayar'])) ?></div>
            </div>
            <div class="amount"><?= rupiah($b['jumlah']) ?></div>
        </div>

        <?php if (!$isPendaftaran && $totalProgram !== null): ?>
            <table class="table table-sm table-borderless mb-3" style="font-size:.88rem;">
                <tr>
                    <td class="text-muted ps-0" style="width:50%;">Tarif Program</td>
                    <td class="text-end pe-0 fw-semibold"><?= rupiah($b['tarif_program']) ?></td>
                </tr>
                <tr>
                    <td class="text-muted ps-0">Total Dibayar s.d. Kuitansi Ini</td>
                    <td class="text-end pe-0 fw-semibold"><?= rupiah($totalProgram) ?></td>
                </tr>
                <?php if ($sisaProgram !== null): ?>
                    <tr>
                        <td class="text-muted ps-0">Sisa Tagihan</td>
                        <td class="text-end pe-0 fw-semibold"><?= $sisaProgram <= 0.009 ? 'Lunas' : rupiah($sisaProgram) ?></td>
                    </tr>
                <?php endif; ?>
            </table>
        <?php endif; ?>

        <div class="row mt-4 pt-2">
            <div class="col-7">
                <div class="small text-muted" style="line-height:1.5;">
                    Kuitansi ini sah tanpa tanda tangan basah dan diterbitkan secara elektronik oleh sistem
                    <?= e($pengaturan['nama_bimbel'] ?? APP_SHORT) ?>. Simpan kuitansi ini sebagai bukti pembayaran.
                </div>
            </div>
            <div class="col-5 text-center">
                <div class="small">Sawahlunto, <?= e(tanggal_id($b['tanggal_bayar'])) ?></div>
                <div class="small text-muted">Admin Bimbel REC</div>
                <div style="height:64px;"></div>
                <div class="fw-semibold border-top d-inline-block px-3 pt-1" style="min-width:180px;">
                    <?= e($b['admin_nama'] ?: ($admin['nama'] ?? 'Admin')) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="text-center small text-muted mt-3 no-print">
        <i class="bi bi-printer me-1"></i> Gunakan tombol Cetak di atas (atau Ctrl+P) untuk mencetak / menyimpan sebagai PDF.
    </div>
</div>
</body>
</html>
