<?php
/**
 * Pengaturan notifikasi Telegram (bot @BotFather).
 *
 * Token bot diatur di app/config.php (TELEGRAM_BOT_TOKEN); halaman ini
 * mengelola chat ID tujuan, sakelar aktif/nonaktif, deteksi chat lewat
 * getUpdates, dan pengiriman pesan uji.
 */
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$errors = [];
$detected = [];

if (is_post()) {
    require_csrf();
    $action = (string) post('action', 'simpan');

    if ($action === 'simpan') {
        $aktif = (isset($_POST['telegram_notif_aktif']) && $_POST['telegram_notif_aktif'] === '1') ? '1' : '0';
        $rawIds = (string) post('telegram_chat_ids');
        $parts = preg_split('/[\s,;]+/', trim($rawIds)) ?: [];
        $ids = [];
        $invalid = [];
        foreach ($parts as $part) {
            $part = trim((string) $part);
            if ($part === '') {
                continue;
            }
            if (telegram_valid_chat_id($part)) {
                $ids[$part] = $part;
            } else {
                $invalid[] = $part;
            }
        }
        if ($invalid) {
            $errors[] = 'Chat ID / username tidak valid: ' . implode(', ', array_slice($invalid, 0, 5))
                . '. Gunakan ID chat berupa angka (boleh diawali - untuk grup) atau @username kanal, pisahkan dengan koma atau baris baru.';
        }
        if (!$errors) {
            pengaturan_set_many([
                'telegram_notif_aktif' => $aktif,
                'telegram_chat_ids'    => implode(',', array_values($ids)),
            ]);
            log_aktivitas('ubah_pengaturan', 'pengaturan', null, 'Ubah pengaturan notifikasi Telegram');
            flash('success', 'Pengaturan notifikasi Telegram berhasil disimpan.');
            redirect(admin_url('pengaturan/telegram.php'));
        }
    } elseif ($action === 'uji') {
        $chatIds = telegram_chat_ids();
        if (!$chatIds) {
            $errors[] = 'Belum ada Chat ID tujuan yang tersimpan. Deteksi chat terlebih dahulu atau isi Chat ID lalu klik Simpan.';
        } else {
            $text = '🔔 <b>Uji Notifikasi — ' . e(APP_SHORT) . "</b>\n\n"
                . "Integrasi Telegram berhasil terhubung. Notifikasi pendaftaran online baru akan dikirim ke chat ini.\n"
                . '🕒 ' . e(datetime_id(date('Y-m-d H:i:s')));
            $hasil = telegram_notify($text, true);
            if ($hasil['sent'] > 0 && $hasil['failed'] === 0) {
                log_aktivitas('uji_telegram', 'pengaturan', null, 'Kirim pesan uji Telegram ke ' . $hasil['sent'] . ' chat');
                flash('success', 'Pesan uji Telegram terkirim ke ' . $hasil['sent'] . ' chat.');
                redirect(admin_url('pengaturan/telegram.php'));
            } elseif ($hasil['sent'] > 0) {
                flash('warning', 'Pesan uji terkirim ke ' . $hasil['sent'] . ' chat, gagal ke ' . $hasil['failed'] . ' chat: '
                    . implode('; ', $hasil['errors']));
                redirect(admin_url('pengaturan/telegram.php'));
            } else {
                $errors[] = 'Pesan uji gagal dikirim: ' . implode('; ', $hasil['errors'] ?: ['tidak ada chat tujuan.']);
            }
        }
    } elseif ($action === 'deteksi') {
        $res = telegram_discover_chats();
        if (empty($res['ok'])) {
            $errors[] = 'Gagal mengambil pembaruan bot: ' . $res['description'];
        } elseif (empty($res['chats'])) {
            flash('warning', 'Belum ada chat yang terdeteksi. Buka bot di Telegram, kirim /start, lalu klik Deteksi Chat ID lagi.');
            redirect(admin_url('pengaturan/telegram.php'));
        } else {
            $detected = $res['chats'];
        }
    } elseif ($action === 'tambah_chat') {
        $chatId = trim((string) post('chat_id'));
        if (!telegram_valid_chat_id($chatId)) {
            $errors[] = 'Chat ID yang dipilih tidak valid.';
        } else {
            $ids = telegram_chat_ids();
            if (!in_array($chatId, $ids, true)) {
                $ids[] = $chatId;
                pengaturan_set('telegram_chat_ids', implode(',', $ids));
                log_aktivitas('ubah_pengaturan', 'pengaturan', null, 'Tambah chat tujuan Telegram ' . $chatId);
                flash('success', 'Chat ' . $chatId . ' ditambahkan ke daftar tujuan.');
            } else {
                flash('info', 'Chat ' . $chatId . ' sudah ada di daftar tujuan.');
            }
            redirect(admin_url('pengaturan/telegram.php'));
        }
    } else {
        $errors[] = 'Aksi tidak dikenal.';
    }
}

$botInfo = telegram_bot_info();
$botOk = !empty($botInfo['ok']);
$botUsername = $botOk ? (string) ($botInfo['result']['username'] ?? '') : '';
$botName = $botOk ? (string) ($botInfo['result']['first_name'] ?? '') : '';
$botError = $botOk ? '' : (string) ($botInfo['description'] ?? 'Tidak dapat terhubung ke Telegram.');

$aktifTersimpan = pengaturan_get('telegram_notif_aktif', '1') === '1';
$chatIdsTersimpan = telegram_chat_ids();

$formAktif = $aktifTersimpan;
$formChatIds = implode("\n", $chatIdsTersimpan);
if (is_post() && post('action', 'simpan') === 'simpan' && $errors) {
    $formAktif = isset($_POST['telegram_notif_aktif']) && $_POST['telegram_notif_aktif'] === '1';
    $formChatIds = (string) post('telegram_chat_ids');
}

$tipeChat = [
    'private'    => 'Pribadi',
    'group'      => 'Grup',
    'supergroup' => 'Supergrup',
    'channel'    => 'Kanal',
];

$pageTitle = 'Notifikasi Telegram';
$active = 'telegram';
require VIEW_PATH . '/admin_header.php';
?>

<div class="row g-3">
    <div class="col-lg-7">
        <?php render_errors($errors); ?>

        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-telegram me-1 text-brand"></i> Status Bot Telegram</div>
            <div class="card-body">
                <?php if (telegram_token() === ''): ?>
                    <div class="alert alert-warning py-2 small mb-0">
                        Token bot belum diatur. Isi <code>TELEGRAM_BOT_TOKEN</code> di <code>app/config.php</code>.
                    </div>
                <?php elseif ($botOk): ?>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="badge text-bg-success">Terhubung</span>
                        <span class="fw-semibold"><?= e($botName !== '' ? $botName : 'Bot') ?></span>
                        <?php if ($botUsername !== ''): ?>
                            <a href="https://t.me/<?= e(rawurlencode($botUsername)) ?>" target="_blank" rel="noopener" class="small">
                                @<?= e($botUsername) ?>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="small text-muted">
                        Token bot: <code><?= e(telegram_token_masked()) ?></code> (diatur di <code>app/config.php</code>).
                        Ubah token di file tersebut bila mengganti bot dari @BotFather.
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger py-2 small mb-0">
                        Bot gagal terhubung: <?= e($botError) ?>
                        <div class="mt-1">Periksa token <code>TELEGRAM_BOT_TOKEN</code> di <code>app/config.php</code> dan koneksi internet server.</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-sliders me-1 text-brand"></i> Chat Tujuan &amp; Sakelar Notifikasi</div>
            <div class="card-body">
                <form method="post" action="<?= e(admin_url('pengaturan/telegram.php')) ?>" novalidate>
                    <?= csrf_field() ?>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="telegram_notif_aktif"
                               name="telegram_notif_aktif" value="1" <?= $formAktif ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="telegram_notif_aktif">
                            Kirim notifikasi Telegram saat ada pendaftaran online baru
                        </label>
                    </div>

                    <label for="telegram_chat_ids" class="form-label">Chat ID / Username Tujuan</label>
                    <textarea class="form-control font-monospace" id="telegram_chat_ids" name="telegram_chat_ids"
                              rows="4" maxlength="2000"
                              placeholder="contoh:&#10;123456789&#10;-1001234567890"><?= e($formChatIds) ?></textarea>
                    <div class="form-text">
                        Satu tujuan per baris atau pisahkan dengan koma. ID pribadi berupa angka positif, ID grup diawali tanda minus
                        (mis. <code>-100…</code>), atau <code>@username</code> kanal publik.
                    </div>

                    <div class="alert alert-light border small mt-3 mb-3">
                        <div class="fw-semibold mb-1">Cara mendaftarkan chat tujuan:</div>
                        <ol class="mb-0 ps-3">
                            <li>Buka bot <strong><?= $botUsername !== '' ? '<a href="https://t.me/' . e(rawurlencode($botUsername)) . '" target="_blank" rel="noopener">@' . e($botUsername) . '</a>' : '@BotFather Anda' ?></strong> di aplikasi Telegram.</li>
                            <li>Tekan <strong>Start</strong> atau kirim pesan <code>/start</code> ke bot.</li>
                            <li>Klik tombol <strong>Deteksi Chat ID</strong> di bawah, lalu tambahkan chat yang muncul.</li>
                            <li>Klik <strong>Kirim Pesan Uji</strong> untuk memastikan pesan masuk ke Telegram.</li>
                        </ol>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" name="action" value="simpan" class="btn btn-brand">
                            <i class="bi bi-save me-1"></i> Simpan
                        </button>
                        <button type="submit" name="action" value="deteksi" class="btn btn-light border">
                            <i class="bi bi-search me-1"></i> Deteksi Chat ID
                        </button>
                        <button type="submit" name="action" value="uji" class="btn btn-light border">
                            <i class="bi bi-send me-1"></i> Kirim Pesan Uji
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($detected): ?>
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-chat-dots me-1 text-brand"></i> Chat Terdeteksi</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Nama</th>
                                    <th>Chat ID</th>
                                    <th>Tipe</th>
                                    <th>Pesan Terakhir</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($detected as $chat): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold small"><?= e($chat['nama'] !== '' ? $chat['nama'] : '-') ?></div>
                                            <?php if ($chat['username'] !== ''): ?>
                                                <div class="text-muted" style="font-size:.72rem">@<?= e($chat['username']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="font-monospace small"><?= e($chat['id']) ?></td>
                                        <td class="small"><?= e($tipeChat[$chat['tipe']] ?? $chat['tipe']) ?></td>
                                        <td class="small text-muted"><?= e($chat['pesan_terakhir'] !== '' ? $chat['pesan_terakhir'] : '-') ?></td>
                                        <td class="text-end">
                                            <form method="post" action="<?= e(admin_url('pengaturan/telegram.php')) ?>" class="d-inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="tambah_chat">
                                                <input type="hidden" name="chat_id" value="<?= e($chat['id']) ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-plus-lg me-1"></i> Tambahkan
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer small text-muted bg-light">
                    Daftar chat diambil dari pembaruan bot (<code>getUpdates</code>). Chat yang sudah ditambahkan bisa dilihat pada daftar tujuan di atas.
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-info-circle me-1 text-brand"></i> Ringkasan Integrasi</div>
            <div class="card-body">
                <ul class="list-unstyled small mb-3">
                    <li class="mb-2">
                        <span class="text-muted">Status notifikasi:</span>
                        <?php if (!$aktifTersimpan): ?>
                            <span class="badge text-bg-secondary">Nonaktif</span>
                        <?php elseif (!$chatIdsTersimpan): ?>
                            <span class="badge text-bg-warning">Aktif — belum ada chat tujuan</span>
                        <?php else: ?>
                            <span class="badge text-bg-success">Aktif</span>
                        <?php endif; ?>
                    </li>
                    <li class="mb-2">
                        <span class="text-muted">Chat tujuan tersimpan:</span>
                        <strong><?= count($chatIdsTersimpan) ?></strong>
                        <?php if ($chatIdsTersimpan): ?>
                            <div class="mt-1 d-flex flex-wrap gap-1">
                                <?php foreach ($chatIdsTersimpan as $cid): ?>
                                    <span class="badge text-bg-light border font-monospace fw-normal"><?= e($cid) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </li>
                    <li class="mb-2">
                        <span class="text-muted">Token bot:</span>
                        <code><?= e(telegram_token_masked() ?: '-') ?></code>
                    </li>
                </ul>
                <div class="small text-muted">
                    <div class="fw-semibold text-dark mb-1">Yang dikirim ke Telegram:</div>
                    Setiap ada <strong>pendaftaran online baru</strong> (siswa baru maupun siswa lama) berstatus
                    <code>menunggu_pembayaran</code>, bot mengirim pesan berisi nomor pendaftaran, nama calon, HP wali,
                    daftar program yang dipilih, paket, total dibayar saat daftar, waktu daftar, dan tautan ke halaman detail
                    admin untuk verifikasi.
                </div>
                <div class="alert alert-light border small mt-3 mb-0">
                    Pengiriman bersifat satu arah (sistem → Telegram) dan tidak memblokir pendaftaran: bila Telegram gagal
                    dihubungi, data pendaftaran tetap tersimpan dan galat dicatat di log PHP.
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <a href="<?= e(admin_url('pengaturan/index.php')) ?>" class="btn btn-light border">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Pengaturan
            </a>
        </div>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
