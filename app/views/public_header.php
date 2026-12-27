<?php
/** Header situs publik. Variabel: $pageTitle */
$pageTitle = $pageTitle ?? 'Beranda';
$pengaturanNav = pengaturan_all();
$halamanAktif = basename($_SERVER['PHP_SELF'] ?? 'index.php');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> &middot; <?= e($pengaturanNav['nama_bimbel'] ?? APP_SHORT) ?></title>
    <meta name="description" content="Bimbel REC (Rina English Course) - bimbingan belajar Bahasa Inggris dan mata pelajaran umum untuk TK, SD, SMP, SMA, dan Umum.">
    <link rel="icon" type="image/png" sizes="64x64" href="<?= e(asset('img/favicon.png')) ?>">
    <link rel="alternate icon" href="<?= e(asset('img/favicon.ico')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Nunito:wght@700;800;900&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="public-body">

<a class="skip-link" href="#kontenUtama">Lewati ke konten utama</a>

<nav class="navbar navbar-expand-lg navbar-public sticky-top" aria-label="Navigasi utama">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(public_url('index.php')) ?>">
            <img class="brand-logo" src="<?= e(asset('img/logo-rec.jpg')) ?>" alt="" width="46" height="46" decoding="async">
            <span class="brand-text">
                <strong>Bimbel REC</strong>
                <small>Rina English Course</small>
            </span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navPublic"
                aria-controls="navPublic" aria-expanded="false" aria-label="Buka menu navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navPublic">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item">
                    <a class="nav-link<?= $halamanAktif === 'index.php' ? ' active' : '' ?>"
                       <?= $halamanAktif === 'index.php' ? 'aria-current="page"' : '' ?>
                       href="<?= e(public_url('index.php')) ?>">Beranda</a>
                </li>
                <li class="nav-item"><a class="nav-link" href="<?= e(public_url('index.php#program')) ?>">Program</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(public_url('index.php#biaya')) ?>">Biaya</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(public_url('index.php#alur')) ?>">Alur</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(public_url('index.php#kontak')) ?>">Kontak</a></li>
                <li class="nav-item">
                    <a class="nav-link nav-link-status<?= $halamanAktif === 'sukses.php' ? ' active' : '' ?>"
                       <?= $halamanAktif === 'sukses.php' ? 'aria-current="page"' : '' ?>
                       href="<?= e(public_url('sukses.php')) ?>">
                        <i class="bi bi-receipt" aria-hidden="true"></i> Cek Pendaftaran
                    </a>
                </li>
                <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                    <a class="btn btn-amber btn-sm px-3 fw-bold<?= $halamanAktif === 'daftar.php' ? ' is-active' : '' ?>"
                       <?= $halamanAktif === 'daftar.php' ? 'aria-current="page"' : '' ?>
                       href="<?= e(public_url('daftar.php')) ?>">
                        <i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Daftar Sekarang
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<?php foreach (flashes() as $flash): ?>
    <div class="container mt-3">
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show public-alert" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    </div>
<?php endforeach; ?>
