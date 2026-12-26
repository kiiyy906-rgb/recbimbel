<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_admin();

$stats = statistik_dashboard();

$pageTitle = 'Dashboard';
$active = 'dashboard';
require VIEW_PATH . '/admin_header.php';
?>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-hourglass-split"></i></div>
                <div class="stat-value"><?= angka($stats['menunggu']) ?></div>
                <div class="stat-label">Pendaftaran menunggu pembayaran</div>
                <a href="<?= e(admin_url('pendaftaran/index.php?status=menunggu_pembayaran')) ?>"
                   class="stretched-link small text-brand mt-2 d-inline-block">Verifikasi sekarang <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-people"></i></div>
                <div class="stat-value"><?= angka($stats['siswa_aktif']) ?></div>
                <div class="stat-label">Siswa aktif</div>
                <span class="small text-muted mt-2 d-inline-block">Total <?= angka($stats['total_siswa']) ?> siswa terdaftar</span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-cash-stack"></i></div>
                <div class="stat-value"><?= rupiah($stats['pembayaran_bulan_ini']) ?></div>
                <div class="stat-label">Pembayaran terverifikasi bulan ini</div>
                <span class="small text-muted mt-2 d-inline-block"><?= e(date('F Y')) ?></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-icon bg-info-subtle text-info-emphasis"><i class="bi bi-clipboard-data"></i></div>
                <div class="stat-value"><?= angka($stats['pendaftaran_bulan_ini']) ?></div>
                <div class="stat-label">Pendaftaran bulan ini</div>
                <a href="<?= e(admin_url('pendaftaran/index.php')) ?>" class="stretched-link small text-brand mt-2 d-inline-block">Lihat semua <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history me-1 text-brand"></i> 5 Pendaftaran Terbaru</span>
                <a href="<?= e(admin_url('pendaftaran/index.php')) ?>" class="small text-brand">Semua pendaftaran</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No. Pendaftaran</th>
                            <th>Nama</th>
                            <th>Kategori</th>
                            <th>Periode</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$stats['terbaru']): ?>
                            <tr><td colspan="6">
                                <div class="empty-state"><i class="bi bi-inbox"></i>Belum ada pendaftaran.</div>
                            </td></tr>
                        <?php endif; ?>
                        <?php foreach ($stats['terbaru'] as $row): ?>
                            <tr>
                                <td>
                                    <span class="fw-semibold"><?= e($row['no_pendaftaran']) ?></span>
                                    <div class="text-muted" style="font-size:.72rem;"><?= e(datetime_id($row['tanggal_daftar'])) ?></div>
                                </td>
                                <td>
                                    <?= e($row['nama_calon']) ?>
                                    <div class="text-muted" style="font-size:.72rem;"><?= $row['jalur'] === 'online' ? 'Online' : 'Langsung' ?></div>
                                </td>
                                <td><?= $row['kategori'] === 'baru' ? 'Siswa Baru' : 'Siswa Lama' ?></td>
                                <td><?= e($row['tahun_ajaran']) ?><div class="text-muted" style="font-size:.72rem;"><?= e($row['semester']) ?></div></td>
                                <td><?= status_badge($row['status']) ?></td>
                                <td class="text-end">
                                    <a href="<?= e(admin_url('pendaftaran/detail.php?id=' . (int) $row['id_pendaftaran'])) ?>"
                                       class="btn btn-sm btn-outline-secondary">Detail</a>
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
            <div class="card-header"><i class="bi bi-lightning-charge me-1 text-brand"></i> Aksi Cepat</div>
            <div class="card-body d-grid gap-2">
                <a href="<?= e(admin_url('pendaftaran/tambah.php')) ?>" class="btn btn-brand">
                    <i class="bi bi-plus-circle me-1"></i> Input Pendaftaran Langsung
                </a>
                <a href="<?= e(admin_url('siswa/tambah.php')) ?>" class="btn btn-outline-brand">
                    <i class="bi bi-person-plus me-1"></i> Tambah Siswa
                </a>
                <a href="<?= e(admin_url('riwayat/tambah.php')) ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-diagram-3 me-1"></i> Pilih Program Siswa
                </a>
                <a href="<?= e(admin_url('pembayaran/tambah.php')) ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-cash-coin me-1"></i> Catat Pembayaran Program
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="bi bi-info-circle me-1 text-brand"></i> Informasi</div>
            <div class="card-body small text-muted">
                <p class="mb-2">Pendaftaran online yang masuk berstatus <strong>menunggu pembayaran</strong>.
                    Setelah dana diterima, buka detail pendaftaran lalu klik <strong>Verifikasi</strong>.</p>
                <p class="mb-0">Verifikasi akan otomatis membuat data siswa (untuk siswa baru),
                    mencatat pembayaran pendaftaran, dan menerbitkan nomor kuitansi.</p>
            </div>
        </div>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
