<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$id = get_int('id');
$siswa = $id ? siswa_by_id($id) : null;
if ($siswa === null) {
    not_found('Data siswa tidak ditemukan.');
}

$riwayatPendaftaran = siswa_riwayat_pendaftaran($id);
$riwayatProgram = siswa_riwayat_program($id);
$pembayaran = siswa_pembayaran($id);

$totalDibayar = 0.0;
foreach ($pembayaran as $b) {
    if ($b['status'] === 'terverifikasi') {
        $totalDibayar += (float) $b['jumlah'];
    }
}

$pageTitle = 'Detail Siswa';
$active = 'siswa';
require VIEW_PATH . '/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="<?= e(admin_url('siswa/index.php')) ?>" class="btn btn-light border btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Daftar Siswa
    </a>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(admin_url('riwayat/tambah.php?id_siswa=' . $id)) ?>" class="btn btn-brand btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Pilihkan Program
        </a>
        <a href="<?= e(admin_url('siswa/edit.php?id=' . $id)) ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-pencil me-1"></i> Edit
        </a>
        <form method="post" action="<?= e(admin_url('siswa/index.php')) ?>" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="kembali" value="detail">
            <button type="submit" class="btn btn-sm btn-outline-<?= $siswa['status'] === 'aktif' ? 'warning' : 'success' ?>"
                    data-confirm="<?= $siswa['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?> siswa <?= e($siswa['nama_lengkap']) ?>?">
                <i class="bi bi-<?= $siswa['status'] === 'aktif' ? 'pause-circle' : 'play-circle' ?> me-1"></i>
                <?= $siswa['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
            </button>
        </form>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-person-badge me-1 text-brand"></i> Data Siswa</span>
                <?= status_badge($siswa['status']) ?>
            </div>
            <div class="card-body">
                <div class="text-center mb-3 pb-3 border-bottom">
                    <div class="avatar mx-auto mb-2" style="width:64px;height:64px;font-size:1.5rem;">
                        <?= e(mb_strtoupper(mb_substr($siswa['nama_lengkap'], 0, 1))) ?>
                    </div>
                    <h2 class="h5 fw-bold mb-1"><?= e($siswa['nama_lengkap']) ?></h2>
                    <span class="badge text-bg-light border"><?= e($siswa['kode_siswa']) ?></span>
                </div>
                <dl class="detail-list mb-0">
                    <dt>Jenis Kelamin</dt>
                    <dd><?= e(jenis_kelamin_label($siswa['jenis_kelamin'])) ?></dd>
                    <dt>Tempat, Tanggal Lahir</dt>
                    <dd>
                        <?= e($siswa['tempat_lahir'] ?: '-') ?>,
                        <?= e($siswa['tanggal_lahir'] ? tanggal_id($siswa['tanggal_lahir']) : '-') ?>
                    </dd>
                    <dt>Alamat</dt>
                    <dd><?= e($siswa['alamat'] ?: '-') ?></dd>
                    <dt>Jenjang</dt>
                    <dd><?= e($siswa['jenjang']) ?></dd>
                    <dt>Asal Sekolah</dt>
                    <dd><?= e($siswa['asal_sekolah'] ?: '-') ?></dd>
                    <dt>Nama Wali</dt>
                    <dd><?= e($siswa['nama_wali'] ?: '-') ?></dd>
                    <dt>No HP Wali</dt>
                    <dd><?= e($siswa['no_hp_wali'] ?: '-') ?></dd>
                    <dt>Terdaftar Sejak</dt>
                    <dd><?= e(datetime_id($siswa['created_at'])) ?></dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="stat-label">Total pembayaran terverifikasi</div>
                <div class="stat-value text-brand"><?= rupiah($totalDibayar) ?></div>
                <div class="small text-muted mt-1"><?= count($pembayaran) ?> transaksi tercatat</div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-clipboard-check me-1 text-brand"></i> Riwayat Pendaftaran</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No. Pendaftaran</th>
                            <th>Tanggal</th>
                            <th>Jalur</th>
                            <th>Periode</th>
                            <th class="text-end">Biaya</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$riwayatPendaftaran): ?>
                            <tr><td colspan="7"><div class="empty-state py-4"><i class="bi bi-inbox"></i>Belum ada pendaftaran.</div></td></tr>
                        <?php endif; ?>
                        <?php foreach ($riwayatPendaftaran as $p): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($p['no_pendaftaran']) ?></td>
                                <td><?= e(datetime_id($p['tanggal_daftar'])) ?></td>
                                <td><?= $p['jalur'] === 'online' ? 'Online' : 'Langsung' ?></td>
                                <td><?= e($p['tahun_ajaran']) ?> &middot; <?= e($p['semester']) ?></td>
                                <td class="text-end"><?= rupiah($p['biaya']) ?></td>
                                <td><?= status_badge($p['status']) ?></td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= e(admin_url('pendaftaran/detail.php?id=' . (int) $p['id_pendaftaran'])) ?>"
                                       class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                                    <a href="<?= e(admin_url('pendaftaran/cetak.php?id=' . (int) $p['id_pendaftaran'])) ?>"
                                       target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak bukti"><i class="bi bi-printer"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-diagram-3 me-1 text-brand"></i> Riwayat Program per Periode</span>
                <a href="<?= e(admin_url('riwayat/tambah.php?id_siswa=' . $id)) ?>" class="small text-brand">+ Pilihkan program</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Periode</th>
                            <th>Program</th>
                            <th>Kelas</th>
                            <th>Jenis / Paket</th>
                            <th class="text-end">Tarif</th>
                            <th class="text-end">Dibayar</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$riwayatProgram): ?>
                            <tr><td colspan="8"><div class="empty-state py-4"><i class="bi bi-diagram-3"></i>Belum ada program yang dipilih.</div></td></tr>
                        <?php endif; ?>
                        <?php foreach ($riwayatProgram as $r): ?>
                            <tr>
                                <td><?= e($r['tahun_ajaran']) ?><div class="text-muted" style="font-size:.72rem;"><?= e($r['semester']) ?></div></td>
                                <td class="fw-semibold"><?= e($r['nama_program']) ?></td>
                                <td><?= e($r['nama_kelas'] ?: '-') ?></td>
                                <td><?= e(ucfirst($r['jenis_kelas'])) ?> / <?= e(ucfirst($r['paket'])) ?></td>
                                <td class="text-end"><?= rupiah($r['tarif']) ?></td>
                                <td class="text-end fw-semibold"><?= rupiah($r['total_dibayar']) ?></td>
                                <td><?= status_badge($r['status']) ?></td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= e(admin_url('riwayat/detail.php?id=' . (int) $r['id_riwayat'])) ?>"
                                       class="btn btn-sm btn-outline-secondary" title="Detail &amp; pembayaran"><i class="bi bi-cash-coin"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="bi bi-cash-stack me-1 text-brand"></i> Riwayat Pembayaran</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>No. Kuitansi</th>
                            <th>Jenis</th>
                            <th>Referensi</th>
                            <th>Metode</th>
                            <th class="text-end">Jumlah</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$pembayaran): ?>
                            <tr><td colspan="7"><div class="empty-state py-4"><i class="bi bi-receipt"></i>Belum ada pembayaran.</div></td></tr>
                        <?php endif; ?>
                        <?php foreach ($pembayaran as $b): ?>
                            <tr>
                                <td><?= e(tanggal_id($b['tanggal_bayar'])) ?></td>
                                <td class="fw-semibold"><?= e($b['no_kuitansi']) ?></td>
                                <td><?= $b['jenis'] === 'pendaftaran' ? 'Pendaftaran' : 'Program' ?></td>
                                <td class="small">
                                    <?= e($b['referensi']) ?>
                                    <?php if (!empty($b['tanggal_pertemuan'])): ?>
                                        <div class="text-muted" style="font-size:.72rem;">Pertemuan: <?= e(tanggal_id($b['tanggal_pertemuan'])) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(metode_label($b['metode'])) ?></td>
                                <td class="text-end fw-semibold"><?= rupiah($b['jumlah']) ?></td>
                                <td class="text-end">
                                    <a href="<?= e(admin_url('pembayaran/cetak.php?id=' . (int) $b['id_pembayaran'])) ?>"
                                       target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak kuitansi"><i class="bi bi-printer"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
