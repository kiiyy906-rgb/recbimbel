<?php
/**
 * Integrasi notifikasi Telegram Bot API (opsional).
 *
 * - Token bot diatur di app/config.php (TELEGRAM_BOT_TOKEN, dari @BotFather).
 * - Daftar chat tujuan disimpan di tabel pengaturan dengan kunci
 *   `telegram_chat_ids` (dipisah koma/titik koma/baris baru) dan sakelar
 *   `telegram_notif_aktif` ('1' aktif / '0' nonaktif).
 * - Semua pemanggilan API dibungkus try/catch dan mengembalikan array
 *   {ok, description, ...}; kegagalan Telegram tidak pernah membatalkan
 *   alur pendaftaran/pembayaran.
 */

function telegram_token(): string
{
    if (!defined('TELEGRAM_BOT_TOKEN')) {
        return '';
    }
    return trim((string) TELEGRAM_BOT_TOKEN);
}

/**
 * Tampilan token tersamar untuk halaman pengaturan (tidak membocorkan token utuh).
 */
function telegram_token_masked(): string
{
    $token = telegram_token();
    if ($token === '') {
        return '';
    }
    $pos = strpos($token, ':');
    if ($pos !== false) {
        return substr($token, 0, $pos + 1) . '...' . substr($token, -4);
    }
    return '...' . substr($token, -4);
}

function telegram_aktif(): bool
{
    return telegram_token() !== '' && pengaturan_get('telegram_notif_aktif', '1') === '1';
}

/**
 * Panggil metode Bot API (POST form-urlencoded).
 * Tidak pernah melempar exception; cek kunci `ok` pada hasil.
 *
 * @param array<string, mixed> $params
 * @return array<string, mixed>
 */
function telegram_api(string $method, array $params = [], int $timeout = 0): array
{
    $token = telegram_token();
    if ($token === '') {
        return ['ok' => false, 'description' => 'Token bot Telegram belum diatur di app/config.php.'];
    }

    $method = (string) preg_replace('/[^A-Za-z0-9_]/', '', $method);
    if ($method === '') {
        return ['ok' => false, 'description' => 'Nama metode Telegram tidak valid.'];
    }

    $timeout = $timeout > 0
        ? $timeout
        : (int) (defined('TELEGRAM_API_TIMEOUT') ? TELEGRAM_API_TIMEOUT : 8);
    $url = 'https://api.telegram.org/bot' . $token . '/' . $method;

    try {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch === false) {
                return ['ok' => false, 'description' => 'Gagal memulai koneksi cURL.'];
            }
            $opts = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => http_build_query($params),
                CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'],
            ];
            if (defined('CURLOPT_IPRESOLVE') && defined('CURL_IPRESOLVE_V4')) {
                $opts[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
            }
            curl_setopt_array($ch, $opts);
            $raw = curl_exec($ch);
            $err = curl_error($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($raw === false) {
                return ['ok' => false, 'description' => 'Koneksi ke Telegram gagal: ' . ($err !== '' ? $err : 'tidak ada respons')];
            }
        } else {
            $context = stream_context_create([
                'http' => [
                    'method'        => 'POST',
                    'header'        => "Content-Type: application/x-www-form-urlencoded\r\nAccept: application/json\r\n",
                    'content'       => http_build_query($params),
                    'timeout'       => $timeout,
                    'ignore_errors' => true,
                ],
            ]);
            $raw = @file_get_contents($url, false, $context);
            $status = 0;
            if ($raw === false) {
                return ['ok' => false, 'description' => 'Koneksi ke Telegram gagal (periksa koneksi internet server).'];
            }
        }

        $data = json_decode((string) $raw, true);
        if (!is_array($data)) {
            return ['ok' => false, 'description' => 'Respons Telegram tidak valid (HTTP ' . $status . ').'];
        }
        $data['ok'] = !empty($data['ok']);
        if (!$data['ok'] && empty($data['description'])) {
            $data['description'] = 'Permintaan ke Telegram gagal (HTTP ' . $status . ').';
        }
        return $data;
    } catch (Throwable $e) {
        return ['ok' => false, 'description' => 'Kesalahan integrasi Telegram: ' . $e->getMessage()];
    }
}

/**
 * Informasi bot (getMe), di-cache per request.
 *
 * @return array<string, mixed>
 */
function telegram_bot_info(bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }
    if (telegram_token() === '') {
        return $cache = ['ok' => false, 'description' => 'Token bot Telegram belum diatur.'];
    }
    return $cache = telegram_api('getMe');
}

function telegram_bot_username(): string
{
    $info = telegram_bot_info();
    if (empty($info['ok'])) {
        return '';
    }
    return (string) ($info['result']['username'] ?? '');
}

/**
 * Chat ID / username kanal yang valid (angka, boleh negatif untuk grup, atau @username).
 */
function telegram_valid_chat_id(string $id): bool
{
    return (bool) (preg_match('/^-?\d{5,20}$/', $id) || preg_match('/^@[A-Za-z0-9_]{4,32}$/', $id));
}

/**
 * @return array<int, string>
 */
function telegram_chat_ids(): array
{
    $raw = pengaturan_get('telegram_chat_ids', '');
    return telegram_parse_chat_ids($raw);
}

/**
 * @return array<int, string>
 */
function telegram_parse_chat_ids(string $raw): array
{
    $parts = preg_split('/[\s,;]+/', trim($raw)) ?: [];
    $ids = [];
    foreach ($parts as $part) {
        $part = trim((string) $part);
        if ($part !== '' && telegram_valid_chat_id($part)) {
            $ids[$part] = $part;
        }
    }
    return array_values($ids);
}

/**
 * Kirim pesan HTML ke satu chat.
 *
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function telegram_send_message(string $chatId, string $text, array $extra = []): array
{
    return telegram_api('sendMessage', array_merge([
        'chat_id'                  => $chatId,
        'text'                     => $text,
        'parse_mode'               => 'HTML',
        'disable_web_page_preview' => true,
    ], $extra));
}

/**
 * Kirim pesan ke semua chat tujuan.
 * Bila $paksa = false, hanya mengirim ketika integrasi aktif.
 *
 * @return array{sent:int, failed:int, errors:array<int, string>, chat_ids:array<int, string>}
 */
function telegram_notify(string $text, bool $paksa = false): array
{
    $result = ['sent' => 0, 'failed' => 0, 'errors' => [], 'chat_ids' => []];
    if (!$paksa && !telegram_aktif()) {
        return $result;
    }
    $ids = telegram_chat_ids();
    if (!$ids) {
        return $result;
    }
    foreach ($ids as $chatId) {
        $res = telegram_send_message($chatId, $text);
        if (!empty($res['ok'])) {
            $result['sent']++;
            $result['chat_ids'][] = $chatId;
        } else {
            $result['failed']++;
            $desc = (string) ($res['description'] ?? 'Gagal mengirim pesan.');
            $result['errors'][] = $chatId . ': ' . $desc;
        }
    }
    return $result;
}

/**
 * Ambil chat yang pernah berinteraksi dengan bot (lewat getUpdates).
 * Dipakai tombol "Deteksi Chat ID": admin cukup mengirim /start ke bot.
 *
 * @return array{ok:bool, description:string, chats:array<int, array<string, string>>}
 */
function telegram_discover_chats(): array
{
    $res = telegram_api('getUpdates', [
        'timeout'         => 0,
        'limit'           => 100,
        'allowed_updates' => json_encode(['message', 'edited_message', 'channel_post', 'my_chat_member']),
    ], 8);

    if (empty($res['ok'])) {
        return [
            'ok'          => false,
            'description' => (string) ($res['description'] ?? 'Gagal mengambil pembaruan bot.'),
            'chats'       => [],
        ];
    }

    $chats = [];
    foreach (($res['result'] ?? []) as $update) {
        if (!is_array($update)) {
            continue;
        }
        $chat = null;
        foreach (['message', 'edited_message', 'channel_post', 'my_chat_member'] as $key) {
            if (isset($update[$key]['chat']) && is_array($update[$key]['chat'])) {
                $chat = $update[$key]['chat'];
                break;
            }
        }
        if ($chat === null || !isset($chat['id'])) {
            continue;
        }
        $id = (string) $chat['id'];
        $nama = trim(((string) ($chat['first_name'] ?? '')) . ' ' . ((string) ($chat['last_name'] ?? '')));
        if ($nama === '') {
            $nama = (string) ($chat['title'] ?? '');
        }
        if ($nama === '') {
            $nama = (string) ($chat['username'] ?? $id);
        }
        $chats[$id] = [
            'id'             => $id,
            'nama'           => $nama,
            'username'       => (string) ($chat['username'] ?? ''),
            'tipe'           => (string) ($chat['type'] ?? ''),
            'pesan_terakhir' => (string) ($update['message']['text'] ?? ''),
        ];
    }

    return ['ok' => true, 'description' => '', 'chats' => array_values($chats)];
}

/**
 * URL absolut aplikasi berdasarkan host permintaan saat ini (untuk tautan di pesan Telegram).
 */
function telegram_absolute_url(string $path): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', $host)) {
        $host = 'localhost';
    }
    return ($https ? 'https://' : 'http://') . $host . $path;
}

/**
 * Susun pesan HTML Telegram untuk sebuah pendaftaran.
 */
function telegram_pesan_pendaftaran(array $p): string
{
    $id = (int) ($p['id_pendaftaran'] ?? 0);
    $programs = [];
    foreach (pendaftaran_program_list($id) as $row) {
        $nama = trim((string) ($row['nama_program'] ?? ''));
        if ($nama !== '') {
            $programs[] = $nama;
        }
    }
    if (!$programs && !empty($p['nama_program'])) {
        $programs[] = (string) $p['nama_program'];
    }

    $kategori = ($p['kategori'] ?? '') === 'baru' ? 'Siswa Baru' : 'Siswa Lama';
    $paket = (string) ($p['paket'] ?? '');
    $jenisKelas = (string) ($p['jenis_kelas'] ?? '');
    $total = pendaftaran_total_awal($p);

    $lines = [];
    $lines[] = '🔔 <b>Pendaftaran Baru — ' . e(APP_SHORT) . '</b>';
    $lines[] = '';
    $lines[] = '🧾 No: <code>' . e((string) ($p['no_pendaftaran'] ?? '-')) . '</code>';
    $lines[] = '👤 ' . e((string) ($p['nama_calon'] ?? '-')) . ' (' . e($kategori) . ')';
    $lines[] = '📱 HP Wali: ' . e((string) ($p['no_hp_wali'] ?? '-'));
    if ($programs) {
        $lines[] = '📚 Program (' . count($programs) . '): ' . e(implode(', ', $programs));
    }
    if ($jenisKelas !== '' || $paket !== '') {
        $lines[] = '🏷️ Paket: ' . e(ucfirst($jenisKelas) . ($paket !== '' ? ' · ' . ucfirst($paket) : ''));
    }
    if ($paket === 'semester') {
        $paketRp = pendaftaran_tagihan_paket($p);
        $lines[] = '💳 Total dibayar: <b>' . e(rupiah($total)) . '</b>';
        $lines[] = '   <i>Pendaftaran ' . e(rupiah((float) ($p['biaya'] ?? 0)))
            . ' + paket ' . e(rupiah($paketRp)) . ' (tanpa biaya tambahan program)</i>';
    } else {
        $lines[] = '💳 Dibayar saat daftar: <b>' . e(rupiah($total)) . '</b>';
        $lines[] = '   <i>Paket harian: tarif per pertemuan dibayar saat datang</i>';
    }
    $statusLabel = match ((string) ($p['status'] ?? '')) {
        'menunggu_pembayaran' => 'Menunggu verifikasi',
        'terverifikasi'       => 'Terverifikasi',
        'dibatalkan'          => 'Dibatalkan',
        default               => (string) ($p['status'] ?? '-'),
    };
    $lines[] = '🕒 ' . e(datetime_id((string) ($p['tanggal_daftar'] ?? '')));
    $lines[] = '📌 Status: ' . e($statusLabel);

    $url = telegram_absolute_url(admin_url('pendaftaran/detail.php?id=' . $id));
    $lines[] = '';
    $lines[] = '👉 <a href="' . e($url) . '">Buka Detail &amp; Verifikasi</a>';

    return implode("\n", $lines);
}

/**
 * Kirim notifikasi pendaftaran baru ke chat Telegram tujuan.
 *
 * @return array{sent:int, failed:int, errors:array<int, string>, chat_ids:array<int, string>}
 */
function telegram_notifikasi_pendaftaran(int $idPendaftaran, bool $paksa = false): array
{
    $kosong = ['sent' => 0, 'failed' => 0, 'errors' => [], 'chat_ids' => []];
    try {
        if (!$paksa && !telegram_aktif()) {
            return $kosong;
        }
        $p = pendaftaran_by_id($idPendaftaran);
        if ($p === null) {
            return ['sent' => 0, 'failed' => 0, 'errors' => ['Pendaftaran tidak ditemukan.'], 'chat_ids' => []];
        }
        return telegram_notify(telegram_pesan_pendaftaran($p), $paksa);
    } catch (Throwable $e) {
        error_log('[REC] telegram_notifikasi_pendaftaran: ' . $e->getMessage());
        return ['sent' => 0, 'failed' => 0, 'errors' => [$e->getMessage()], 'chat_ids' => []];
    }
}
