<?php
/**
 * Kumpulan fungsi bantu (format, URL, flash message, paginasi, dsb).
 */

// ---------------------------------------------------------------------
// Output & URL
// ---------------------------------------------------------------------

/**
 * Exception untuk kesalahan yang pesannya aman ditampilkan ke pengguna.
 */
class BisnisException extends RuntimeException
{
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Membentuk URL absolut-path aplikasi. Segmen base di-encode agar aman
 * bila nama folder mengandung spasi.
 */
function url(string $path = ''): string
{
    $base = implode('/', array_map('rawurlencode', explode('/', BASE_URL)));
    $path = ltrim($path, '/');

    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }

    return $base . '/' . $path;
}

function public_url(string $path = ''): string
{
    return url('public/' . ltrim($path, '/'));
}

function admin_url(string $path = ''): string
{
    return url('admin/' . ltrim($path, '/'));
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    $url = public_url('assets/' . $path);

    // Cache-busting: sisipkan waktu modifikasi file agar browser selalu
    // memuat JS/CSS terbaru setelah pembaruan aplikasi.
    $file = ROOT_PATH . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'assets'
        . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
    if (is_file($file)) {
        $url .= '?v=' . filemtime($file);
    }

    return $url;
}

function upload_url(string $file): string
{
    return url('uploads/' . rawurlencode($file));
}

/**
 * Gambar QR pembayaran: utamakan unggahan Admin di folder uploads,
 * fallback ke gambar pertama di folder QR proyek.
 *
 * @return array{url:string, file:string}|null
 */
function qr_pembayaran_info(): ?array
{
    $file = basename((string) pengaturan_get('qr_pembayaran'));
    if ($file !== '' && is_file(UPLOAD_PATH . DIRECTORY_SEPARATOR . $file)) {
        return ['url' => upload_url($file), 'file' => $file];
    }

    if (pengaturan_get('qr_folder_fallback', '1') === '0') {
        return null;
    }

    $dir = ROOT_PATH . DIRECTORY_SEPARATOR . 'QR';
    if (is_dir($dir)) {
        foreach (scandir($dir) ?: [] as $f) {
            if ($f === '.' || $f === '..') {
                continue;
            }
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)
                && is_file($dir . DIRECTORY_SEPARATOR . $f)) {
                return ['url' => url('QR/' . rawurlencode($f)), 'file' => $f];
            }
        }
    }
    return null;
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post(string $key, $default = '')
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $value;
}

function get(string $key, $default = '')
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $value;
}

function get_int(string $key, int $default = 0): int
{
    $value = filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT);
    return $value === false || $value === null ? $default : $value;
}

function post_int(string $key, int $default = 0): int
{
    $value = filter_input(INPUT_POST, $key, FILTER_VALIDATE_INT);
    return $value === false || $value === null ? $default : $value;
}

// ---------------------------------------------------------------------
// Flash message
// ---------------------------------------------------------------------

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

// ---------------------------------------------------------------------
// Format tampilan
// ---------------------------------------------------------------------

function rupiah($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function angka($angka): string
{
    return number_format((float) $angka, 0, ',', '.');
}

function tanggal_id(?string $date, bool $denganHari = false): string
{
    if ($date === null || $date === '' || $date === '0000-00-00') {
        return '-';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return '-';
    }
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    $teks = (int) date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    if ($denganHari) {
        $teks = $hari[(int) date('w', $ts)] . ', ' . $teks;
    }
    return $teks;
}

function datetime_id(?string $datetime): string
{
    if (empty($datetime)) {
        return '-';
    }
    $ts = strtotime($datetime);
    return $ts === false ? '-' : date('d/m/Y H:i', $ts) . ' WIB';
}

function jam(?string $time): string
{
    if (empty($time)) {
        return '-';
    }
    return substr($time, 0, 5);
}

function jam_rentang(?string $mulai, ?string $selesai): string
{
    if (empty($mulai) && empty($selesai)) {
        return '-';
    }
    return jam($mulai) . ' - ' . jam($selesai);
}

function status_badge(string $status): string
{
    $map = [
        'menunggu_pembayaran' => ['warning text-dark', 'Menunggu Pembayaran'],
        'terverifikasi'       => ['success', 'Terverifikasi'],
        'dibatalkan'          => ['secondary', 'Dibatalkan'],
        'aktif'               => ['success', 'Aktif'],
        'nonaktif'            => ['secondary', 'Nonaktif'],
        'selesai'             => ['info text-dark', 'Selesai'],
        'pindah'              => ['primary', 'Pindah'],
        'berhenti'            => ['danger', 'Berhenti'],
        'menunggu_verifikasi' => ['warning text-dark', 'Menunggu Verifikasi'],
    ];
    [$class, $label] = $map[$status] ?? ['light text-dark', ucfirst(str_replace('_', ' ', $status))];
    return '<span class="badge text-bg-' . $class . '">' . e($label) . '</span>';
}

function jenis_kelamin_label(string $kode): string
{
    return $kode === 'L' ? 'Laki-laki' : 'Perempuan';
}

function metode_label(string $metode): string
{
    return match ($metode) {
        'tunai'    => 'Tunai',
        'transfer' => 'Transfer Bank',
        'qris'     => 'QRIS',
        default    => ucfirst($metode),
    };
}

function selected($a, $b): string
{
    return (string) $a === (string) $b ? 'selected' : '';
}

function checked($a, $b): string
{
    return (string) $a === (string) $b ? 'checked' : '';
}

function opsi_jenjang(): array
{
    return ['TK', 'SD', 'SMP/MTs', 'SMA/MA', 'Umum'];
}

function opsi_jenis_kelas(): array
{
    return ['reguler' => 'Reguler', 'privat' => 'Privat'];
}

function opsi_paket(): array
{
    return ['semester' => 'Semester', 'harian' => 'Harian'];
}

function opsi_metode(): array
{
    return ['tunai' => 'Tunai', 'transfer' => 'Transfer Bank', 'qris' => 'QRIS'];
}

// ---------------------------------------------------------------------
// IP & log aktivitas
// ---------------------------------------------------------------------

function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return substr($ip, 0, 45);
}

/**
 * Mencatat aksi penting ke tabel log_aktivitas.
 */
function log_aktivitas(string $aksi, ?string $tabel = null, ?int $idData = null, ?string $keterangan = null, ?int $idAdmin = null): void
{
    try {
        $adminId = $idAdmin;
        if ($adminId === null && isset($_SESSION['admin']['id_admin'])) {
            $adminId = (int) $_SESSION['admin']['id_admin'];
        }
        $stmt = db()->prepare(
            'INSERT INTO log_aktivitas (id_admin, aksi, tabel, id_data, keterangan, ip_address)
             VALUES (:id_admin, :aksi, :tabel, :id_data, :ket, :ip)'
        );
        $stmt->execute([
            ':id_admin' => $adminId,
            ':aksi'     => mb_substr($aksi, 0, 50),
            ':tabel'    => $tabel !== null ? mb_substr($tabel, 0, 50) : null,
            ':id_data'  => $idData,
            ':ket'      => $keterangan !== null ? mb_substr($keterangan, 0, 255) : null,
            ':ip'       => client_ip(),
        ]);
    } catch (Throwable $e) {
        error_log('[REC] Gagal menulis log aktivitas: ' . $e->getMessage());
    }
}

// ---------------------------------------------------------------------
// Rate limit sederhana berbasis log_aktivitas (tanpa tabel tambahan)
// ---------------------------------------------------------------------

function rate_limit_count(string $aksi, int $menit): int
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM log_aktivitas
         WHERE aksi = :aksi AND ip_address = :ip
           AND created_at >= (NOW() - INTERVAL :menit MINUTE)'
    );
    $stmt->bindValue(':aksi', $aksi);
    $stmt->bindValue(':ip', client_ip());
    $stmt->bindValue(':menit', $menit, PDO::PARAM_INT);
    $stmt->execute();
    return (int) $stmt->fetchColumn();
}

function rate_limit_exceeded(string $aksi, int $max, int $menit): bool
{
    return rate_limit_count($aksi, $menit) >= $max;
}

function rate_limit_record(string $aksi, ?string $keterangan = null): void
{
    log_aktivitas($aksi, null, null, $keterangan);
}

// ---------------------------------------------------------------------
// Penomoran otomatis
// ---------------------------------------------------------------------

/**
 * Membuat nomor urut berikutnya dengan aman (GET_LOCK) untuk:
 * pendaftaran (REC-YYYYMM-0001), kuitansi (KW-YYYYMM-0001),
 * siswa (RECYYYY0001).
 */
function generate_nomor(string $jenis, string $prefix): string
{
    $map = [
        'pendaftaran' => ['pendaftaran', 'no_pendaftaran'],
        'kuitansi'    => ['pembayaran', 'no_kuitansi'],
        'siswa'       => ['siswa', 'kode_siswa'],
    ];
    if (!isset($map[$jenis])) {
        throw new InvalidArgumentException('Jenis nomor tidak dikenal.');
    }
    [$table, $column] = $map[$jenis];

    $pdo = db();
    $lockName = 'rec_seq_' . $jenis;
    $pdo->prepare('SELECT GET_LOCK(?, 5)')->execute([$lockName]);

    try {
        $stmt = $pdo->prepare("SELECT $column FROM $table WHERE $column LIKE :prefix ORDER BY $column DESC LIMIT 1");
        $stmt->execute([':prefix' => $prefix . '%']);
        $last = $stmt->fetchColumn();

        $next = 1;
        if ($last !== false && $last !== null) {
            $suffix = substr((string) $last, strlen($prefix));
            $next = (int) $suffix + 1;
        }

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    } finally {
        $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lockName]);
    }
}

function prefix_nomor_pendaftaran(?string $tanggal = null): string
{
    return 'REC-' . date('Ym', $tanggal !== null ? strtotime($tanggal) : time()) . '-';
}

function prefix_nomor_kuitansi(?string $tanggal = null): string
{
    return 'KW-' . date('Ym', $tanggal !== null ? strtotime($tanggal) : time()) . '-';
}

// ---------------------------------------------------------------------
// Paginasi
// ---------------------------------------------------------------------

function pagination_meta(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int) ceil($total / max(1, $perPage)));
    $page  = min(max(1, $page), $pages);
    $from  = $total > 0 ? ($page - 1) * $perPage + 1 : 0;

    return [
        'total'    => $total,
        'per_page' => $perPage,
        'page'     => $page,
        'pages'    => $pages,
        'offset'   => ($page - 1) * $perPage,
        'from'     => $from,
        'to'       => min($page * $perPage, $total),
    ];
}

/**
 * Merender navigasi halaman dengan mempertahankan filter query string.
 */
function pagination_links(array $meta, array $query = []): string
{
    if ($meta['pages'] <= 1) {
        return '';
    }
    $page = (int) $meta['page'];
    $pages = (int) $meta['pages'];
    $build = function (int $p) use ($query): string {
        $query['page'] = $p;
        return '?' . http_build_query($query);
    };

    $html = '<nav aria-label="Navigasi halaman"><ul class="pagination pagination-sm mb-0">';
    $html .= '<li class="page-item' . ($page <= 1 ? ' disabled' : '') . '"><a class="page-link" href="' . e($build(max(1, $page - 1))) . '">Sebelumnya</a></li>';

    $start = max(1, $page - 2);
    $end   = min($pages, $page + 2);
    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . e($build(1)) . '">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
        }
    }
    for ($i = $start; $i <= $end; $i++) {
        $html .= '<li class="page-item' . ($i === $page ? ' active' : '') . '"><a class="page-link" href="' . e($build($i)) . '">' . $i . '</a></li>';
    }
    if ($end < $pages) {
        if ($end < $pages - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . e($build($pages)) . '">' . $pages . '</a></li>';
    }

    $html .= '<li class="page-item' . ($page >= $pages ? ' disabled' : '') . '"><a class="page-link" href="' . e($build(min($pages, $page + 1))) . '">Berikutnya</a></li>';
    $html .= '</ul></nav>';
    return $html;
}

// ---------------------------------------------------------------------
// CSV
// ---------------------------------------------------------------------

function csv_download(string $filename, array $header, array $rows): never
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store');

    $out = fopen('php://output', 'w');
    // BOM agar Excel membaca UTF-8 dengan benar.
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $header, ';');
    foreach ($rows as $row) {
        fputcsv($out, array_values($row), ';');
    }
    fclose($out);
    exit;
}

// ---------------------------------------------------------------------
// Validasi kecil
// ---------------------------------------------------------------------

function valid_phone(string $phone): bool
{
    $digits = preg_replace('/\D+/', '', $phone);
    return strlen($digits) >= 9 && strlen($digits) <= 15;
}

function valid_date(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}

function valid_time(string $time): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $time);
}

function pdo_duplicate(Throwable $e): bool
{
    return $e instanceof PDOException && ($e->errorInfo[1] ?? 0) === 1062;
}

function pdo_foreign_key(Throwable $e): bool
{
    return $e instanceof PDOException && ($e->errorInfo[1] ?? 0) === 1451;
}

function valid_decimal(string $value): bool
{
    return (bool) preg_match('/^\d{1,10}([.,]\d{1,2})?$/', $value);
}

function to_decimal(string $value): float
{
    return (float) str_replace(',', '.', $value);
}

/**
 * Mengubah input nominal rupiah menjadi float.
 * Menerima format polos (250000 / 250000.50) maupun format ribuan Indonesia
 * (250.000 / 250.000,50). Mengembalikan null bila tidak valid.
 */
function parse_uang(string $value): ?float
{
    $v = str_replace(' ', '', trim($value));
    if ($v === '') {
        return null;
    }
    if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $v)) {
        $v = str_replace('.', '', $v);
        $v = str_replace(',', '.', $v);
    } elseif (preg_match('/^\d+(,\d{1,2})?$/', $v)) {
        $v = str_replace(',', '.', $v);
    } elseif (!preg_match('/^\d+(\.\d{1,2})?$/', $v)) {
        return null;
    }
    $f = (float) $v;
    if ($f < 0 || $f > 9999999999.99) {
        return null;
    }
    return round($f, 2);
}

function not_found(string $pesan = 'Data yang Anda cari tidak ditemukan.'): never
{
    http_response_code(404);
    $judul = 'Data Tidak Ditemukan';
    include VIEW_PATH . '/error_page.php';
    exit;
}

/**
 * Menampilkan pesan error validasi dalam satu blok.
 */
function render_errors(array $errors): void
{
    if (!$errors) {
        return;
    }
    echo '<div class="alert alert-danger"><ul class="mb-0 ps-3">';
    foreach ($errors as $err) {
        echo '<li>' . e($err) . '</li>';
    }
    echo '</ul></div>';
}
