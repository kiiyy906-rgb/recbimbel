<?php
/**
 * SETUP SEKALI PAKAI: membuat akun admin pertama.
 * HAPUS file ini setelah admin berhasil dibuat.
 */
require_once __DIR__ . '/app/bootstrap.php';

$sudahAda = admin_count() > 0;
$errors = [];
$sukses = false;
$nama = '';
$username = '';

if (!$sudahAda && is_post()) {
    require_csrf();

    $nama     = post('nama');
    $username = strtolower(post('username'));
    $password = (string) ($_POST['password'] ?? '');
    $konfirm  = (string) ($_POST['konfirmasi'] ?? '');

    if ($nama === '' || mb_strlen($nama) > 100) {
        $errors[] = 'Nama wajib diisi (maksimal 100 karakter).';
    }
    if (!preg_match('/^[a-z0-9._]{3,50}$/', $username)) {
        $errors[] = 'Username 3-50 karakter, hanya huruf kecil, angka, titik, dan garis bawah.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }
    if ($password !== $konfirm) {
        $errors[] = 'Konfirmasi password tidak sama.';
    }
    if (!$errors) {
        try {
            $id = admin_create($nama, $username, $password);
            log_aktivitas('setup_admin', 'admin', $id, 'Admin pertama dibuat melalui setup.php', $id);
            $sukses = true;
            $sudahAda = true;
        } catch (Throwable $e) {
            error_log('[REC] setup admin: ' . $e->getMessage());
            $errors[] = 'Gagal membuat admin. Pastikan database sudah diimpor dan coba lagi.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Setup Admin &middot; <?= e(APP_SHORT) ?></title>
    <link rel="icon" type="image/png" sizes="64x64" href="<?= e(asset('img/favicon.png')) ?>">
    <link rel="alternate icon" href="<?= e(asset('img/favicon.ico')) ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="auth-page">
<div class="container">
    <div class="auth-card" style="max-width:520px;">
        <div class="auth-brand">
            <img class="brand-logo" src="<?= e(asset('img/logo-rec.jpg')) ?>" alt="Logo Bimbel REC" width="56" height="56">
            <h1>Setup Admin Pertama</h1>
            <p>Skrip sekali pakai. Hapus <code>setup.php</code> setelah selesai.</p>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <?php if ($sukses): ?>
                    <div class="alert alert-success">
                        <h6 class="alert-heading"><i class="bi bi-check-circle me-1"></i> Admin berhasil dibuat</h6>
                        <p class="mb-0 small">Silakan login, lalu <strong>hapus file <code>setup.php</code></strong>
                            dari folder aplikasi agar tidak dapat diakses orang lain.</p>
                    </div>
                    <a href="<?= e(admin_url('login.php')) ?>" class="btn btn-brand w-100">Ke Halaman Login</a>
                <?php elseif ($sudahAda): ?>
                    <div class="alert alert-warning mb-3">
                        <h6 class="alert-heading"><i class="bi bi-shield-exclamation me-1"></i> Setup tidak tersedia</h6>
                        <p class="mb-0 small">Sudah ada akun admin di database. Skrip setup hanya boleh dijalankan sekali.
                            Jika Anda lupa password, buat hash bcrypt baru dengan perintah
                            <code>php -r "echo password_hash('passwordbaru', PASSWORD_BCRYPT);"</code>,
                            lalu jalankan <code>UPDATE admin SET password_hash = '&lt;hash-bcrypt&gt;' WHERE username = 'admin';</code></p>
                    </div>
                    <a href="<?= e(admin_url('login.php')) ?>" class="btn btn-outline-brand w-100">Ke Halaman Login</a>
                <?php else: ?>
                    <?php foreach ($errors as $err): ?>
                        <div class="alert alert-danger py-2 small"><?= e($err) ?></div>
                    <?php endforeach; ?>

                    <form method="post" action="<?= e(url('setup.php')) ?>" autocomplete="off" novalidate>
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label for="nama" class="form-label required">Nama Lengkap</label>
                            <input type="text" class="form-control" id="nama" name="nama" maxlength="100"
                                   value="<?= e($nama) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="username" class="form-label required">Username</label>
                            <input type="text" class="form-control" id="username" name="username" maxlength="50"
                                   value="<?= e($username) ?>" placeholder="contoh: admin" required>
                            <div class="form-text">Huruf kecil, angka, titik, atau garis bawah.</div>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label required">Password</label>
                            <input type="password" class="form-control" id="password" name="password" minlength="8" required>
                            <div class="form-text">Minimal 8 karakter.</div>
                        </div>
                        <div class="mb-4">
                            <label for="konfirmasi" class="form-label required">Ulangi Password</label>
                            <input type="password" class="form-control" id="konfirmasi" name="konfirmasi" minlength="8" required>
                        </div>
                        <button type="submit" class="btn btn-brand w-100">
                            <i class="bi bi-person-plus me-1"></i> Buat Admin
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
