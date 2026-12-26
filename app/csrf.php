<?php
/**
 * Proteksi CSRF untuk seluruh form POST.
 */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token)
        && $token !== ''
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Hentikan permintaan bila token CSRF tidak valid.
 */
function require_csrf(): void
{
    if (!csrf_valid()) {
        http_response_code(419);
        $judul = 'Sesi Kedaluwarsa';
        $pesan = 'Token keamanan tidak valid atau sesi Anda sudah berakhir. Silakan muat ulang halaman lalu coba lagi.';
        include VIEW_PATH . '/error_page.php';
        exit;
    }
}
