<?php
/** Halaman error ramah (dipakai untuk 419/500). Variabel: $judul, $pesan */
$judul = $judul ?? 'Terjadi Kesalahan';
$pesan = $pesan ?? 'Permintaan tidak dapat diproses.';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> &middot; <?= e(APP_SHORT) ?></title>
    <link rel="icon" type="image/png" sizes="64x64" href="<?= e(asset('img/favicon.png')) ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-md-5 text-center">
                    <div class="display-5 text-warning mb-3"><i class="bi bi-exclamation-triangle"></i></div>
                    <h1 class="h4 mb-3"><?= e($judul) ?></h1>
                    <p class="text-muted mb-4"><?= e($pesan) ?></p>
                    <div class="d-flex gap-2 justify-content-center flex-wrap">
                        <a href="<?= e(public_url('index.php')) ?>" class="btn btn-brand">Kembali ke Beranda</a>
                        <a href="<?= e(admin_url('index.php')) ?>" class="btn btn-outline-secondary">Area Admin</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
