<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_admin();

$stats = statistik_dashboard();

$namaBulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$periodeBulanIni = $namaBulan[(int) date('n')] . ' ' . date('Y');
$adaMenunggu = (int) $stats['menunggu'] > 0;

$pageTitle = 'Dashboard';
$active = 'dashboard';
require VIEW_PATH . '/admin_header.php';
?>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <article class="card stat-card stat-card-dash<?= $adaMenunggu ? ' stat-card-alert' : '' ?> h-100">
            <div class="card-body">
                <div class="stat-top">
                    <span class="stat-label">Pendaftaran menunggu pembayaran</span>
                    <span class="stat-icon tint-amber" aria-hidden="true"><i class="bi bi-hourglass-split"></i></span>
                </div>
                <div class="stat-value"><?= angka($stats['menunggu']) ?></div>
                <p class="stat-meta"><?= $adaMenunggu ? 'Perlu diverifikasi' : 'Tidak ada antrean' ?></p>
                <?php if ($adaMenunggu): ?>
                    <a href="<?= e(admin_url('pendaftaran/index.php?status=menunggu_pembayaran')) ?>"
                       class="stat-link stretched-link"
                       aria-label="Verifikasi <?= angka($stats['menunggu']) ?> pendaftaran menunggu pembayaran">
                        Verifikasi sekarang <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                <?php else: ?>
                    <a href="<?= e(admin_url('pendaftaran/index.php')) ?>"
                       class="stat-link stretched-link" aria-label="Lihat daftar pendaftaran">
                        Lihat pendaftaran <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                <?php endif; ?>
            </div>
        </article>
    </div>
    <div class="col-sm-6 col-xl-3">
        <article class="card stat-card stat-card-dash h-100">
            <div class="card-body">
                <div class="stat-top">
                    <span class="stat-label">Siswa aktif</span>
                    <span class="stat-icon tint-green" aria-hidden="true"><i class="bi bi-people"></i></span>
                </div>
                <div class="stat-value"><?= angka($stats['siswa_aktif']) ?></div>
                <p class="stat-meta">Total <?= angka($stats['total_siswa']) ?> siswa terdaftar</p>
                <a href="<?= e(admin_url('siswa/index.php?status=aktif')) ?>"
                   class="stat-link stretched-link" aria-label="Lihat daftar siswa aktif">
                    Lihat siswa aktif <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </article>
    </div>
    <div class="col-sm-6 col-xl-3">
        <article class="card stat-card stat-card-dash h-100">
            <div class="card-body">
                <div class="stat-top">
                    <span class="stat-label">Pembayaran terverifikasi bulan ini</span>
                    <span class="stat-icon tint-blue" aria-hidden="true"><i class="bi bi-cash-stack"></i></span>
                </div>
                <div class="stat-value"><?= rupiah($stats['pembayaran_bulan_ini']) ?></div>
                <p class="stat-meta">Periode <?= e($periodeBulanIni) ?></p>
                <a href="<?= e(admin_url('laporan/pembayaran.php')) ?>"
                   class="stat-link stretched-link" aria-label="Lihat laporan pembayaran">
                    Lihat laporan <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </article>
    </div>
    <div class="col-sm-6 col-xl-3">
        <article class="card stat-card stat-card-dash h-100">
            <div class="card-body">
                <div class="stat-top">
                    <span class="stat-label">Pendaftaran bulan ini</span>
                    <span class="stat-icon tint-teal" aria-hidden="true"><i class="bi bi-clipboard-data"></i></span>
                </div>
                <div class="stat-value"><?= angka($stats['pendaftaran_bulan_ini']) ?></div>
                <p class="stat-meta">Periode <?= e($periodeBulanIni) ?></p>
                <a href="<?= e(admin_url('pendaftaran/index.php')) ?>"
                   class="stat-link stretched-link" aria-label="Lihat semua pendaftaran">
                    Lihat semua <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </article>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <section class="card h-100" aria-labelledby="judulPendaftaranTerbaru">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 id="judulPendaftaranTerbaru" class="h6 mb-0 fw-semibold d-flex align-items-center gap-2">
                    <i class="bi bi-clock-history text-brand" aria-hidden="true"></i> 5 Pendaftaran Terbaru
                </h2>
                <a href="<?= e(admin_url('pendaftaran/index.php')) ?>" class="small fw-semibold text-brand">
                    Semua pendaftaran <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
            <p class="dash-scroll-hint d-md-none">
                <i class="bi bi-arrows-move" aria-hidden="true"></i> Geser tabel untuk melihat kolom lainnya.
            </p>
            <div class="table-responsive dash-table-scroll" tabindex="0" role="region" aria-label="Tabel 5 pendaftaran terbaru">
                <table class="table table-hover align-middle mb-0 dash-table">
                    <thead>
                        <tr>
                            <th scope="col">No. Pendaftaran</th>
                            <th scope="col">Nama</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Periode</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$stats['terbaru']): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state"><i class="bi bi-inbox" aria-hidden="true"></i>Belum ada pendaftaran.</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($stats['terbaru'] as $row): ?>
                            <?php $detailUrl = admin_url('pendaftaran/detail.php?id=' . (int) $row['id_pendaftaran']); ?>
                            <tr>
                                <td class="text-nowrap">
                                    <a href="<?= e($detailUrl) ?>" class="fw-semibold text-dark"><?= e($row['no_pendaftaran']) ?></a>
                                    <div class="text-muted" style="font-size:.72rem;"><?= e(datetime_id($row['tanggal_daftar'])) ?></div>
                                </td>
                                <td>
                                    <?= e($row['nama_calon']) ?>
                                    <div class="text-muted" style="font-size:.72rem;"><?= $row['jalur'] === 'online' ? 'Online' : 'Langsung' ?></div>
                                </td>
                                <td><?= $row['kategori'] === 'baru' ? 'Siswa Baru' : 'Siswa Lama' ?></td>
                                <td class="text-nowrap">
                                    <?= e($row['tahun_ajaran']) ?>
                                    <div class="text-muted" style="font-size:.72rem;"><?= e($row['semester']) ?></div>
                                </td>
                                <td><?= status_badge($row['status']) ?></td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= e($detailUrl) ?>"
                                       class="btn btn-sm btn-outline-secondary"
                                       aria-label="Detail pendaftaran <?= e($row['no_pendaftaran']) ?> (<?= e($row['nama_calon']) ?>)">Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="col-lg-4">
        <section class="card mb-3" aria-labelledby="judulAksiCepat">
            <div class="card-header">
                <h2 id="judulAksiCepat" class="h6 mb-0 fw-semibold d-flex align-items-center gap-2">
                    <i class="bi bi-lightning-charge text-brand" aria-hidden="true"></i> Aksi Cepat
                </h2>
            </div>
            <div class="card-body d-grid gap-2">
                <a href="<?= e(admin_url('pendaftaran/tambah.php')) ?>" class="btn btn-brand">
                    <i class="bi bi-plus-circle me-1" aria-hidden="true"></i> Input Pendaftaran Langsung
                </a>
                <a href="<?= e(admin_url('siswa/tambah.php')) ?>" class="btn btn-outline-brand">
                    <i class="bi bi-person-plus me-1" aria-hidden="true"></i> Tambah Siswa
                </a>
                <div class="dash-quick-list">
                    <a href="<?= e(admin_url('riwayat/tambah.php')) ?>" class="dash-quick-item">
                        <span><i class="bi bi-diagram-3" aria-hidden="true"></i> Pilih Program Siswa</span>
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </a>
                    <a href="<?= e(admin_url('pembayaran/tambah.php')) ?>" class="dash-quick-item">
                        <span><i class="bi bi-cash-coin" aria-hidden="true"></i> Catat Pembayaran Program</span>
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </section>

        <section class="card" aria-labelledby="judulAlurVerifikasi">
            <div class="card-header">
                <h2 id="judulAlurVerifikasi" class="h6 mb-0 fw-semibold d-flex align-items-center gap-2">
                    <i class="bi bi-info-circle text-brand" aria-hidden="true"></i> Alur Verifikasi
                </h2>
            </div>
            <div class="card-body">
                <ol class="dash-steps">
                    <li>
                        <span class="dash-step-num" aria-hidden="true">1</span>
                        <div>Pendaftaran online masuk dengan status <strong>menunggu pembayaran</strong>.</div>
                    </li>
                    <li>
                        <span class="dash-step-num" aria-hidden="true">2</span>
                        <div>Setelah dana diterima, buka detail pendaftaran lalu klik <strong>Verifikasi</strong>.</div>
                    </li>
                    <li>
                        <span class="dash-step-num" aria-hidden="true">3</span>
                        <div>Sistem otomatis membuat data siswa (untuk siswa baru), mencatat pembayaran, dan menerbitkan nomor kuitansi.</div>
                    </li>
                </ol>
            </div>
        </section>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
