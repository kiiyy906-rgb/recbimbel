<?php
/**
 * Header area admin. Variabel yang dipakai:
 * $pageTitle (string), $active (string)
 */
$pageTitle = $pageTitle ?? 'Dashboard';
$active = $active ?? '';
$admin = admin_user();

$menu = [
    ['key' => 'dashboard',   'label' => 'Dashboard',        'icon' => 'speedometer2',      'url' => admin_url('index.php')],
    ['key' => 'pendaftaran', 'label' => 'Pendaftaran',      'icon' => 'clipboard-check',   'url' => admin_url('pendaftaran/index.php')],
    ['key' => 'siswa',       'label' => 'Siswa',            'icon' => 'people',            'url' => admin_url('siswa/index.php')],
    ['key' => 'riwayat',     'label' => 'Program Siswa',    'icon' => 'diagram-3',         'url' => admin_url('riwayat/index.php')],
    ['key' => 'pembayaran',  'label' => 'Pembayaran',       'icon' => 'cash-coin',         'url' => admin_url('pembayaran/index.php')],
];
$menuMaster = [
    ['key' => 'pengajar', 'label' => 'Pengajar', 'icon' => 'person-video3', 'url' => admin_url('pengajar/index.php')],
    ['key' => 'program',  'label' => 'Program',  'icon' => 'book',          'url' => admin_url('program/index.php')],
    ['key' => 'tarif',    'label' => 'Tarif',    'icon' => 'tags',          'url' => admin_url('tarif/index.php')],
    ['key' => 'kelas',    'label' => 'Kelas',    'icon' => 'easel',         'url' => admin_url('kelas/index.php')],
    ['key' => 'periode',  'label' => 'Periode',  'icon' => 'calendar3',     'url' => admin_url('periode/index.php')],
];
$menuLaporan = [
    ['key' => 'laporan-pendaftaran', 'label' => 'Laporan Pendaftaran', 'icon' => 'file-earmark-text', 'url' => admin_url('laporan/pendaftaran.php')],
    ['key' => 'laporan-pembayaran',  'label' => 'Laporan Pembayaran',  'icon' => 'file-earmark-spreadsheet', 'url' => admin_url('laporan/pembayaran.php')],
    ['key' => 'laporan-riwayat',     'label' => 'Laporan Program',     'icon' => 'file-earmark-bar-graph', 'url' => admin_url('laporan/riwayat.php')],
];
$menuSistem = [
    ['key' => 'pengaturan', 'label' => 'Pengaturan',         'icon' => 'gear',          'url' => admin_url('pengaturan/index.php')],
    ['key' => 'telegram',   'label' => 'Notifikasi Telegram', 'icon' => 'telegram',      'url' => admin_url('pengaturan/telegram.php')],
    ['key' => 'log',        'label' => 'Log Aktivitas',      'icon' => 'clock-history', 'url' => admin_url('log/index.php')],
];

$renderMenu = function (array $items) use ($active): void {
    foreach ($items as $item) {
        $isActive = $active === $item['key'];
        echo '<li class="nav-item">';
        echo '<a class="nav-link' . ($isActive ? ' active' : '') . '" href="' . e($item['url']) . '">';
        echo '<i class="bi bi-' . e($item['icon']) . '"></i><span>' . e($item['label']) . '</span>';
        echo '</a></li>';
    }
};
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> &middot; Admin <?= e(APP_SHORT) ?></title>
    <link rel="icon" type="image/png" sizes="64x64" href="<?= e(asset('img/favicon.png')) ?>">
    <link rel="alternate icon" href="<?= e(asset('img/favicon.ico')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@600;700&family=Fira+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="admin-body">

<div class="offcanvas-lg offcanvas-start sidebar" tabindex="-1" id="sidebarMenu" aria-labelledby="sidebarMenuLabel">
    <div class="offcanvas-header sidebar-head">
        <a class="brand" href="<?= e(admin_url('index.php')) ?>">
            <img class="brand-logo" src="<?= e(asset('img/logo-rec.jpg')) ?>" alt="" width="40" height="40" decoding="async">
            <span class="brand-text">
                <strong>Bimbel REC</strong>
                <small>Panel Admin</small>
            </span>
        </a>
        <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebarMenu" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body sidebar-body">
        <ul class="nav flex-column sidebar-nav">
            <?php $renderMenu($menu); ?>
        </ul>
        <div class="sidebar-label">Master Data</div>
        <ul class="nav flex-column sidebar-nav">
            <?php $renderMenu($menuMaster); ?>
        </ul>
        <div class="sidebar-label">Laporan</div>
        <ul class="nav flex-column sidebar-nav">
            <?php $renderMenu($menuLaporan); ?>
        </ul>
        <div class="sidebar-label">Sistem</div>
        <ul class="nav flex-column sidebar-nav">
            <?php $renderMenu($menuSistem); ?>
        </ul>
        <div class="sidebar-foot">
            <a href="<?= e(public_url('index.php')) ?>" target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right"></i> Lihat situs publik
            </a>
        </div>
    </div>
</div>

<div class="app-main">
    <header class="topbar">
        <button class="btn btn-light border d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
            <i class="bi bi-list"></i>
        </button>
        <div class="topbar-title">
            <h1><?= e($pageTitle) ?></h1>
            <span class="text-muted small d-none d-sm-inline"><?= e(date('d/m/Y')) ?> &middot; WIB</span>
        </div>
        <div class="dropdown ms-auto" id="notifPendaftaran"
             data-url="<?= e(admin_url('ajax/notifikasi_pendaftaran.php')) ?>"
             data-detail-url="<?= e(admin_url('pendaftaran/detail.php?id=')) ?>">
            <button class="btn btn-light border position-relative notif-btn" type="button" id="notifBell"
                    data-bs-toggle="dropdown" aria-expanded="false"
                    aria-label="Notifikasi pendaftaran menunggu verifikasi" title="Pendaftaran menunggu verifikasi">
                <i class="bi bi-bell"></i>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger d-none" data-notif-badge>0</span>
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow-sm p-0 notif-dropdown">
                <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
                    <span class="fw-semibold small"><i class="bi bi-bell me-1 text-brand"></i> Menunggu Verifikasi</span>
                    <span class="badge rounded-pill text-bg-danger d-none" data-notif-badge-inline>0</span>
                </div>
                <div class="notif-list" data-notif-list>
                    <div class="px-3 py-4 text-center text-muted small">Memuat notifikasi...</div>
                </div>
                <div class="border-top px-3 py-2 text-center bg-light">
                    <a href="<?= e(admin_url('pendaftaran/index.php?status=menunggu_pembayaran')) ?>" class="small text-brand fw-semibold">
                        Lihat semua pendaftaran
                    </a>
                </div>
            </div>
        </div>
        <div class="dropdown">
            <button class="btn btn-light border dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="avatar"><?= e(mb_strtoupper(mb_substr($admin['nama'] ?? 'A', 0, 1))) ?></span>
                <span class="d-none d-md-inline text-start">
                    <span class="d-block small fw-semibold lh-1"><?= e($admin['nama'] ?? '') ?></span>
                    <span class="d-block text-muted" style="font-size:.72rem;">@<?= e($admin['username'] ?? '') ?></span>
                </span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li>
                    <form method="post" action="<?= e(admin_url('logout.php')) ?>" class="px-1">
                        <?= csrf_field() ?>
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="bi bi-box-arrow-right me-1"></i> Logout
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </header>

    <main class="app-content">
        <?php foreach (flashes() as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endforeach; ?>
