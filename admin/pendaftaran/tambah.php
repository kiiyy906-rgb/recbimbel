<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$periodeAktif = periode_aktif();
$biayaBaru = pendaftaran_biaya('baru');
$biayaLama = pendaftaran_biaya('lama');
$programList = program_all(true);
$tarifList = tarif_all();
$admin = admin_user();

$tarifMap = [];
foreach ($tarifList as $t) {
    $tarifMap[$t['jenis_kelas'] . '|' . $t['paket']] = (float) $t['harga'];
}

$errors = [];
$data = [
    'kategori'          => 'baru',
    'id_program'        => [],
    'jenis_kelas'       => '',
    'paket'             => '',
    'kode_siswa'        => '',
    'nama_lengkap'      => '',
    'jenis_kelamin'     => '',
    'tempat_lahir'      => '',
    'tanggal_lahir'     => '',
    'alamat'            => '',
    'jenjang'           => '',
    'asal_sekolah'      => '',
    'nama_wali'         => '',
    'no_hp_wali'        => '',
    'lama_nama'         => '',
    'lama_jk'           => '',
    'lama_tempat'       => '',
    'lama_tgl'          => '',
    'lama_alamat'       => '',
    'lama_jenjang'      => '',
    'lama_sekolah'      => '',
    'lama_wali'         => '',
    'lama_no_hp_wali'   => '',
    'metode'            => 'tunai',
    'tanggal_bayar'     => date('Y-m-d'),
    'keterangan_bayar'  => '',
    'catatan'           => '',
];

if (is_post()) {
    require_csrf();
    foreach (array_keys($data) as $k) {
        $data[$k] = post($k);
    }
    $data['kategori'] = $data['kategori'] === 'lama' ? 'lama' : 'baru';
    $programInput = $data['id_program'];
    if (!is_array($programInput)) {
        $programInput = [$programInput];
    }
    $data['id_program'] = array_values(array_unique(array_filter(array_map('intval', $programInput), fn($v) => $v > 0)));
    $data['kode_siswa'] = strtoupper($data['kode_siswa']);

    if ($periodeAktif === null) {
        $errors[] = 'Belum ada periode aktif. Aktifkan periode terlebih dahulu di menu Periode.';
    }

    // Pembayaran
    if (!in_array($data['metode'], ['tunai', 'transfer', 'qris'], true)) {
        $errors[] = 'Metode pembayaran wajib dipilih.';
    }
    if (!valid_date($data['tanggal_bayar'])) {
        $errors[] = 'Tanggal pembayaran tidak valid.';
    } elseif ($data['tanggal_bayar'] > date('Y-m-d')) {
        $errors[] = 'Tanggal pembayaran tidak boleh melebihi hari ini.';
    }
    if (mb_strlen($data['keterangan_bayar']) > 255) {
        $errors[] = 'Keterangan pembayaran maksimal 255 karakter.';
    }
    if (mb_strlen($data['catatan']) > 255) {
        $errors[] = 'Catatan maksimal 255 karakter.';
    }

    $simpan = null;

    if ($data['kategori'] === 'lama') {
        if ($data['kode_siswa'] === '') {
            $errors[] = 'Kode siswa wajib diisi untuk pendaftaran siswa lama.';
        } else {
            $siswa = siswa_by_kode($data['kode_siswa']);
            if ($siswa === null) {
                $errors[] = 'Kode siswa "' . $data['kode_siswa'] . '" tidak ditemukan.';
            } elseif ($siswa['status'] !== 'aktif') {
                $errors[] = 'Siswa dengan kode "' . $data['kode_siswa'] . '" berstatus nonaktif. Aktifkan kembali terlebih dahulu.';
            } else {
                $bio = siswa_ke_biodata($siswa);
                $hp = $data['lama_no_hp_wali'] !== '' ? $data['lama_no_hp_wali'] : $bio['no_hp_wali'];
                if ($hp === '') {
                    $errors[] = 'No HP wali wajib diisi (data siswa belum memiliki no HP wali).';
                } elseif (!valid_phone($hp)) {
                    $errors[] = 'No HP wali tidak valid (9-15 digit angka).';
                }

                $data['lama_nama']    = $bio['nama'];
                $data['lama_jk']      = jenis_kelamin_label($bio['jenis_kelamin']);
                $data['lama_tempat']  = $bio['tempat_lahir'];
                $data['lama_tgl']     = $bio['tanggal_lahir'];
                $data['lama_alamat']  = $bio['alamat'];
                $data['lama_jenjang'] = $bio['jenjang'];
                $data['lama_sekolah'] = $bio['asal_sekolah'];
                $data['lama_wali']    = $bio['nama_wali'];

                $simpan = [
                    'kategori'      => 'lama',
                    'kode_siswa'    => $siswa['kode_siswa'],
                    'nama_calon'    => $bio['nama'],
                    'jenis_kelamin' => $bio['jenis_kelamin'],
                    'tempat_lahir'  => $bio['tempat_lahir'],
                    'tanggal_lahir' => $bio['tanggal_lahir'],
                    'alamat'        => $bio['alamat'],
                    'jenjang'       => $bio['jenjang'],
                    'asal_sekolah'  => $bio['asal_sekolah'],
                    'nama_wali'     => $bio['nama_wali'],
                    'no_hp_wali'    => $hp,
                    'biaya'         => $biayaLama,
                ];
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
        $errorsBio = validasi_biodata($bio, true);
        $errors = array_merge($errors, $errorsBio);

        $simpan = [
            'kategori'      => 'baru',
            'kode_siswa'    => '',
            'nama_calon'    => $bio['nama'],
            'jenis_kelamin' => $bio['jenis_kelamin'],
            'tempat_lahir'  => $bio['tempat_lahir'],
            'tanggal_lahir' => $bio['tanggal_lahir'],
            'alamat'        => $bio['alamat'],
            'jenjang'       => $bio['jenjang'],
            'asal_sekolah'  => $bio['asal_sekolah'],
            'nama_wali'     => $bio['nama_wali'],
            'no_hp_wali'    => $bio['no_hp_wali'],
            'biaya'         => $biayaBaru,
        ];
    }

    // Pilihan paket belajar berlaku untuk siswa baru maupun siswa lama.
    if (!$errors && $simpan !== null) {
        [$errPaket, $paketData] = pendaftaran_validasi_paket($data);
        $errors = array_merge($errors, $errPaket);
        if (!$errors && $paketData !== null) {
            $simpan += $paketData;
        }
    }

    if (!$errors && $simpan !== null && $periodeAktif !== null) {
        $simpan['id_periode']       = (int) $periodeAktif['id_periode'];
        $simpan['metode']           = $data['metode'];
        $simpan['tanggal_bayar']    = $data['tanggal_bayar'];
        $simpan['keterangan_bayar'] = $data['keterangan_bayar'];
        $simpan['catatan']          = $data['catatan'];

        try {
            $hasil = pendaftaran_create_langsung($simpan, (int) $admin['id_admin']);
            log_aktivitas('pendaftaran_langsung', 'pendaftaran', $hasil['id_pendaftaran'],
                'Pendaftaran langsung ' . $hasil['no_pendaftaran'] . '; siswa ' . $hasil['kode_siswa']
                . '; kuitansi ' . $hasil['no_kuitansi']
                . (!empty($hasil['no_kuitansi_program']) ? '; kuitansi paket ' . $hasil['no_kuitansi_program'] : ''));
            flash('success', 'Pendaftaran langsung ' . $hasil['no_pendaftaran'] . ' tersimpan dan terverifikasi. '
                . 'Kode siswa: ' . $hasil['kode_siswa'] . '. Kuitansi: ' . $hasil['no_kuitansi'] . '.'
                . (!empty($hasil['no_kuitansi_program'])
                    ? ' Kuitansi paket semester: ' . $hasil['no_kuitansi_program'] . '.'
                    : ''));
            redirect(admin_url('pendaftaran/detail.php?id=' . $hasil['id_pendaftaran']));
        } catch (BisnisException $e) {
            $errors[] = $e->getMessage();
        } catch (Throwable $e) {
            error_log('[REC] pendaftaran langsung: ' . $e->getMessage());
            $errors[] = 'Pendaftaran gagal disimpan karena kendala sistem. Tidak ada data yang diubah.';
        }
    }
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

$pageTitle = 'Input Pendaftaran Langsung';
$active = 'pendaftaran';
require VIEW_PATH . '/admin_header.php';
?>

<div class="row justify-content-center">
    <div class="col-xl-10">
        <?php if ($periodeAktif === null): ?>
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle me-1"></i>
                Belum ada periode aktif. <a href="<?= e(admin_url('periode/index.php')) ?>" class="alert-link">Aktifkan periode</a>
                terlebih dahulu sebelum mencatat pendaftaran.
            </div>
        <?php else: ?>
            <div class="alert alert-info d-flex gap-2">
                <i class="bi bi-info-circle mt-1"></i>
                <div class="small">
                    Pendaftaran akan dicatat pada periode aktif <strong><?= e($periodeAktif['tahun_ajaran']) ?> &middot; <?= e($periodeAktif['semester']) ?></strong>
                    dengan jalur <strong>langsung</strong> dan status <strong>terverifikasi</strong>.
                    Data siswa, pembayaran pendaftaran, dan nomor kuitansi dibuat otomatis dalam satu transaksi.
                </div>
            </div>
        <?php endif; ?>

        <?php render_errors($errors); ?>

        <form method="post" action="<?= e(admin_url('pendaftaran/tambah.php')) ?>" id="formDaftar" novalidate autocomplete="off">
            <?= csrf_field() ?>
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-person-vcard me-1 text-brand"></i> Data Pendaftar</div>
                <div class="card-body">
                    <div class="mb-4">
                        <label class="form-label required d-block">Kategori Pendaftaran</label>
                        <div class="kategori-pick">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="kategori" id="katBaru" value="baru" data-biaya="<?= e((string) $biayaBaru) ?>" <?= checked('baru', $data['kategori']) ?>>
                                <label class="form-check-label" for="katBaru">
                                    <strong><i class="bi bi-person-plus me-1 text-brand"></i> Siswa Baru</strong>
                                    <span>Buat data siswa baru. Biaya pendaftaran <?= rupiah($biayaBaru) ?> + biaya paket sesuai pilihan.</span>
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="kategori" id="katLama" value="lama" data-biaya="<?= e((string) $biayaLama) ?>" <?= checked('lama', $data['kategori']) ?>>
                                <label class="form-check-label" for="katLama">
                                    <strong><i class="bi bi-arrow-repeat me-1 text-brand"></i> Siswa Lama</strong>
                                    <span>Tautkan ke siswa yang sudah ada lewat kode siswa. Biaya <?= rupiah($biayaLama) ?>.</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div id="blokBaru">
                        <h2 class="section-title">Data Calon Siswa</h2>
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
                                <textarea class="form-control" id="alamat" name="alamat" rows="2" maxlength="255" data-required-baru required><?= e($data['alamat']) ?></textarea>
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
                                       value="<?= e($data['no_hp_wali']) ?>" data-required-baru required>
                            </div>
                            </div>
                    </div>

                    <div id="blokLama" hidden>
                        <h2 class="section-title">Data Siswa Lama</h2>
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label for="kode_siswa" class="form-label required">Kode Siswa</label>
                                <div class="input-group">
                                    <input type="text" class="form-control text-uppercase" id="kode_siswa" name="kode_siswa"
                                           maxlength="20" value="<?= e($data['kode_siswa']) ?>" placeholder="contoh: REC20260001">
                                    <button class="btn btn-outline-brand" type="button" id="btnCekKode"
                                            data-url="<?= e(admin_url('ajax/cek_siswa.php')) ?>">
                                        <i class="bi bi-search me-1"></i> Cek Kode
                                    </button>
                                </div>
                                <div class="form-text" id="infoKode">Masukkan kode siswa lalu klik "Cek Kode" untuk menampilkan data siswa.</div>
                            </div>
                            <div class="col-md-4">
                                <label for="lama_no_hp_wali" class="form-label">No HP Wali (kontak aktif)</label>
                                <input type="tel" class="form-control" id="lama_no_hp_wali" name="lama_no_hp_wali" maxlength="20"
                                       value="<?= e($data['lama_no_hp_wali']) ?>" placeholder="Kosongkan = pakai data siswa">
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

                    <div class="mt-4" id="blokPaket">
                        <h2 class="section-title"><i class="bi bi-box-seam me-1 text-brand"></i> Pilihan Paket Belajar</h2>
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label required d-block">Program Belajar
                                    <span class="text-muted fw-normal small">(bisa pilih lebih dari satu)</span>
                                </label>
                                <div class="border rounded p-2" id="programList">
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
                                <div class="d-flex gap-2 flex-wrap">
                                    <?php foreach (opsi_paket() as $val => $label): ?>
                                        <div class="form-check form-check-inline border rounded px-3 py-2 mb-0">
                                            <input class="form-check-input" type="radio" name="paket" id="paket_<?= e($val) ?>"
                                                   value="<?= e($val) ?>" <?= checked($val, $data['paket']) ?> required>
                                            <label class="form-check-label" for="paket_<?= e($val) ?>"><?= e($label) ?></label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-light border mt-3 mb-0" id="ringkasanBiaya"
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
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-cash-coin me-1 text-brand"></i> Pembayaran Pendaftaran &amp; Paket (Langsung Terverifikasi)</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="metode" class="form-label required">Metode Pembayaran</label>
                            <select class="form-select" id="metode" name="metode" required>
                                <?php foreach (opsi_metode() as $val => $label): ?>
                                    <option value="<?= e($val) ?>" <?= selected($val, $data['metode']) ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="tanggal_bayar" class="form-label required">Tanggal Pembayaran</label>
                            <input type="date" class="form-control" id="tanggal_bayar" name="tanggal_bayar"
                                   value="<?= e($data['tanggal_bayar']) ?>" max="<?= e(date('Y-m-d')) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nominal</label>
                            <div class="form-control bg-light fw-bold">
                                <span id="infoNominal"><?= rupiah($data['kategori'] === 'lama' ? $biayaLama : $biayaBaru) ?></span>
                            </div>
                            <div class="form-text">Total sesuai kategori dan paket belajar yang dipilih.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="keterangan_bayar" class="form-label">Keterangan Pembayaran (opsional)</label>
                            <input type="text" class="form-control" id="keterangan_bayar" name="keterangan_bayar" maxlength="255"
                                   value="<?= e($data['keterangan_bayar']) ?>" placeholder="contoh: Lunas tunai di kantor">
                        </div>
                        <div class="col-md-6">
                            <label for="catatan" class="form-label">Catatan Pendaftaran (opsional)</label>
                            <input type="text" class="form-control" id="catatan" name="catatan" maxlength="255"
                                   value="<?= e($data['catatan']) ?>">
                        </div>
                        <?php require VIEW_PATH . '/payment_info.php'; ?>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-brand btn-lg" <?= $periodeAktif === null ? 'disabled' : '' ?>
                        data-confirm="Simpan pendaftaran langsung? Status akan langsung terverifikasi dan kuitansi diterbitkan.">
                    <i class="bi bi-save me-1"></i> Simpan &amp; Terbitkan Kuitansi
                </button>
                <a href="<?= e(admin_url('pendaftaran/index.php')) ?>" class="btn btn-light border btn-lg">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
