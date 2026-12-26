<?php
/**
 * Konfigurasi aplikasi.
 * Ubah bagian database bila username/password MySQL Anda berbeda.
 */

date_default_timezone_set('Asia/Jakarta');

// ---------------------------------------------------------------------
// Identitas aplikasi
// ---------------------------------------------------------------------
define('APP_NAME', 'Sistem Informasi Manajemen Bimbel REC');
define('APP_SHORT', 'Bimbel REC');
define('APP_LEMBAGA', 'Rina English Course');

// Tampilkan pesan teknis saat pengembangan. Set false untuk produksi.
define('APP_DEBUG', true);

// ---------------------------------------------------------------------
// Database (XAMPP default: root tanpa password)
// ---------------------------------------------------------------------
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'bimbel_rec');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ---------------------------------------------------------------------
// Path & URL
// ---------------------------------------------------------------------
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', __DIR__);
define('VIEW_PATH', __DIR__ . '/views');
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024); // 2 MB

/**
 * Deteksi base URL otomatis dari DocumentRoot, sehingga aplikasi tetap
 * berjalan meski folder proyek diganti namanya.
 */
$docRoot = '';
if (!empty($_SERVER['DOCUMENT_ROOT'])) {
    $real = realpath($_SERVER['DOCUMENT_ROOT']);
    if ($real !== false) {
        $docRoot = rtrim(str_replace('\\', '/', $real), '/');
    }
}
$rootPath = str_replace('\\', '/', ROOT_PATH);
$baseUrl  = '';
if ($docRoot !== '' && str_starts_with($rootPath, $docRoot)) {
    $baseUrl = substr($rootPath, strlen($docRoot));
}
define('BASE_URL', rtrim($baseUrl, '/'));

// ---------------------------------------------------------------------
// Notifikasi Telegram Bot API (opsional)
// ---------------------------------------------------------------------
// Token bot dari @BotFather. Kosongkan untuk menonaktifkan integrasi.
// Bisa diisi lewat environment variable TELEGRAM_BOT_TOKEN, atau lewat
// file app/config.local.php (tidak ikut Git) yang berisi:
//   <?php define('TELEGRAM_BOT_TOKEN', 'token-bot-anda');
// Chat ID tujuan diatur dari panel admin: Pengaturan -> Notifikasi Telegram.
$telegramBotToken = getenv('TELEGRAM_BOT_TOKEN');
if (($telegramBotToken === false || trim((string) $telegramBotToken) === '')
    && is_file(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}
if (!defined('TELEGRAM_BOT_TOKEN')) {
    define('TELEGRAM_BOT_TOKEN', ($telegramBotToken !== false && trim((string) $telegramBotToken) !== '')
        ? trim((string) $telegramBotToken)
        : '');
}
unset($telegramBotToken);
define('TELEGRAM_API_TIMEOUT', 8); // batas waktu request ke Telegram (detik)

// Batas keamanan
define('LOGIN_MAX_ATTEMPT', 5);      // gagal login per IP
define('LOGIN_WINDOW_MIN', 15);      // dalam menit
// SEMENTARA NONAKTIF: true = batasi percobaan login gagal, false = tanpa batas.
// Ubah kembali ke true setelah pengecekan panel Admin selesai.
define('LOGIN_THROTTLE_ENABLED', false);
define('DAFTAR_MAX_ATTEMPT', 5);     // kirim formulir pendaftaran per IP
define('DAFTAR_WINDOW_MIN', 60);     // dalam menit
define('PER_PAGE', 10);
