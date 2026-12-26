<?php
/**
 * Autentikasi admin: login, logout, proteksi halaman, throttle.
 */

function admin_user(): ?array
{
    return $_SESSION['admin'] ?? null;
}

function require_admin(): void
{
    if (admin_user() === null) {
        flash('warning', 'Silakan login terlebih dahulu.');
        redirect(admin_url('login.php'));
    }
}

/**
 * Hash password admin memakai MD5 agar kolom admin.password_hash mudah
 * diedit langsung di database, contoh:
 *   UPDATE admin SET password_hash = MD5('passwordbaru') WHERE username = 'admin';
 */
function admin_password_hash(string $password): string
{
    return md5($password);
}

/**
 * Verifikasi password terhadap admin.password_hash.
 * - MD5 (32 karakter hex) → dibandingkan dengan md5(password).
 * - Hash lama dari password_hash() (bcrypt/argon) → tetap dikenali (legacy),
 *   lalu di-upgrade ke MD5 saat login berhasil oleh attempt_login().
 */
function admin_password_verify(string $password, string $hash): bool
{
    $hash = trim($hash);
    if ($hash === '') {
        return false;
    }
    if (preg_match('/^[a-f0-9]{32}$/i', $hash)) {
        return hash_equals(strtolower($hash), md5($password));
    }
    if (strlen($hash) >= 50 && $hash[0] === '$') {
        return password_verify($password, $hash);
    }
    return false;
}

/**
 * Mencoba login. Mengembalikan [berhasil(bool), pesan(string)].
 */
function attempt_login(string $username, string $password): array
{
    if ($username === '' || $password === '') {
        return [false, 'Username dan password wajib diisi.'];
    }

    if (LOGIN_THROTTLE_ENABLED && rate_limit_exceeded('login_gagal', LOGIN_MAX_ATTEMPT, LOGIN_WINDOW_MIN)) {
        return [false, 'Terlalu banyak percobaan login gagal. Coba lagi dalam '
            . LOGIN_WINDOW_MIN . ' menit.'];
    }

    $stmt = db()->prepare('SELECT * FROM admin WHERE username = :u LIMIT 1');
    $stmt->execute([':u' => $username]);
    $admin = $stmt->fetch();

    $hashTersimpan = $admin !== false ? (string) $admin['password_hash'] : '';
    if ($admin === false || !admin_password_verify($password, $hashTersimpan)) {
        rate_limit_record('login_gagal', 'Percobaan login untuk username: ' . mb_substr($username, 0, 50));
        return [false, 'Username atau password salah.'];
    }

    if ((int) $admin['aktif'] !== 1) {
        rate_limit_record('login_gagal', 'Akun nonaktif: ' . mb_substr($username, 0, 50));
        return [false, 'Akun admin ini sedang dinonaktifkan.'];
    }

    // Hash lama (bukan MD5 32 hex) di-upgrade otomatis ke MD5 agar konsisten
    // dan dapat diedit langsung di database.
    if (!preg_match('/^[a-f0-9]{32}$/i', trim($hashTersimpan))) {
        $upgrade = db()->prepare('UPDATE admin SET password_hash = :hash WHERE id_admin = :id');
        $upgrade->execute([
            ':hash' => admin_password_hash($password),
            ':id'   => (int) $admin['id_admin'],
        ]);
    }

    session_regenerate_id(true);
    $_SESSION['admin'] = [
        'id_admin' => (int) $admin['id_admin'],
        'nama'     => $admin['nama'],
        'username' => $admin['username'],
    ];

    $upd = db()->prepare('UPDATE admin SET last_login = NOW() WHERE id_admin = :id');
    $upd->execute([':id' => $admin['id_admin']]);

    log_aktivitas('login', 'admin', (int) $admin['id_admin'], 'Login berhasil', (int) $admin['id_admin']);

    return [true, 'Selamat datang, ' . $admin['nama'] . '.'];
}

function logout_admin(): void
{
    $admin = admin_user();
    if ($admin !== null) {
        log_aktivitas('logout', 'admin', (int) $admin['id_admin'], 'Logout', (int) $admin['id_admin']);
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
