<?php
/**
 * Koneksi database tunggal (PDO) untuk seluruh aplikasi.
 */

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        // Semua waktu disimpan dalam zona Asia/Jakarta.
        $pdo->exec("SET time_zone = '+07:00'");
    } catch (PDOException $e) {
        error_log('[REC] Koneksi database gagal: ' . $e->getMessage());
        http_response_code(500);
        echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Koneksi Database</title>'
            . '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"></head>'
            . '<body class="bg-light"><div class="container py-5"><div class="alert alert-danger">'
            . '<h5 class="alert-heading">Database tidak dapat dihubungi</h5>'
            . '<p class="mb-2">Pastikan MySQL/MariaDB pada XAMPP sudah berjalan dan database <code>'
            . htmlspecialchars(DB_NAME) . '</code> sudah diimpor.</p>'
            . '<p class="mb-0 small text-muted">Periksa juga pengaturan koneksi pada <code>app/config.php</code>.</p>'
            . '</div></div></body></html>';
        exit;
    }

    return $pdo;
}
