<?php
require_once __DIR__ . '/../app/bootstrap.php';

if (admin_user() !== null) {
    redirect(admin_url('index.php'));
}

$errors = [];
$username = '';
$flashes = [];

if (is_post()) {
    require_csrf();
    $username = post('username');
    $password = (string) ($_POST['password'] ?? '');

    [$ok, $pesan] = attempt_login($username, $password);
    if ($ok) {
        flash('success', $pesan);
        redirect(admin_url('index.php'));
    }
    $errors[] = $pesan;
} else {
    // Tampilkan pesan dari redirect sebelumnya (mis. "Silakan login terlebih dahulu").
    $flashes = flashes();
}

$hasError = $errors !== [];
$deskripsiError = $hasError ? ' aria-describedby="loginAlert"' : '';
$pageTitle = 'Login Admin';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Admin &middot; <?= e(APP_SHORT) ?></title>
    <link rel="icon" type="image/png" sizes="64x64" href="<?= e(asset('img/favicon.png')) ?>">
    <link rel="alternate icon" href="<?= e(asset('img/favicon.ico')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@600;700&family=Fira+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="auth-page auth-page-split">
<div class="auth-shell">
    <aside class="auth-aside" aria-label="Tentang Bimbel REC">
        <a class="auth-aside-brand" href="<?= e(public_url('index.php')) ?>">
            <img class="brand-logo" src="<?= e(asset('img/logo-rec.jpg')) ?>" alt="" width="46" height="46" decoding="async">
            <span class="brand-text">
                <strong>Bimbel REC</strong>
                <small>Panel Admin</small>
            </span>
        </a>

        <div class="auth-aside-body">
            <span class="auth-eyebrow">Sistem Informasi Manajemen</span>
            <h1>Kelola operasional bimbel dengan rapi.</h1>
            <p>Satu tempat untuk pendaftaran, siswa, program, pembayaran, dan laporan Rina English Course.</p>
            <ul class="auth-points">
                <li>
                    <span class="auth-point-icon" aria-hidden="true"><i class="bi bi-clipboard-check"></i></span>
                    <div>
                        <strong>Pendaftaran &amp; pembayaran</strong>
                        <span>Verifikasi pendaftaran dan catat pembayaran.</span>
                    </div>
                </li>
                <li>
                    <span class="auth-point-icon" aria-hidden="true"><i class="bi bi-people"></i></span>
                    <div>
                        <strong>Data siswa &amp; program</strong>
                        <span>Kelola siswa, pengajar, kelas, dan program belajar.</span>
                    </div>
                </li>
                <li>
                    <span class="auth-point-icon" aria-hidden="true"><i class="bi bi-bar-chart"></i></span>
                    <div>
                        <strong>Laporan &amp; kuitansi</strong>
                        <span>Pantau rekap pendaftaran dan pembayaran secara berkala.</span>
                    </div>
                </li>
            </ul>
        </div>

        <div class="auth-aside-foot">
            &copy; <?= date('Y') ?> <?= e(APP_LEMBAGA) ?>
        </div>
    </aside>

    <main class="auth-main">
        <div class="auth-panel">
            <h2 class="auth-title">Masuk ke akun admin</h2>
            <p class="auth-sub">Gunakan username dan password akun admin Anda.</p>

            <?php foreach ($flashes as $flash): ?>
                <?php
                $flashType = $flash['type'] ?? 'info';
                $alertClass = $flashType === 'success' ? 'alert-success' : ($flashType === 'danger' ? 'alert-danger' : 'alert-warning');
                $flashIcon = $flashType === 'success' ? 'bi-check-circle-fill' : 'bi-info-circle-fill';
                ?>
                <div class="alert <?= e($alertClass) ?> auth-alert" role="status">
                    <i class="bi <?= e($flashIcon) ?> auth-alert-icon" aria-hidden="true"></i>
                    <div><?= e($flash['message'] ?? '') ?></div>
                </div>
            <?php endforeach; ?>

            <?php if ($errors): ?>
                <div class="alert alert-danger auth-alert" id="loginAlert" role="alert" tabindex="-1"
                     data-auth-alert>
                    <i class="bi bi-exclamation-triangle-fill auth-alert-icon" aria-hidden="true"></i>
                    <div>
                        <strong>Login gagal.</strong>
                        <?php foreach ($errors as $err): ?>
                            <span class="d-block"><?= e($err) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(admin_url('login.php')) ?>" class="auth-form" data-auth-form>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <div class="input-group auth-input-group">
                        <span class="input-group-text" aria-hidden="true"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?= e($username) ?>" maxlength="50" required
                               autocomplete="username" autocapitalize="none" spellcheck="false"
                               <?= $hasError ? 'aria-invalid="true"' . $deskripsiError : 'autofocus' ?>>
                    </div>
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group auth-input-group">
                        <span class="input-group-text" aria-hidden="true"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password"
                               required autocomplete="current-password"
                               <?= $hasError ? 'aria-invalid="true"' . $deskripsiError : '' ?>>
                        <button class="btn auth-toggle" type="button" data-password-toggle="#password"
                                aria-label="Tampilkan password" aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-brand w-100 auth-submit" data-auth-submit>
                    <span class="auth-submit-label"><i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i> Masuk</span>
                    <span class="auth-submit-loading d-none"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Memeriksa...</span>
                </button>
            </form>

            <div class="auth-note">
                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                <span>Demi keamanan, login dikunci sementara setelah <strong>5 kali</strong> percobaan gagal dalam 15 menit. Hubungi pengelola sistem jika lupa password.</span>
            </div>

            <a href="<?= e(public_url('index.php')) ?>" class="auth-back">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke situs publik
            </a>
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
