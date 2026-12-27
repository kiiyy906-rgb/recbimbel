<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$id = get_int('id');
$p = $id ? pendaftaran_by_id($id) : null;
if ($p === null) {
    not_found('Data pendaftaran tidak ditemukan.');
}

$pembayaran = pendaftaran_pembayaran($id);
$bayarUtama = $pembayaran[0] ?? null;
$riwayatList = pendaftaran_riwayat_list($p);
$riwayat = $riwayatList[0] ?? null;
$pembayaranProgram = [];
foreach ($riwayatList as $rw) {
    foreach (pembayaran_by_riwayat((int) $rw['id_riwayat']) as $b) {
        $b['nama_program'] = $rw['nama_program'];
        $pembayaranProgram[] = $b;
    }
}
usort($pembayaranProgram, function (array $a, array $b): int {
    $tgl = strcmp((string) $b['tanggal_bayar'], (string) $a['tanggal_bayar']);
    return $tgl !== 0 ? $tgl : ((int) $b['id_pembayaran'] <=> (int) $a['id_pembayaran']);
});
$programPendaftaran = pendaftaran_program_list($id);
if (!$programPendaftaran && !empty($p['id_program'])) {
    $programPendaftaran = [[
        'id_program'   => (int) $p['id_program'],
        'nama_program' => $p['nama_program'] ?: ('Program #' . (int) $p['id_program']),
        'jenis_kelas'  => $p['jenis_kelas'],
        'paket'        => $p['paket'],
        'tarif'        => $p['tarif'],
    ]];
}
$jumlahProgram = count($programPendaftaran);
$namaProgramSemua = implode(', ', array_column($programPendaftaran, 'nama_program'));
$punyaPaket = $jumlahProgram > 0;
$totalAwal = pendaftaran_total_awal($p);
$biayaPaket = pendaftaran_tagihan_paket($p);
$pengaturan = pengaturan_all(true);
$admin = admin_user();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bukti Pendaftaran <?= e($p['no_pendaftaran']) ?> &middot; <?= e(APP_SHORT) ?></title>
    <link rel="icon" type="image/png" sizes="64x64" href="<?= e(asset('img/favicon.png')) ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="no-print d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <a href="<?= e(admin_url('pendaftaran/detail.php?id=' . $id)) ?>" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail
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
                <div class="kuitansi-title">Bukti Pendaftaran</div>
                <div class="small text-muted">No. <?= e($p['no_pendaftaran']) ?></div>
                <div class="mt-1"><?= status_badge($p['status']) ?></div>
            </div>
        </div>

        <div class="row g-4 mb-3">
            <div class="col-md-6">
                <h2 class="h6 fw-bold text-uppercase small text-muted mb-2">Data Pendaftar</h2>
                <table class="table table-sm table-borderless mb-0" style="font-size:.9rem;">
                    <tr><td class="text-muted" style="width:42%;">Nama Calon Siswa</td><td class="fw-semibold"><?= e($p['nama_calon']) ?></td></tr>
                    <tr><td class="text-muted">Kategori</td><td><?= $p['kategori'] === 'baru' ? 'Siswa Baru' : 'Siswa Lama' ?></td></tr>
                    <tr><td class="text-muted">Jenis Kelamin</td><td><?= e(jenis_kelamin_label($p['jenis_kelamin'])) ?></td></tr>
                    <tr><td class="text-muted">Tempat, Tanggal Lahir</td><td><?= e($p['tempat_lahir'] ?: '-') ?>, <?= e($p['tanggal_lahir'] ? tanggal_id($p['tanggal_lahir']) : '-') ?></td></tr>
                    <tr><td class="text-muted">Jenjang</td><td><?= e($p['jenjang']) ?></td></tr>
                    <tr><td class="text-muted">Asal Sekolah</td><td><?= e($p['asal_sekolah'] ?: '-') ?></td></tr>
                    <tr><td class="text-muted">Alamat</td><td><?= e($p['alamat'] ?: '-') ?></td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <h2 class="h6 fw-bold text-uppercase small text-muted mb-2">Data Pendaftaran</h2>
                <table class="table table-sm table-borderless mb-0" style="font-size:.9rem;">
                    <tr><td class="text-muted" style="width:42%;">No. Pendaftaran</td><td class="fw-semibold"><?= e($p['no_pendaftaran']) ?></td></tr>
                    <tr><td class="text-muted">Tanggal Daftar</td><td><?= e(datetime_id($p['tanggal_daftar'])) ?></td></tr>
                    <tr><td class="text-muted">Jalur</td><td><?= $p['jalur'] === 'online' ? 'Online' : 'Langsung' ?></td></tr>
                    <tr><td class="text-muted">Periode</td><td><?= e($p['tahun_ajaran']) ?> &middot; <?= e($p['semester']) ?></td></tr>
                    <tr><td class="text-muted">Nama Wali</td><td><?= e($p['nama_wali'] ?: '-') ?></td></tr>
                    <tr><td class="text-muted">No HP Wali</td><td><?= e($p['no_hp_wali']) ?></td></tr>
                    <?php if ($punyaPaket): ?>
                        <tr><td class="text-muted">Program</td><td><?= e($namaProgramSemua ?: '-') ?><?= $jumlahProgram > 1 ? ' (' . $jumlahProgram . ' program)' : '' ?></td></tr>
                        <tr>
                            <td class="text-muted">Paket</td>
                            <td>
                                <?= e(ucfirst((string) $p['jenis_kelas'])) ?> &middot; Paket <?= e(ucfirst((string) $p['paket'])) ?>
                                <?php if (($p['paket'] ?? '') === 'harian'): ?>
                                    (<?= rupiah($p['tarif']) ?>/pertemuan<?= $jumlahProgram > 1 ? ' per program' : '' ?>)
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($p['kode_siswa']): ?>
                        <tr><td class="text-muted">Kode Siswa</td><td class="fw-semibold"><?= e($p['kode_siswa']) ?></td></tr>
                    <?php elseif ($p['kode_siswa_input']): ?>
                        <tr><td class="text-muted">Kode Siswa Input</td><td><?= e($p['kode_siswa_input']) ?></td></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <div class="mb-3">
            <table class="table table-sm mb-2" style="font-size:.9rem;">
                <tbody>
                    <tr>
                        <td>Biaya Pendaftaran (<?= e($p['kategori'] === 'baru' ? 'siswa baru' : 'siswa lama / daftar ulang') ?>)</td>
                        <td class="text-end"><?= rupiah($p['biaya']) ?></td>
                    </tr>
                    <?php if ($punyaPaket): ?>
                        <tr>
                            <td>
                                Biaya Paket <?= e(ucfirst((string) $p['paket'])) ?> &mdash;
                                <?= e($namaProgramSemua ?: '-') ?> (<?= e(ucfirst((string) $p['jenis_kelas'])) ?>)
                                <?php if (($p['paket'] ?? '') === 'harian'): ?>
                                    <span class="text-muted">/ pertemuan, dibayar saat datang ke tempat les</span>
                                <?php elseif ($jumlahProgram > 1): ?>
                                    <span class="text-muted">&mdash; berlaku untuk <?= $jumlahProgram ?> program, tanpa biaya tambahan</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if (($p['paket'] ?? '') === 'harian'): ?>
                                    <?= rupiah($p['tarif']) ?> / pertemuan
                                <?php else: ?>
                                    <?= rupiah($biayaPaket) ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <div class="kuitansi-total">
                <div>
                    <div class="small text-muted text-uppercase fw-semibold" style="letter-spacing:.06em;">Total Tagihan Awal</div>
                    <div class="small text-muted">
                        Dibayar saat pendaftaran
                        <?= $punyaPaket && ($p['paket'] ?? '') === 'harian' ? '(biaya pendaftaran saja)' : '' ?>
                    </div>
                </div>
                <div class="amount"><?= rupiah($totalAwal) ?></div>
            </div>
        </div>

        <?php if ($bayarUtama !== null): ?>
            <h2 class="h6 fw-bold text-uppercase small text-muted mb-2">Pembayaran Pendaftaran</h2>
            <table class="table table-sm table-bordered mb-3" style="font-size:.88rem;">
                <thead>
                    <tr>
                        <th>No. Kuitansi</th>
                        <th>Tanggal Bayar</th>
                        <th>Metode</th>
                        <th class="text-end">Jumlah</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pembayaran as $b): ?>
                        <tr>
                            <td><?= e($b['no_kuitansi']) ?></td>
                            <td><?= e(tanggal_id($b['tanggal_bayar'])) ?></td>
                            <td><?= e(metode_label($b['metode'])) ?></td>
                            <td class="text-end"><?= rupiah($b['jumlah']) ?></td>
                            <td><?= status_badge($b['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="alert alert-warning small">
                <i class="bi bi-exclamation-triangle me-1"></i>
                Pembayaran pendaftaran belum diterima / belum diverifikasi.
                <?php if ($p['status'] === 'menunggu_pembayaran'): ?>
                    Pendaftaran berstatus <strong>menunggu pembayaran</strong>; bukti ini belum menyatakan pendaftaran terverifikasi.
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($riwayatList): ?>
            <h2 class="h6 fw-bold text-uppercase small text-muted mb-2">
                Pembayaran Paket Program &mdash; <?= e($namaProgramSemua) ?>
            </h2>
            <?php if ($pembayaranProgram): ?>
                <table class="table table-sm table-bordered mb-3" style="font-size:.88rem;">
                    <thead>
                        <tr>
                            <th>No. Kuitansi</th>
                            <th>Tanggal Bayar</th>
                            <th>Metode</th>
                            <th class="text-end">Jumlah</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pembayaranProgram as $b): ?>
                            <tr>
                                <td><?= e($b['no_kuitansi']) ?></td>
                                <td>
                                    <?= e(tanggal_id($b['tanggal_bayar'])) ?>
                                    <?php if (!empty($b['tanggal_pertemuan'])): ?>
                                        <div class="small text-muted">Pertemuan: <?= e(tanggal_id($b['tanggal_pertemuan'])) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(metode_label($b['metode'])) ?></td>
                                <td class="text-end"><?= rupiah($b['jumlah']) ?></td>
                                <td><?= status_badge($b['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-light border small">
                    <i class="bi bi-info-circle me-1"></i>
                    Belum ada pembayaran paket program.
                    <?= ($p['paket'] ?? '') === 'harian' ? 'Paket harian dibayar per pertemuan saat siswa datang ke tempat les.' : '' ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (!empty($p['catatan'])): ?>
            <div class="small text-muted mb-3"><strong>Catatan:</strong> <?= e($p['catatan']) ?></div>
        <?php endif; ?>

        <div class="row mt-4 pt-2">
            <div class="col-7">
                <div class="small text-muted" style="line-height:1.5;">
                    Bukti ini sah tanpa tanda tangan basah dan diterbitkan secara elektronik oleh sistem
                    <?= e($pengaturan['nama_bimbel'] ?? APP_SHORT) ?>. Simpan bukti ini sebagai tanda pendaftaran.
                </div>
            </div>
            <div class="col-5 text-center">
                <div class="small">Sawahlunto, <?= e(tanggal_id($p['tanggal_verifikasi'] ? substr((string) $p['tanggal_verifikasi'], 0, 10) : date('Y-m-d'))) ?></div>
                <div class="small text-muted">Admin Bimbel REC</div>
                <div style="height:64px;"></div>
                <div class="fw-semibold border-top d-inline-block px-3 pt-1" style="min-width:180px;">
                    <?= e($p['admin_verifikasi'] ?: ($admin['nama'] ?? 'Admin')) ?>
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
