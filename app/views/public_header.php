<?php
/** Header situs publik. Variabel: $pageTitle */
$pageTitle = $pageTitle ?? 'Beranda';
$pengaturanNav = pengaturan_all();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> &middot; <?= e($pengaturanNav['nama_bimbel'] ?? APP_SHORT) ?></title>
    <meta name="description" content="Bimbel REC (Rina English Course) - bimbingan belajar Bahasa Inggris dan mata pelajaran umum untuk TK, SD, SMP, SMA, dan Umum.">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="public-body">

<nav class="navbar navbar-expand-lg navbar-public sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(public_url('index.php')) ?>">
            <span class="brand-mark">REC</span>
            <span class="brand-text">
                <strong>Bimbel REC</strong>
                <small>Rina English Course</small>
            </span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navPublic" aria-controls="navPublic" aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navPublic">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                <li class="nav-item"><a class="nav-link" href="<?= e(public_url('index.php')) ?>">Beranda</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(public_url('index.php#program')) ?>">Program</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(public_url('index.php#biaya')) ?>">Biaya</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(public_url('index.php#kontak')) ?>">Kontak</a></li>
                <li class="nav-item ms-lg-2">
                    <a class="btn btn-brand btn-sm px-3" href="<?= e(public_url('daftar.php')) ?>">
                        <i class="bi bi-pencil-square me-1"></i> Daftar Sekarang
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<?php foreach (flashes() as $flash): ?>
    <div class="container mt-3">
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    </div>
<?php endforeach; ?>
