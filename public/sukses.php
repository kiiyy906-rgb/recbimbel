<?php
require_once __DIR__ . '/../app/bootstrap.php';

$pengaturan = pengaturan_all(true);
$no = get('no');
$diizinkan = $_SESSION['sukses_pendaftaran'] ?? [];
$errors = [];

// Lookup mandiri: nomor pendaftaran + no HP wali.
if (is_post() && post('aksi') === 'cari') {
    require_csrf();
    $cariNo = strtoupper(post('no_pendaftaran'));
    $cariHp = post('no_hp_wali');

    $p = $cariNo !== '' ? pendaftaran_by_no($cariNo) : null;
    $hpCocok = false;
    if ($p !== null) {
        $a = preg_replace('/\D+/', '', (string) $p['no_hp_wali']);
        $b = preg_replace('/\D+/', '', $cariHp);
        $hpCocok = $a !== '' && $a === $b;
    }

    if ($p === null || !$hpCocok) {
        $errors[] = 'Nomor pendaftaran atau no HP wali tidak cocok. Periksa kembali data Anda.';
    } else {
        $_SESSION['sukses_pendaftaran'][] = $p['no_pendaftaran'];
        redirect(public_url('sukses.php?no=' . rawurlencode($p['no_pendaftaran'])));
    }
}

$pendaftaran = null;
if ($no !== '' && in_array($no, $diizinkan, true)) {
    $pendaftaran = pendaftaran_by_no($no);
}

// Metode yang dipilih saat mendaftar (bila ada), agar halaman sukses
// langsung menampilkan panel yang sesuai.
$metodeDisimpan = '';
if ($pendaftaran !== null) {
    $pref = $_SESSION['metode_bayar_pendaftaran'][$pendaftaran['no_pendaftaran']] ?? '';
    if (in_array($pref, ['qris', 'rekening'], true)) {
        $metodeDisimpan = $pref;
    }
}

$pageTitle = 'Pendaftaran Berhasil';
require VIEW_PATH . '/public_header.php';

$qr = qr_pembayaran_info();
$adaQr = $qr !== null;
$adaRekening = trim((string) ($pengaturan['bank_norek'] ?? '')) !== '';

$programPendaftaran = $pendaftaran !== null ? pendaftaran_program_list((int) $pendaftaran['id_pendaftaran']) : [];
if ($pendaftaran !== null && !$programPendaftaran && !empty($pendaftaran['id_program'])) {
    $programPendaftaran = [[
        'id_program'   => (int) $pendaftaran['id_program'],
        'nama_program' => $pendaftaran['nama_program'] ?: '-',
        'jenis_kelas'  => $pendaftaran['jenis_kelas'],
        'paket'        => $pendaftaran['paket'],
        'tarif'        => $pendaftaran['tarif'],
    ]];
}
$jumlahProgram = count($programPendaftaran);
$namaProgramSemua = implode(', ', array_column($programPendaftaran, 'nama_program'));
$punyaPaket = $pendaftaran !== null && ($jumlahProgram > 0 || !empty($pendaftaran['id_program']));
$totalTagihan = $pendaftaran !== null ? pendaftaran_total_awal($pendaftaran) : 0.0;
$biayaPaket = $pendaftaran !== null ? pendaftaran_tagihan_paket($pendaftaran) : 0.0;

$heroState = '';
$heroTitle = 'Cek Status Pendaftaran';
$heroSub = 'Masukkan nomor pendaftaran dan no HP wali untuk menampilkan kembali nomor pendaftaran serta instruksi pembayaran Anda.';
if ($pendaftaran !== null) {
    if ($pendaftaran['status'] === 'menunggu_pembayaran') {
        $heroTitle = 'Pendaftaran Berhasil Dikirim';
        $heroSub = 'Simpan nomor pendaftaran Anda, lalu selesaikan pembayaran sesuai instruksi di bawah ini.';
        $heroState = 'is-success';
    } elseif ($pendaftaran['status'] === 'terverifikasi') {
        $heroTitle = 'Pendaftaran Sudah Terverifikasi';
        $heroSub = 'Pembayaran Anda telah diterima dan dikonfirmasi admin. Simpan halaman ini sebagai bukti pendaftaran.';
        $heroState = 'is-success';
    } else {
        $heroTitle = 'Pendaftaran Dibatalkan';
        $heroSub = 'Silakan hubungi admin untuk informasi lebih lanjut mengenai pendaftaran ini.';
        $heroState = 'is-cancelled';
    }
}
?>

<section class="page-hero <?= e($heroState) ?>" aria-labelledby="judulStatus">
    <div class="container">
        <div class="page-hero-inner">
            <span class="page-hero-eyebrow"><i class="bi bi-receipt" aria-hidden="true"></i> Layanan Pendaftaran</span>
            <h1 id="judulStatus"><?= e($heroTitle) ?></h1>
            <p><?= e($heroSub) ?></p>
        </div>
    </div>
</section>

<section class="page-shell" aria-label="Status pendaftaran">
    <div class="container">
        <div class="form-shell">

            <?php if ($pendaftaran === null): ?>
                <!-- ============ FORM PENCARIAN ============ -->
                <div class="lookup-card">
                    <div class="lookup-card-body">
                        <div class="lookup-head">
                            <div class="lookup-icon" aria-hidden="true"><i class="bi bi-search"></i></div>
                            <h2>Lihat Instruksi Pembayaran</h2>
                            <p>
                                Masukkan nomor pendaftaran dan no HP wali yang digunakan saat mendaftar
                                untuk menampilkan kembali nomor pendaftaran dan instruksi pembayaran.
                            </p>
                        </div>
                        <?php render_errors($errors); ?>
                        <form method="post" action="<?= e(public_url('sukses.php')) ?>" class="lookup-form" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="cari">
                            <div class="mb-3">
                                <label for="no_pendaftaran" class="form-label required">Nomor Pendaftaran</label>
                                <input type="text" class="form-control text-uppercase" id="no_pendaftaran" name="no_pendaftaran"
                                       placeholder="REC-202612-0001" maxlength="25" value="<?= e(post('no_pendaftaran')) ?>" autocomplete="off" required>
                            </div>
                            <div class="mb-4">
                                <label for="no_hp_wali" class="form-label required">No HP Wali</label>
                                <input type="tel" class="form-control" id="no_hp_wali" name="no_hp_wali"
                                       placeholder="08xxxxxxxxxx" maxlength="20" value="<?= e(post('no_hp_wali')) ?>" inputmode="tel" autocomplete="tel" required>
                            </div>
                            <button type="submit" class="btn btn-brand w-100"><i class="bi bi-search me-1" aria-hidden="true"></i> Tampilkan</button>
                        </form>
                        <div class="lookup-tips" aria-label="Tips pencarian">
                            <span><i class="bi bi-receipt" aria-hidden="true"></i> Nomor pendaftaran ada di halaman sukses</span>
                            <span><i class="bi bi-shield-check" aria-hidden="true"></i> Gunakan no HP wali yang sama</span>
                        </div>
                        <div class="lookup-foot">
                            <a href="<?= e(public_url('daftar.php')) ?>">Belum mendaftar? Isi formulir pendaftaran</a>
                        </div>
                    </div>
                </div>

            <?php else:
                $statusIcon = 'bi-hourglass-split';
                $statusIconClass = 'is-pending';
                if ($pendaftaran['status'] === 'terverifikasi') {
                    $statusIcon = 'bi-patch-check-fill';
                    $statusIconClass = 'is-verified';
                } elseif ($pendaftaran['status'] !== 'menunggu_pembayaran') {
                    $statusIcon = 'bi-x-circle';
                    $statusIconClass = 'is-cancelled';
                }
                ?>
                <!-- ============ HASIL PENDAFTARAN ============ -->
                <div class="result-card">
                    <div class="result-card-head">
                        <div class="result-id">
                            <span class="result-status-icon <?= e($statusIconClass) ?>" aria-hidden="true"><i class="bi <?= e($statusIcon) ?>"></i></span>
                            <div>
                                <span class="result-label">Nomor Pendaftaran</span>
                                <div class="result-no" id="nomorPendaftaran"><?= e($pendaftaran['no_pendaftaran']) ?></div>
                            </div>
                        </div>
                        <div class="result-total">
                            <span>Total dibayar saat pendaftaran</span>
                            <strong><?= rupiah($totalTagihan) ?></strong>
                        </div>
                    </div>
                    <div class="result-card-body">
                        <dl class="row detail-list mb-0">
                            <div class="col-sm-6">
                                <dt>Nama Calon Siswa</dt>
                                <dd><?= e($pendaftaran['nama_calon']) ?></dd>
                            </div>
                            <div class="col-sm-6">
                                <dt>Kategori</dt>
                                <dd><?= $pendaftaran['kategori'] === 'baru' ? 'Siswa Baru' : 'Siswa Lama' ?><?= $pendaftaran['kode_siswa'] ? ' (' . e($pendaftaran['kode_siswa']) . ')' : '' ?></dd>
                            </div>
                            <?php if ($punyaPaket): ?>
                                <div class="col-sm-6">
                                    <dt>Program Belajar</dt>
                                    <dd>
                                        <?= e($namaProgramSemua ?: '-') ?>
                                        <?php if ($jumlahProgram > 1): ?>
                                            <span class="badge text-bg-light border ms-1"><?= $jumlahProgram ?> program</span>
                                        <?php endif; ?>
                                    </dd>
                                </div>
                                <div class="col-sm-6">
                                    <dt>Paket Belajar</dt>
                                    <dd>
                                        <?= e(ucfirst((string) $pendaftaran['jenis_kelas'])) ?> &middot; Paket <?= e(ucfirst((string) $pendaftaran['paket'])) ?>
                                        <?php if (($pendaftaran['paket'] ?? '') === 'harian'): ?>
                                            <span class="text-muted">(<?= rupiah($pendaftaran['tarif']) ?> / pertemuan)</span>
                                        <?php endif; ?>
                                    </dd>
                                </div>
                            <?php endif; ?>
                            <div class="col-sm-6">
                                <dt>Periode</dt>
                                <dd><?= e($pendaftaran['tahun_ajaran']) ?> &middot; <?= e($pendaftaran['semester']) ?></dd>
                            </div>
                            <div class="col-sm-6">
                                <dt>Status</dt>
                                <dd><?= status_badge($pendaftaran['status']) ?></dd>
                            </div>
                        </dl>

                        <?php if ($punyaPaket): ?>
                            <div class="result-section-label">Rincian Biaya Pendaftaran</div>
                            <div class="biaya-list">
                                <div class="biaya-line">
                                    <span>Biaya pendaftaran (<?= $pendaftaran['kategori'] === 'baru' ? 'siswa baru' : 'siswa lama' ?>)</span>
                                    <span><?= rupiah($pendaftaran['biaya']) ?></span>
                                </div>
                                <?php if ($biayaPaket > 0): ?>
                                    <div class="biaya-line">
                                        <span>Biaya paket <?= e((string) $pendaftaran['paket']) ?> (<?= e((string) $pendaftaran['jenis_kelas']) ?><?= $jumlahProgram > 1 ? ', ' . $jumlahProgram . ' program tanpa biaya tambahan' : '' ?>)</span>
                                        <span><?= rupiah($biayaPaket) ?></span>
                                    </div>
                                <?php else: ?>
                                    <div class="biaya-line is-muted">
                                        <span>Biaya paket harian (<?= e((string) $pendaftaran['jenis_kelas']) ?><?= $jumlahProgram > 1 ? ', ' . $jumlahProgram . ' program' : '' ?>)</span>
                                        <span><?= rupiah($pendaftaran['tarif']) ?> / pertemuan, dibayar saat datang</span>
                                    </div>
                                <?php endif; ?>
                                <div class="biaya-total">
                                    <span>Total dibayar saat pendaftaran</span>
                                    <strong><?= rupiah($totalTagihan) ?></strong>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($pendaftaran['status'] === 'menunggu_pembayaran'): ?>
                <div class="payment-card">
                    <div class="payment-card-head">
                        <span class="pay-icon" aria-hidden="true"><i class="bi bi-credit-card"></i></span>
                        <h2>Instruksi Pembayaran</h2>
                    </div>
                    <div class="payment-card-body">

                        <ol class="step-list">
                            <li>Bayar tepat sebesar <strong><?= rupiah($totalTagihan) ?></strong> sesuai petunjuk di bawah.</li>
                            <?php if ($punyaPaket && ($pendaftaran['paket'] ?? '') === 'harian'): ?>
                                <li>Biaya paket harian sebesar <strong><?= rupiah($pendaftaran['tarif']) ?> per pertemuan</strong>
                                    <u>tidak dibayar sekarang</u>; pembayaran harian dilakukan saat datang ke tempat les.</li>
                            <?php endif; ?>
                            <li>Simpan bukti pembayaran (foto struk / tangkapan layar bukti transfer).</li>
                            <li>Konfirmasi ke admin melalui WhatsApp dengan menyebutkan nomor pendaftaran
                                <strong><?= e($pendaftaran['no_pendaftaran']) ?></strong>.</li>
                            <li>Admin akan memeriksa pembayaran dan memverifikasi pendaftaran Anda.</li>
                        </ol>

                        <?php if ($punyaPaket && ($pendaftaran['paket'] ?? '') === 'semester'): ?>
                            <div class="alert alert-light border small">
                                Total <strong><?= rupiah($totalTagihan) ?></strong> terdiri dari biaya pendaftaran
                                <strong><?= rupiah($pendaftaran['biaya']) ?></strong> + biaya paket semester
                                <strong><?= rupiah($biayaPaket) ?></strong>
                                (<?= e($namaProgramSemua ?: '-') ?>, <?= e((string) $pendaftaran['jenis_kelas']) ?><?= $jumlahProgram > 1 ? ', ' . $jumlahProgram . ' program tanpa biaya tambahan' : '' ?>).
                                Keduanya dibayar sekaligus saat pendaftaran.
                            </div>
                        <?php endif; ?>

                        <?php if ($adaQr || $adaRekening): ?>
                            <?php
                            // Utamakan metode yang dipilih saat pendaftaran; bila tidak
                            // tersedia, pilih QR bila ada, selain itu rekening.
                            $metodeAwal = $metodeDisimpan;
                            if ($metodeAwal === 'qris' && !$adaQr) {
                                $metodeAwal = '';
                            }
                            if ($metodeAwal === 'rekening' && !$adaRekening) {
                                $metodeAwal = '';
                            }
                            if ($metodeAwal === '') {
                                $metodeAwal = $adaQr ? 'qris' : 'rekening';
                            }
                            ?>
                            <div class="mt-1 payment-choice" data-payment-choice>
                                <div class="small fw-semibold text-muted text-uppercase mb-2">Pilih Metode Pembayaran</div>
                                <?php if ($adaQr): ?>
                                    <input type="radio" class="btn-check" name="metode_bayar" id="metodeBayarQris"
                                           value="qris" autocomplete="off" <?= $metodeAwal === 'qris' ? 'checked' : '' ?>>
                                    <label class="btn btn-outline-brand me-2 mb-2" for="metodeBayarQris">
                                        <i class="bi bi-qr-code me-1"></i> QRIS
                                    </label>
                                <?php endif; ?>
                                <?php if ($adaRekening): ?>
                                    <input type="radio" class="btn-check" name="metode_bayar" id="metodeBayarRekening"
                                           value="rekening" autocomplete="off" <?= $metodeAwal === 'rekening' ? 'checked' : '' ?>>
                                    <label class="btn btn-outline-brand me-2 mb-2" for="metodeBayarRekening">
                                        <i class="bi bi-bank me-1"></i> No Rekening
                                    </label>
                                <?php endif; ?>

                                <div class="payment-panels">
                                    <?php if ($adaQr): ?>
                                        <div data-payment-panel="qris">
                                            <div class="small fw-semibold text-muted text-uppercase mb-2">Scan QRIS</div>
                                            <div class="qr-box text-center">
                                                <img src="<?= e($qr['url']) ?>" alt="QR Pembayaran Bimbel REC">
                                            </div>
                                            <div class="form-text">
                                                Scan kode QR di atas menggunakan aplikasi bank atau e-wallet yang mendukung QRIS.
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($adaRekening): ?>
                                        <div data-payment-panel="rekening">
                                            <div class="small fw-semibold text-muted text-uppercase mb-2">Transfer ke No Rekening</div>
                                            <div class="rekening-box mb-2">
                                                <div class="fw-semibold"><?= e($pengaturan['bank_nama'] ?? 'Bank') ?></div>
                                                <div class="norek d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                                    <span><?= e($pengaturan['bank_norek'] ?? '') ?></span>
                                                    <button type="button" class="btn btn-sm btn-outline-brand"
                                                            data-copy-text="<?= e($pengaturan['bank_norek'] ?? '') ?>">
                                                        <i class="bi bi-clipboard me-1"></i> Salin
                                                    </button>
                                                </div>
                                                <div class="small">a.n. <?= e($pengaturan['bank_atas_nama'] ?? '-') ?></div>
                                            </div>
                                            <div class="form-text">
                                                Transfer tepat sebesar total tagihan ke rekening di atas, lalu simpan bukti transfer.
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="small text-muted mt-3">
                                    <i class="bi bi-whatsapp text-success me-1"></i>
                                    Konfirmasi: <?= e($pengaturan['kontak_wa_1'] ?? '-') ?>
                                    <?php if (!empty($pengaturan['kontak_wa_2'])): ?> / <?= e($pengaturan['kontak_wa_2']) ?><?php endif; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning mb-0 mt-1">
                                <i class="bi bi-exclamation-triangle me-1"></i>
                                Instruksi pembayaran belum diatur oleh admin. Silakan hubungi admin melalui WhatsApp
                                di bawah ini untuk informasi pembayaran.
                                <div class="small text-muted mt-2">
                                    <i class="bi bi-whatsapp text-success me-1"></i>
                                    Konfirmasi: <?= e($pengaturan['kontak_wa_1'] ?? '-') ?>
                                    <?php if (!empty($pengaturan['kontak_wa_2'])): ?> / <?= e($pengaturan['kontak_wa_2']) ?><?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php elseif ($pendaftaran['status'] === 'terverifikasi'): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-patch-check me-1"></i>
                        Pendaftaran <strong><?= e($pendaftaran['no_pendaftaran']) ?></strong> sudah diverifikasi admin.
                        Silakan hubungi admin untuk informasi jadwal dan program belajar.
                    </div>
                <?php else: ?>
                    <div class="alert alert-secondary">
                        Pendaftaran ini telah dibatalkan. Silakan hubungi admin bila membutuhkan informasi lebih lanjut.
                    </div>
                <?php endif; ?>

                <div class="d-flex flex-wrap gap-2 justify-content-center result-actions">
                    <?php if ($pendaftaran['status'] === 'menunggu_pembayaran'): ?>
                        <button type="button" class="btn btn-brand" onclick="window.print()">
                            <i class="bi bi-printer me-1" aria-hidden="true"></i> Cetak Instruksi
                        </button>
                    <?php endif; ?>
                    <a href="<?= e(public_url('index.php')) ?>" class="btn btn-outline-secondary">Kembali ke Beranda</a>
                </div>
            <?php endif; ?>

        </div>
    </div>
</section>

<?php require VIEW_PATH . '/public_footer.php'; ?>
