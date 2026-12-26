<?php
/**
 * Titik awal bersama untuk semua halaman.
 * Memuat konfigurasi, sesi, koneksi, helper, dan model.
 */

require_once __DIR__ . '/config.php';

// ---------------------------------------------------------------------
// Sesi aman
// ---------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('RECSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ---------------------------------------------------------------------
// Error handling: detail hanya masuk log, pengguna melihat pesan ramah
// ---------------------------------------------------------------------
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

set_exception_handler(function (Throwable $e): void {
    error_log('[REC] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (APP_DEBUG) {
        error_log('[REC] Trace: ' . $e->getTraceAsString());
    }
    if (!headers_sent()) {
        http_response_code(500);
    }
    $judul = 'Terjadi Kesalahan';
    $pesan = 'Maaf, sistem mengalami kendala saat memproses permintaan Anda. '
        . 'Silakan coba lagi beberapa saat lagi.';
    if (APP_DEBUG) {
        $pesan .= ' (Detail teknis tercatat di log PHP.)';
    }
    include VIEW_PATH . '/error_page.php';
    exit;
});

// ---------------------------------------------------------------------
// Header keamanan dasar
// ---------------------------------------------------------------------
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/telegram.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';

// Model (semua file di app/models)
foreach (glob(__DIR__ . '/models/*.php') ?: [] as $modelFile) {
    require_once $modelFile;
}
