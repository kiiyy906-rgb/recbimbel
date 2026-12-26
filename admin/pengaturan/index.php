<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$all = pengaturan_all(true);
$errors = [];

$data = [
    'nama_bimbel'             => $all['nama_bimbel'] ?? 'Bimbel REC (Rina English Course)',
    'alamat'                  => $all['alamat'] ?? '',
    'kontak_wa_1'             => $all['kontak_wa_1'] ?? '',
    'kontak_wa_2'             => $all['kontak_wa_2'] ?? '',
    'biaya_pendaftaran_baru'  => $all['biaya_pendaftaran_baru'] ?? '0',
    'biaya_pendaftaran_lama'  => $all['biaya_pendaftaran_lama'] ?? '0',
    'bank_nama'               => $all['bank_nama'] ?? '',
    'bank_norek'              => $all['bank_norek'] ?? '',
    'bank_atas_nama'          => $all['bank_atas_nama'] ?? '',
    'qr_pembayaran'           => $all['qr_pembayaran'] ?? '',
];

if (is_post()) {
    require_csrf();

    $data = [
        'nama_bimbel'            => post('nama_bimbel'),
        'alamat'                 => post('alamat'),
        'kontak_wa_1'            => post('kontak_wa_1'),
        'kontak_wa_2'            => post('kontak_wa_2'),
        'biaya_pendaftaran_baru' => post('biaya_pendaftaran_baru'),
        'biaya_pendaftaran_lama' => post('biaya_pendaftaran_lama'),
        'bank_nama'              => post('bank_nama'),
        'bank_norek'             => post('bank_norek'),
        'bank_atas_nama'         => post('bank_atas_nama'),
        'qr_pembayaran'          => $all['qr_pembayaran'] ?? '',
    ];

    if ($data['nama_bimbel'] === '' || mb_strlen($data['nama_bimbel']) > 150) {
        $errors[] = 'Nama bimbel wajib diisi (maksimal 150 karakter).';
    }
    if (mb_strlen($data['alamat']) > 255) {
        $errors[] = 'Alamat maksimal 255 karakter.';
    }
    foreach (['kontak_wa_1' => 'Kontak WA 1', 'kontak_wa_2' => 'Kontak WA 2'] as $key => $label) {
        if ($data[$key] !== '' && !valid_phone($data[$key])) {
            $errors[] = $label . ' tidak valid (9-15 digit angka).';
        }
    }
    foreach (['biaya_pendaftaran_baru' => 'Biaya pendaftaran siswa baru', 'biaya_pendaftaran_lama' => 'Biaya pendaftaran siswa lama'] as $key => $label) {
        $raw = str_replace(['.', ' '], '', $data[$key]);
        if ($raw === '' || !ctype_digit($raw)) {
            $errors[] = $label . ' harus berupa angka bulat rupiah (tanpa titik/koma).';
        } else {
            $data[$key] = (string) (int) $raw;
        }
    }
    if (mb_strlen($data['bank_nama']) > 100 || mb_strlen($data['bank_atas_nama']) > 100) {
        $errors[] = 'Nama bank / atas nama maksimal 100 karakter.';
    }
    if (mb_strlen($data['bank_norek']) > 50) {
        $errors[] = 'Nomor rekening maksimal 50 karakter.';
    }

    // -----------------------------------------------------------------
    // Unggah gambar QR pembayaran
    // -----------------------------------------------------------------
    $qrBaru = null;
    $hapusQr = isset($_POST['hapus_qr']) && $_POST['hapus_qr'] === '1';
    $file = $_FILES['qr_file'] ?? null;

    if ($file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Gagal mengunggah gambar QR. Kode kesalahan: ' . (int) $file['error'] . '.';
        } elseif ((int) $file['size'] > UPLOAD_MAX_BYTES) {
            $errors[] = 'Ukuran gambar QR maksimal 2 MB.';
        } elseif (!is_uploaded_file($file['tmp_name'])) {
            $errors[] = 'Berkas unggahan tidak valid.';
        } else {
            $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
                $errors[] = 'Gambar QR hanya boleh berformat JPG atau PNG.';
            } else {
                $info = @getimagesize($file['tmp_name']);
                $tipeOk = $info !== false && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true);
                if (!$tipeOk) {
                    $errors[] = 'Isi berkas bukan gambar JPG/PNG yang valid.';
                } else {
                    if (!is_dir(UPLOAD_PATH)) {
                        @mkdir(UPLOAD_PATH, 0775, true);
                    }
                    $extFinal = $info[2] === IMAGETYPE_PNG ? 'png' : 'jpg';
                    $namaAcak = 'qr_' . bin2hex(random_bytes(10)) . '.' . $extFinal;
                    if (!move_uploaded_file($file['tmp_name'], UPLOAD_PATH . DIRECTORY_SEPARATOR . $namaAcak)) {
                        $errors[] = 'Gambar QR gagal disimpan ke folder uploads. Periksa izin folder.';
                    } else {
                        $qrBaru = $namaAcak;
                    }
                }
            }
        }
    }

    if (!$errors) {
        $simpan = [
            'nama_bimbel'            => $data['nama_bimbel'],
            'alamat'                 => $data['alamat'],
            'kontak_wa_1'            => $data['kontak_wa_1'],
            'kontak_wa_2'            => $data['kontak_wa_2'],
            'biaya_pendaftaran_baru' => $data['biaya_pendaftaran_baru'],
            'biaya_pendaftaran_lama' => $data['biaya_pendaftaran_lama'],
            'bank_nama'              => $data['bank_nama'],
            'bank_norek'             => $data['bank_norek'],
            'bank_atas_nama'         => $data['bank_atas_nama'],
        ];

        $qrLama = $all['qr_pembayaran'] ?? '';
        if ($qrBaru !== null) {
            $simpan['qr_pembayaran'] = $qrBaru;
            $simpan['qr_folder_fallback'] = '1';
            $data['qr_pembayaran'] = $qrBaru;
            if ($qrLama !== '' && is_file(UPLOAD_PATH . DIRECTORY_SEPARATOR . basename($qrLama))) {
                @unlink(UPLOAD_PATH . DIRECTORY_SEPARATOR . basename($qrLama));
            }
        } elseif ($hapusQr) {
            $simpan['qr_pembayaran'] = '';
            $simpan['qr_folder_fallback'] = '0';
            $data['qr_pembayaran'] = '';
            if ($qrLama !== '' && is_file(UPLOAD_PATH . DIRECTORY_SEPARATOR . basename($qrLama))) {
                @unlink(UPLOAD_PATH . DIRECTORY_SEPARATOR . basename($qrLama));
            }
        }

        pengaturan_set_many($simpan);
        log_aktivitas('ubah_pengaturan', 'pengaturan', null,
            'Ubah pengaturan' . ($qrBaru !== null ? ' (QR pembayaran diperbarui)' : ''));
        flash('success', 'Pengaturan berhasil disimpan.');
        redirect(admin_url('pengaturan/index.php'));
    }
}

$pageTitle = 'Pengaturan';
$active = 'pengaturan';
require VIEW_PATH . '/admin_header.php';
?>

<form method="post" action="<?= e(admin_url('pengaturan/index.php')) ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <?php render_errors($errors); ?>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-cash-coin me-1 text-brand"></i> Biaya Pendaftaran</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="biaya_pendaftaran_baru" class="form-label required">Biaya Pendaftaran Siswa Baru (Rp)</label>
                            <input type="number" class="form-control" id="biaya_pendaftaran_baru" name="biaya_pendaftaran_baru"
                                   min="0" step="1000" value="<?= e($data['biaya_pendaftaran_baru']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="biaya_pendaftaran_lama" class="form-label required">Biaya Pendaftaran Siswa Lama (Rp)</label>
                            <input type="number" class="form-control" id="biaya_pendaftaran_lama" name="biaya_pendaftaran_lama"
                                   min="0" step="1000" value="<?= e($data['biaya_pendaftaran_lama']) ?>" required>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-bank me-1 text-brand"></i> Rekening Pembayaran</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label for="bank_nama" class="form-label">Nama Bank</label>
                            <input type="text" class="form-control" id="bank_nama" name="bank_nama" maxlength="100"
                                   value="<?= e($data['bank_nama']) ?>" placeholder="contoh: BRI">
                        </div>
                        <div class="col-md-7">
                            <label for="bank_norek" class="form-label">Nomor Rekening</label>
                            <input type="text" class="form-control" id="bank_norek" name="bank_norek" maxlength="50"
                                   value="<?= e($data['bank_norek']) ?>" placeholder="contoh: 012345678901">
                        </div>
                        <div class="col-12">
                            <label for="bank_atas_nama" class="form-label">Atas Nama</label>
                            <input type="text" class="form-control" id="bank_atas_nama" name="bank_atas_nama" maxlength="100"
                                   value="<?= e($data['bank_atas_nama']) ?>" placeholder="contoh: Rinawaty">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-image me-1 text-brand"></i> Gambar QR Pembayaran</div>
                <div class="card-body">
                    <div class="row g-3 align-items-center">
                        <div class="col-md-5">
                            <?php
                            $qrUpload = !empty($data['qr_pembayaran'])
                                && is_file(UPLOAD_PATH . DIRECTORY_SEPARATOR . basename($data['qr_pembayaran']));
                            $qrAktif = qr_pembayaran_info();
                            ?>
                            <?php if ($qrUpload): ?>
                                <div class="qr-box">
                                    <img src="<?= e(upload_url($data['qr_pembayaran'])) ?>" alt="QR Pembayaran" class="img-fluid">
                                </div>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" id="hapus_qr" name="hapus_qr" value="1">
                                    <label class="form-check-label small text-danger" for="hapus_qr">Hapus gambar QR saat menyimpan</label>
                                </div>
                            <?php elseif ($qrAktif !== null): ?>
                                <div class="qr-box">
                                    <img src="<?= e($qrAktif['url']) ?>" alt="QR Pembayaran" class="img-fluid">
                                </div>
                                <div class="small text-muted mt-2">
                                    QR default dari folder <code>QR/</code> (<?= e($qrAktif['file']) ?>).
                                </div>
                                <div class="form-check mt-1">
                                    <input class="form-check-input" type="checkbox" id="hapus_qr" name="hapus_qr" value="1">
                                    <label class="form-check-label small text-danger" for="hapus_qr">Sembunyikan QR saat menyimpan</label>
                                </div>
                            <?php else: ?>
                                <div class="qr-box text-muted small px-3 py-4">Belum ada gambar QR.</div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-7">
                            <label for="qr_file" class="form-label">Unggah Gambar Baru</label>
                            <input type="file" class="form-control" id="qr_file" name="qr_file" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                            <div class="form-text">
                                Format JPG atau PNG, ukuran maksimal 2 MB. Nama berkas diacak otomatis.
                                Gambar ditampilkan pada halaman sukses pendaftaran online.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-person-lines-fill me-1 text-brand"></i> Kontak &amp; Identitas</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="nama_bimbel" class="form-label required">Nama Bimbel</label>
                            <input type="text" class="form-control" id="nama_bimbel" name="nama_bimbel" maxlength="150"
                                   value="<?= e($data['nama_bimbel']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="kontak_wa_1" class="form-label">Kontak WA 1</label>
                            <input type="text" class="form-control" id="kontak_wa_1" name="kontak_wa_1" maxlength="20"
                                   value="<?= e($data['kontak_wa_1']) ?>" placeholder="0823-xxxx-xxxx">
                        </div>
                        <div class="col-md-6">
                            <label for="kontak_wa_2" class="form-label">Kontak WA 2</label>
                            <input type="text" class="form-control" id="kontak_wa_2" name="kontak_wa_2" maxlength="20"
                                   value="<?= e($data['kontak_wa_2']) ?>" placeholder="0812-xxxx-xxxx">
                        </div>
                        <div class="col-12">
                            <label for="alamat" class="form-label">Alamat</label>
                            <textarea class="form-control" id="alamat" name="alamat" rows="2" maxlength="255"><?= e($data['alamat']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-brand"><i class="bi bi-save me-1"></i> Simpan Pengaturan</button>
                <a href="<?= e(admin_url('pengaturan/index.php')) ?>" class="btn btn-light border">Batal</a>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><i class="bi bi-eye me-1 text-brand"></i> Pratinjau Instruksi Pembayaran</div>
                <div class="card-body">
                    <p class="small text-muted">Tampilan informasi yang akan dilihat calon siswa di halaman sukses pendaftaran.</p>
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="fw-semibold mb-2"><?= e($data['nama_bimbel']) ?></div>
                        <div class="small mb-2"><span class="text-muted">Biaya siswa baru:</span> <strong><?= rupiah($data['biaya_pendaftaran_baru']) ?></strong></div>
                        <div class="small mb-3"><span class="text-muted">Biaya siswa lama:</span> <strong><?= rupiah($data['biaya_pendaftaran_lama']) ?></strong></div>
                        <?php if ($data['bank_nama'] !== '' || $data['bank_norek'] !== ''): ?>
                            <div class="rekening-box mb-2">
                                <div class="small text-muted">Transfer ke rekening</div>
                                <div class="fw-semibold"><?= e($data['bank_nama'] ?: '-') ?></div>
                                <div class="norek"><?= e($data['bank_norek'] ?: '-') ?></div>
                                <div class="small">a.n. <?= e($data['bank_atas_nama'] ?: '-') ?></div>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning py-2 small mb-2">Data rekening belum diisi.</div>
                        <?php endif; ?>
                        <div class="small text-muted"><i class="bi bi-geo-alt"></i> <?= e($data['alamat'] ?: 'Alamat belum diisi') ?></div>
                    </div>
                </div>
            </div>

            <?php
            $tgAktif = telegram_aktif();
            $tgJumlahChat = count(telegram_chat_ids());
            $tgUsername = telegram_bot_username();
            ?>
            <div class="card mt-3">
                <div class="card-header"><i class="bi bi-telegram me-1 text-brand"></i> Notifikasi Telegram</div>
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <?php if (telegram_token() === ''): ?>
                            <span class="badge text-bg-warning">Token belum diatur</span>
                        <?php elseif ($tgAktif && $tgJumlahChat > 0): ?>
                            <span class="badge text-bg-success">Aktif</span>
                        <?php elseif ($tgAktif): ?>
                            <span class="badge text-bg-warning">Aktif — belum ada chat tujuan</span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary">Nonaktif</span>
                        <?php endif; ?>
                        <?php if ($tgUsername !== ''): ?>
                            <span class="small">Bot <a href="https://t.me/<?= e(rawurlencode($tgUsername)) ?>" target="_blank" rel="noopener">@<?= e($tgUsername) ?></a></span>
                        <?php endif; ?>
                    </div>
                    <p class="small text-muted mb-2">
                        <?= $tgJumlahChat > 0
                            ? 'Notifikasi pendaftaran online baru dikirim ke ' . $tgJumlahChat . ' chat Telegram.'
                            : 'Belum ada chat tujuan. Tambahkan chat agar notifikasi pendaftaran online baru terkirim ke Telegram.' ?>
                    </p>
                    <a href="<?= e(admin_url('pengaturan/telegram.php')) ?>" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-gear me-1"></i> Atur Notifikasi Telegram
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
