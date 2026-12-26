<?php
require_once __DIR__ . '/../app/bootstrap.php';

if (admin_user() !== null) {
    redirect(admin_url('index.php'));
}

$errors = [];
$username = '';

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
}

$pageTitle = 'Login Admin';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Admin &middot; <?= e(APP_SHORT) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="auth-page">
<div class="container">
    <div class="auth-card">
        <div class="auth-brand">
            <span class="brand-mark">REC</span>
            <h1>Panel Admin Bimbel REC</h1>
            <p>Masuk untuk mengelola pendaftaran, siswa, dan pembayaran.</p>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <?php foreach ($errors as $err): ?>
                    <div class="alert alert-danger py-2 small"><?= e($err) ?></div>
                <?php endforeach; ?>

                <form method="post" action="<?= e(admin_url('login.php')) ?>" autocomplete="off" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="username" class="form-label required">Username</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-person"></i></span>
                            <input type="text" class="form-control" id="username" name="username"
                                   value="<?= e($username) ?>" maxlength="50" required autofocus>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label required">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-brand w-100 py-2">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                    </button>
                </form>
            </div>
        </div>

        <div class="text-center mt-3">
            <a href="<?= e(public_url('index.php')) ?>" class="text-muted small">
                <i class="bi bi-arrow-left"></i> Kembali ke situs publik
            </a>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
