<?php
require_once __DIR__ . '/../app/bootstrap.php';

$pengaturan = pengaturan_all(true);
$periodeAktif = periode_aktif();
$programList = program_all(true);
$tarifList = tarif_all();

$tarifMap = [];
foreach ($tarifList as $t) {
    $tarifMap[$t['jenis_kelas'] . '|' . $t['paket']] = (float) $t['harga'];
}

$biayaBaru = (float) ($pengaturan['biaya_pendaftaran_baru'] ?? 0);
$biayaLama = (float) ($pengaturan['biaya_pendaftaran_lama'] ?? 0);

$qrPembayaran = qr_pembayaran_info();
$adaQrPembayaran = $qrPembayaran !== null;
$adaRekeningPembayaran = trim((string) ($pengaturan['bank_norek'] ?? '')) !== '';

$errors = [];
$data = [
    'kategori'         => 'baru',
    'id_program'       => [],
    'jenis_kelas'      => '',
    'paket'            => '',
    'kode_siswa'       => '',
    'nama_lengkap'     => '',
    'jenis_kelamin'    => '',
    'tempat_lahir'     => '',
    'tanggal_lahir'    => '',
    'alamat'           => '',
    'jenjang'          => '',
    'asal_sekolah'     => '',
    'nama_wali'        => '',
    'no_hp_wali'       => '',
    'lama_nama'        => '',
    'lama_jk'          => '',
    'lama_tempat'      => '',
    'lama_tgl'         => '',
    'lama_alamat'      => '',
    'lama_jenjang'     => '',
    'lama_sekolah'     => '',
    'lama_wali'        => '',
    'lama_no_hp_wali'  => '',
    'metode_bayar'     => '',
];

if (is_post()) {
    require_csrf();

    $data['kategori']        = post('kategori') === 'lama' ? 'lama' : 'baru';
    $programInput            = post('id_program', []);
    if (!is_array($programInput)) {
        $programInput = [$programInput];
    }
    $data['id_program']      = array_values(array_unique(array_filter(array_map('intval', $programInput), fn($v) => $v > 0)));
    $data['jenis_kelas']     = post('jenis_kelas');
    $data['paket']           = post('paket');
    $data['kode_siswa']      = strtoupper(post('kode_siswa'));
    $data['nama_lengkap']    = post('nama_lengkap');
    $data['jenis_kelamin']   = post('jenis_kelamin');
    $data['tempat_lahir']    = post('tempat_lahir');
    $data['tanggal_lahir']   = post('tanggal_lahir');
    $data['alamat']          = post('alamat');
    $data['jenjang']         = post('jenjang');
    $data['asal_sekolah']    = post('asal_sekolah');
    $data['nama_wali']       = post('nama_wali');
    $data['no_hp_wali']      = post('no_hp_wali');
    $data['lama_nama']       = post('lama_nama');
    $data['lama_jk']         = post('lama_jk');
    $data['lama_tempat']     = post('lama_tempat');
    $data['lama_tgl']        = post('lama_tgl');
    $data['lama_alamat']     = post('lama_alamat');
    $data['lama_jenjang']    = post('lama_jenjang');
    $data['lama_sekolah']    = post('lama_sekolah');
    $data['lama_wali']       = post('lama_wali');
    $data['lama_no_hp_wali'] = post('lama_no_hp_wali');
    $data['metode_bayar']    = in_array(post('metode_bayar'), ['qris', 'rekening'], true)
        ? post('metode_bayar') : '';

    // Batas kiriman per IP (maks. 5 pendaftaran tercatat / jam).
    if (rate_limit_exceeded('daftar_online_terkirim', DAFTAR_MAX_ATTEMPT, DAFTAR_WINDOW_MIN)) {
        $errors[] = 'Terlalu banyak pendaftaran dari koneksi ini dalam satu jam terakhir. '
            . 'Silakan coba lagi nanti atau hubungi admin melalui WhatsApp.';
    } elseif (post('website') !== '') {
        // Honeypot terisi: indikasi bot.
        rate_limit_record('daftar_online_terkirim', 'Terdeteksi honeypot');
        log_aktivitas('daftar_online_spam', null, null, 'Honeypot terisi');
        $errors[] = 'Permintaan tidak dapat diproses. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($periodeAktif === null) {
        $errors[] = 'Pendaftaran online belum dibuka karena belum ada periode aktif. Silakan hubungi admin.';
    } else {
        log_aktivitas('daftar_online_coba', null, null, 'Percobaan pendaftaran online kategori ' . $data['kategori']);

        $simpan = null;

        if ($data['kategori'] === 'lama') {
            if ($data['kode_siswa'] === '') {
                $errors[] = 'Kode siswa wajib diisi untuk pendaftaran siswa lama.';
            } else {
                $siswa = siswa_by_kode($data['kode_siswa']);
                if ($siswa === null) {
                    $errors[] = 'Kode siswa "' . $data['kode_siswa'] . '" tidak ditemukan. Periksa kembali atau pilih siswa baru.';
                } elseif ($siswa['status'] !== 'aktif') {
                    $errors[] = 'Kode siswa "' . $data['kode_siswa'] . '" berstatus nonaktif. Silakan hubungi admin untuk mengaktifkan kembali.';
                } else {
                    $bio = siswa_ke_biodata($siswa);
                    $hp = $data['lama_no_hp_wali'] !== '' ? $data['lama_no_hp_wali'] : $bio['no_hp_wali'];
                    if ($hp === '') {
                        $errors[] = 'No HP wali wajib diisi.';
                    } elseif (!valid_phone($hp)) {
                        $errors[] = 'No HP wali tidak valid (9-15 digit angka).';
                    }

                    if (!$errors) {
                        $simpan = [
                            'kategori'         => 'lama',
                            'id_periode'       => (int) $periodeAktif['id_periode'],
                            'id_siswa'         => (int) $siswa['id_siswa'],
                            'kode_siswa_input' => $siswa['kode_siswa'],
                            'nama_calon'       => $bio['nama'],
                            'jenis_kelamin'    => $bio['jenis_kelamin'],
                            'tempat_lahir'     => $bio['tempat_lahir'],
                            'tanggal_lahir'    => $bio['tanggal_lahir'],
                            'alamat'           => $bio['alamat'],
                            'jenjang'          => $bio['jenjang'],
                            'asal_sekolah'     => $bio['asal_sekolah'],
                            'nama_wali'        => $bio['nama_wali'],
                            'no_hp_wali'       => $hp,
                            'biaya'            => pendaftaran_biaya('lama'),
                        ];
                        // Lengkapi tampilan ulang bila ada error lain.
                        $data['lama_nama']    = $bio['nama'];
                        $data['lama_jk']      = jenis_kelamin_label($bio['jenis_kelamin']);
                        $data['lama_tempat']  = $bio['tempat_lahir'];
                        $data['lama_tgl']     = $bio['tanggal_lahir'];
                        $data['lama_alamat']  = $bio['alamat'];
                        $data['lama_jenjang'] = $bio['jenjang'];
                        $data['lama_sekolah'] = $bio['asal_sekolah'];
                        $data['lama_wali']    = $bio['nama_wali'];
                    }
                }
            }
        } else {
            $bio = [
                'nama'          => $data['nama_lengkap'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'tempat_lahir'  => $data['tempat_lahir'],
                'tanggal_lahir' => $data['tanggal_lahir'],
                'alamat'        => $data['alamat'],
                'jenjang'       => $data['jenjang'],
                'asal_sekolah'  => $data['asal_sekolah'],
                'nama_wali'     => $data['nama_wali'],
                'no_hp_wali'    => $data['no_hp_wali'],
            ];
            $errors = validasi_biodata($bio, true);

            if (!$errors) {
                $simpan = [
                    'kategori'         => 'baru',
                    'id_periode'       => (int) $periodeAktif['id_periode'],
                    'id_siswa'         => null,
                    'kode_siswa_input' => null,
                    'nama_calon'       => $bio['nama'],
                    'jenis_kelamin'    => $bio['jenis_kelamin'],
                    'tempat_lahir'     => $bio['tempat_lahir'],
                    'tanggal_lahir'    => $bio['tanggal_lahir'],
                    'alamat'           => $bio['alamat'],
                    'jenjang'          => $bio['jenjang'],
                    'asal_sekolah'     => $bio['asal_sekolah'],
                    'nama_wali'        => $bio['nama_wali'],
                    'no_hp_wali'       => $bio['no_hp_wali'],
                    'biaya'            => pendaftaran_biaya('baru'),
                ];
            }
        }

        // Pilihan paket belajar berlaku untuk siswa baru maupun siswa lama.
        if (!$errors && $simpan !== null) {
            [$errPaket, $paketData] = pendaftaran_validasi_paket($data);
            $errors = array_merge($errors, $errPaket);
            if (!$errors && $paketData !== null) {
                $simpan += $paketData;
            }
        }

        if (!$errors && $simpan !== null) {
            try {
                [$idBaru, $no] = pendaftaran_create_online($simpan);
                rate_limit_record('daftar_online_terkirim', 'Pendaftaran online ' . $no);
                log_aktivitas('daftar_online', 'pendaftaran', $idBaru, 'Pendaftaran online ' . $no . ' (' . $simpan['kategori'] . ')');
                // Kirim notifikasi Telegram ke admin (kegagalan tidak membatalkan pendaftaran).
                try {
                    telegram_notifikasi_pendaftaran($idBaru);
                } catch (Throwable $e) {
                    error_log('[REC] daftar online telegram: ' . $e->getMessage());
                }
                $_SESSION['sukses_pendaftaran'][] = $no;
                $metodeDipilih = $data['metode_bayar'];
                if ($metodeDipilih === 'qris' && !$adaQrPembayaran) {
                    $metodeDipilih = '';
                }
                if ($metodeDipilih === 'rekening' && !$adaRekeningPembayaran) {
                    $metodeDipilih = '';
                }
                if ($metodeDipilih === '') {
                    $metodeDipilih = $adaQrPembayaran ? 'qris' : ($adaRekeningPembayaran ? 'rekening' : '');
                }
                if ($metodeDipilih !== '') {
                    $_SESSION['metode_bayar_pendaftaran'][$no] = $metodeDipilih;
                }
                redirect(public_url('sukses.php?no=' . rawurlencode($no)));
            } catch (Throwable $e) {
                error_log('[REC] daftar online: ' . $e->getMessage());
                $errors[] = 'Maaf, pendaftaran gagal disimpan karena kendala sistem. Silakan coba beberapa saat lagi.';
            }
        }
    }
}

$metodeDaftarAwal = $data['metode_bayar'];
if ($metodeDaftarAwal === 'qris' && !$adaQrPembayaran) {
    $metodeDaftarAwal = '';
}
if ($metodeDaftarAwal === 'rekening' && !$adaRekeningPembayaran) {
    $metodeDaftarAwal = '';
}
if ($metodeDaftarAwal === '') {
    $metodeDaftarAwal = $adaQrPembayaran ? 'qris' : ($adaRekeningPembayaran ? 'rekening' : '');
}

$programDipilih = is_array($data['id_program']) ? $data['id_program'] : [];
$jumlahProgram = count($programDipilih);
$tarifTerpilih = ($data['jenis_kelas'] !== '' && $data['paket'] !== '')
    ? ($tarifMap[$data['jenis_kelas'] . '|' . $data['paket']] ?? null)
    : null;
$biayaPaketAwal = ($data['paket'] === 'semester' && $tarifTerpilih !== null)
    ? (float) $tarifTerpilih : 0.0;
$biayaDasarAwal = $data['kategori'] === 'lama' ? $biayaLama : $biayaBaru;
$totalAwal = $biayaDasarAwal + $biayaPaketAwal;

$pageTitle = 'Pendaftaran Online';
require VIEW_PATH . '/public_header.php';
?>

<section class="page-hero" aria-labelledby="judulDaftar">
    <div class="container">
        <div class="page-hero-inner">
            <span class="page-hero-eyebrow"><i class="bi bi-pencil-square" aria-hidden="true"></i> Pendaftaran Online</span>
            <h1 id="judulDaftar">Formulir Pendaftaran Siswa Baru &amp; Lama</h1>
            <p>Isi data calon siswa dan pilih paket belajar. Setelah dikirim, Anda akan mendapatkan nomor pendaftaran beserta instruksi pembayaran.</p>
            <ol class="page-hero-steps" aria-label="Tahapan pendaftaran">
                <li><span aria-hidden="true">1</span> Kategori</li>
                <li><span aria-hidden="true">2</span> Data Siswa</li>
                <li><span aria-hidden="true">3</span> Paket Belajar</li>
                <li><span aria-hidden="true">4</span> Kirim</li>
            </ol>
        </div>
    </div>
</section>

<section class="page-shell" aria-label="Formulir pendaftaran">
    <div class="container">
        <div class="form-shell">
            <div class="card form-card border-0">
                <div class="form-card-head">
                    <div>
                        <h2><i class="bi bi-ui-checks" aria-hidden="true"></i> Lengkapi Formulir Pendaftaran</h2>
                        <p>Kolom bertanda <span class="req-mark" aria-hidden="true">*</span> wajib diisi. Data Anda disimpan aman.</p>
                    </div>
                    <span class="form-card-meta">
                        <i class="bi bi-calendar-check" aria-hidden="true"></i>
                        <?php if ($periodeAktif): ?>
                            <?= e($periodeAktif['tahun_ajaran']) ?> &middot; Semester <?= e($periodeAktif['semester']) ?>
                        <?php else: ?>
                            Belum ada periode aktif
                        <?php endif; ?>
                    </span>
                </div>
                <div class="card-body">
                    <?php if ($periodeAktif === null): ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            Pendaftaran online sedang tidak dibuka karena belum ada periode aktif.
                            Silakan hubungi admin di <?= e($pengaturan['kontak_wa_1'] ?? '-') ?>.
                        </div>
                    <?php endif; ?>

                    <?php render_errors($errors); ?>

                    <form method="post" action="<?= e(public_url('daftar.php')) ?>" id="formDaftar" novalidate autocomplete="off">
                        <?= csrf_field() ?>
                        <!-- Honeypot: tidak boleh diisi manusia -->
                        <div class="d-none" aria-hidden="true">
                            <label for="website">Website</label>
                            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="mb-4">
                            <label class="form-label required d-block">Pilih Kategori Pendaftaran</label>
                            <div class="kategori-pick">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="kategori" id="katBaru" value="baru" data-biaya="<?= e((string) $biayaBaru) ?>" <?= checked('baru', $data['kategori']) ?>>
                                    <label class="form-check-label" for="katBaru">
                                        <strong><i class="bi bi-person-plus me-1 text-brand"></i> Siswa Baru</strong>
                                        <span>Belum pernah terdaftar di Bimbel REC. Biaya pendaftaran <?= rupiah($biayaBaru) ?> + biaya paket sesuai pilihan.</span>
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="kategori" id="katLama" value="lama" data-biaya="<?= e((string) $biayaLama) ?>" <?= checked('lama', $data['kategori']) ?>>
                                    <label class="form-check-label" for="katLama">
                                        <strong><i class="bi bi-arrow-repeat me-1 text-brand"></i> Siswa Lama</strong>
                                        <span>Sudah memiliki kode siswa. Daftar ulang dengan biaya <?= rupiah($biayaLama) ?>.</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- ================= SISWA BARU ================= -->
                        <div id="blokBaru" class="form-block">
                            <h2 class="section-title form-section-title"><i class="bi bi-person-vcard me-1 text-brand"></i> Data Calon Siswa</h2>
                            <div class="row g-3">
                                <div class="col-md-7">
                                    <label for="nama_lengkap" class="form-label required">Nama Lengkap</label>
                                    <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" maxlength="100"
                                           value="<?= e($data['nama_lengkap']) ?>" data-required-baru required>
                                </div>
                                <div class="col-md-5">
                                    <label for="jenis_kelamin" class="form-label required">Jenis Kelamin</label>
                                    <select class="form-select" id="jenis_kelamin" name="jenis_kelamin" data-required-baru required>
                                        <option value="">-- Pilih --</option>
                                        <option value="L" <?= selected('L', $data['jenis_kelamin']) ?>>Laki-laki</option>
                                        <option value="P" <?= selected('P', $data['jenis_kelamin']) ?>>Perempuan</option>
                                    </select>
                                </div>
                                <div class="col-md-7">
                                    <label for="tempat_lahir" class="form-label required">Tempat Lahir</label>
                                    <input type="text" class="form-control" id="tempat_lahir" name="tempat_lahir" maxlength="60"
                                           value="<?= e($data['tempat_lahir']) ?>" data-required-baru required>
                                </div>
                                <div class="col-md-5">
                                    <label for="tanggal_lahir" class="form-label required">Tanggal Lahir</label>
                                    <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" max="<?= date('Y-m-d') ?>"
                                           value="<?= e($data['tanggal_lahir']) ?>" data-required-baru required>
                                </div>
                                <div class="col-12">
                                    <label for="alamat" class="form-label required">Alamat</label>
                                    <textarea class="form-control" id="alamat" name="alamat" rows="2" maxlength="255"
                                              data-required-baru required><?= e($data['alamat']) ?></textarea>
                                </div>
                                <div class="col-md-5">
                                    <label for="jenjang" class="form-label required">Jenjang</label>
                                    <select class="form-select" id="jenjang" name="jenjang" data-required-baru required>
                                        <option value="">-- Pilih jenjang --</option>
                                        <?php foreach (opsi_jenjang() as $j): ?>
                                            <option value="<?= e($j) ?>" <?= selected($j, $data['jenjang']) ?>><?= e($j) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-7">
                                    <label for="asal_sekolah" class="form-label required">Asal Sekolah</label>
                                    <input type="text" class="form-control" id="asal_sekolah" name="asal_sekolah" maxlength="100"
                                           value="<?= e($data['asal_sekolah']) ?>" data-required-baru required>
                                </div>
                                <div class="col-md-6">
                                    <label for="nama_wali" class="form-label required">Nama Wali / Orang Tua</label>
                                    <input type="text" class="form-control" id="nama_wali" name="nama_wali" maxlength="100"
                                           value="<?= e($data['nama_wali']) ?>" data-required-baru required>
                                </div>
                                <div class="col-md-6">
                                    <label for="no_hp_wali" class="form-label required">No HP Wali / Orang Tua</label>
                                    <input type="tel" class="form-control" id="no_hp_wali" name="no_hp_wali" maxlength="20"
                                           value="<?= e($data['no_hp_wali']) ?>" placeholder="08xxxxxxxxxx" data-required-baru required>
                                </div>
                            </div>
                        </div>

                        <!-- ================= SISWA LAMA ================= -->
                        <div id="blokLama" class="form-block" hidden>
                            <h2 class="section-title form-section-title"><i class="bi bi-arrow-repeat me-1 text-brand"></i> Data Siswa Lama</h2>
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label for="kode_siswa" class="form-label required">Kode Siswa</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control text-uppercase" id="kode_siswa" name="kode_siswa"
                                               maxlength="20" value="<?= e($data['kode_siswa']) ?>" placeholder="contoh: REC20260001">
                                        <button class="btn btn-outline-brand" type="button" id="btnCekKode"
                                                data-url="<?= e(public_url('api/cek_kode.php')) ?>">
                                            <i class="bi bi-search me-1"></i> Cek Kode
                                        </button>
                                    </div>
                                    <div class="form-text" id="infoKode">Masukkan kode siswa lalu klik "Cek Kode" untuk mengisi data secara otomatis.</div>
                                </div>
                                <div class="col-md-4">
                                    <label for="lama_no_hp_wali" class="form-label required">No HP Wali (aktif)</label>
                                    <input type="tel" class="form-control" id="lama_no_hp_wali" name="lama_no_hp_wali" maxlength="20"
                                           value="<?= e($data['lama_no_hp_wali']) ?>" placeholder="08xxxxxxxxxx">
                                </div>
                                <div class="col-12">
                                    <div class="alert alert-light border small mb-0">
                                        Data di bawah diisi otomatis dari data induk siswa dan tidak dapat diubah dari formulir ini.
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <label for="lama_nama" class="form-label">Nama Lengkap</label>
                                    <input type="text" class="form-control" id="lama_nama" name="lama_nama" value="<?= e($data['lama_nama']) ?>" readonly>
                                </div>
                                <div class="col-md-5">
                                    <label for="lama_jk" class="form-label">Jenis Kelamin</label>
                                    <input type="text" class="form-control" id="lama_jk" name="lama_jk" value="<?= e($data['lama_jk']) ?>" readonly>
                                </div>
                                <div class="col-md-7">
                                    <label for="lama_tempat" class="form-label">Tempat Lahir</label>
                                    <input type="text" class="form-control" id="lama_tempat" name="lama_tempat" value="<?= e($data['lama_tempat']) ?>" readonly>
                                </div>
                                <div class="col-md-5">
                                    <label for="lama_tgl" class="form-label">Tanggal Lahir</label>
                                    <input type="text" class="form-control" id="lama_tgl" name="lama_tgl" value="<?= e($data['lama_tgl']) ?>" readonly>
                                </div>
                                <div class="col-12">
                                    <label for="lama_alamat" class="form-label">Alamat</label>
                                    <input type="text" class="form-control" id="lama_alamat" name="lama_alamat" value="<?= e($data['lama_alamat']) ?>" readonly>
                                </div>
                                <div class="col-md-4">
                                    <label for="lama_jenjang" class="form-label">Jenjang</label>
                                    <input type="text" class="form-control" id="lama_jenjang" name="lama_jenjang" value="<?= e($data['lama_jenjang']) ?>" readonly>
                                </div>
                                <div class="col-md-8">
                                    <label for="lama_sekolah" class="form-label">Asal Sekolah</label>
                                    <input type="text" class="form-control" id="lama_sekolah" name="lama_sekolah" value="<?= e($data['lama_sekolah']) ?>" readonly>
                                </div>
                                <div class="col-md-7">
                                    <label for="lama_wali" class="form-label">Nama Wali</label>
                                    <input type="text" class="form-control" id="lama_wali" name="lama_wali" value="<?= e($data['lama_wali']) ?>" readonly>
                                </div>
                            </div>
                        </div>

                        <!-- ================= PILIHAN PAKET BELAJAR (SISWA BARU & LAMA) ================= -->
                        <div class="form-block" id="blokPaket">
                            <h2 class="section-title form-section-title"><i class="bi bi-box-seam me-1 text-brand"></i> Pilihan Paket Belajar</h2>
                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label required d-block">Program Belajar
                                        <span class="text-muted fw-normal small">(bisa pilih lebih dari satu)</span>
                                    </label>
                                    <div class="program-list" id="programList">
                                        <?php if (!$programList): ?>
                                            <div class="text-muted small">Belum ada program aktif.</div>
                                        <?php endif; ?>
                                        <?php foreach ($programList as $pr): ?>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="id_program[]"
                                                       id="program_<?= (int) $pr['id_program'] ?>" value="<?= (int) $pr['id_program'] ?>"
                                                       <?= in_array((int) $pr['id_program'], array_map('intval', $programDipilih), true) ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="program_<?= (int) $pr['id_program'] ?>">
                                                    <?= e($pr['nama_program']) ?>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="form-text">Centang satu atau lebih program yang diinginkan.</div>
                                </div>
                                <div class="col-md-3">
                                    <label for="jenis_kelas" class="form-label required">Jenis Kelas</label>
                                    <select class="form-select" id="jenis_kelas" name="jenis_kelas" required>
                                        <option value="">-- Pilih --</option>
                                        <?php foreach (opsi_jenis_kelas() as $val => $label): ?>
                                            <option value="<?= e($val) ?>" <?= selected($val, $data['jenis_kelas']) ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label required d-block">Paket</label>
                                    <div class="paket-pick d-flex gap-2 flex-wrap">
                                        <?php foreach (opsi_paket() as $val => $label): ?>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="paket" id="paket_<?= e($val) ?>"
                                                       value="<?= e($val) ?>" <?= checked($val, $data['paket']) ?> required>
                                                <label class="form-check-label" for="paket_<?= e($val) ?>"><?= e($label) ?></label>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="ringkasan-biaya mt-3 mb-0" id="ringkasanBiaya"
                                 data-biaya-pendaftaran="<?= e((string) $biayaBaru) ?>">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span>Biaya pendaftaran</span>
                                    <strong id="biayaDasarTampil"><?= rupiah($biayaDasarAwal) ?></strong>
                                </div>
                                <div class="d-flex justify-content-between small mb-1">
                                    <span>Biaya paket <span id="labelPaket"><?= $data['paket'] !== '' ? e(ucfirst($data['paket'])) : '' ?></span></span>
                                    <strong id="biayaPaket"><?= rupiah($biayaPaketAwal) ?></strong>
                                </div>
                                <hr class="my-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-semibold">Total dibayar saat pendaftaran</span>
                                    <span class="fs-5 fw-bold text-brand" id="totalAwal"><?= rupiah($totalAwal) ?></span>
                                </div>
                                <div class="form-text mt-2" id="catatanPaket">
                                    Paket semester: biaya pendaftaran + biaya paket (berlaku untuk semua program yang dipilih, tanpa biaya tambahan) dibayar sekaligus.
                                    Paket harian: hanya membayar biaya pendaftaran; biaya per pertemuan dibayar saat datang ke tempat les.
                                </div>
                            </div>
                            <script type="application/json" id="dataTarifPaket"><?= json_encode($tarifMap, JSON_UNESCAPED_UNICODE) ?></script>
                        </div>

                        <div class="form-submit-bar">
                            <div class="form-submit-note">
                                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                                <span>Data Anda disimpan aman dan hanya digunakan untuk proses pendaftaran.</span>
                            </div>
                            <button type="submit" class="btn btn-brand btn-lg" <?= $periodeAktif === null ? 'disabled' : '' ?>>
                                <i class="bi bi-send me-1" aria-hidden="true"></i> Kirim Pendaftaran
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="text-center mt-4">
                <a href="<?= e(public_url('index.php')) ?>" class="back-link"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke beranda</a>
            </div>
        </div>
    </div>
</section>

<?php require VIEW_PATH . '/public_footer.php'; ?>
