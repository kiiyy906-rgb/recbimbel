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
 * Hash password admin memakai bcrypt (password_hash dengan PASSWORD_BCRYPT).
 * Kolom admin.password_hash menyimpan hash bcrypt (awalan $2y$...).
 * Untuk mengganti password, buat hash baru lewat PHP:
 *   php -r "echo password_hash('passwordbaru', PASSWORD_BCRYPT), PHP_EOL;"
 * lalu simpan hasilnya ke kolom password_hash.
 */
function admin_password_hash(string $password): string
{
    return password_hash($password, PASSWORD_BCRYPT);
}

/**
 * Verifikasi password terhadap admin.password_hash.
 * - Hash bcrypt (atau algoritma password_hash() lain) → password_verify().
 * - Hash MD5 lama (32 karakter heksadesimal) → tetap dikenali agar akun
 *   dari versi sebelumnya dapat login, lalu di-upgrade otomatis ke bcrypt
 *   oleh attempt_login() saat login berhasil.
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

    // Hash MD5 legacy (32 hex) atau bcrypt dengan cost lama di-upgrade otomatis
    // ke bcrypt terbaru saat login berhasil.
    $hashTrim = trim($hashTersimpan);
    if (preg_match('/^[a-f0-9]{32}$/i', $hashTrim) || password_needs_rehash($hashTrim, PASSWORD_BCRYPT)) {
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
