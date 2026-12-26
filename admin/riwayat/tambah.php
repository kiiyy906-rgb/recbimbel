<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$periodeList = periode_all();
$programList = program_all();
$tarifList = tarif_all();
$admin = admin_user();

$idSiswaGet = get_int('id_siswa');

// Periode default: periode tempat siswa punya pendaftaran terverifikasi,
// atau periode aktif bila tidak ditentukan.
$defaultPeriode = 0;
if ($idSiswaGet > 0) {
    $periodeSiswa = riwayat_periode_siswa($idSiswaGet);
    if ($periodeSiswa) {
        $defaultPeriode = (int) $periodeSiswa[0]['id_periode'];
    }
}
if ($defaultPeriode === 0) {
    $aktif = periode_aktif();
    if ($aktif !== null) {
        $defaultPeriode = (int) $aktif['id_periode'];
    }
}

$errors = [];
$data = [
    'id_siswa'      => $idSiswaGet,
    'id_periode'    => get_int('id_periode') ?: $defaultPeriode,
    'id_program'    => '',
    'id_kelas'      => '',
    'jenis_kelas'   => '',
    'paket'         => '',
    'tanggal_mulai' => '',
    'status'        => 'aktif',
    'catatan'       => '',
];

if (is_post()) {
    require_csrf();
    $data = [
        'id_siswa'      => post_int('id_siswa'),
        'id_periode'    => post_int('id_periode'),
        'id_program'    => post_int('id_program'),
        'id_kelas'      => post_int('id_kelas'),
        'jenis_kelas'   => post('jenis_kelas'),
        'paket'         => post('paket'),
        'tanggal_mulai' => post('tanggal_mulai'),
        'status'        => post('status'),
        'catatan'       => post('catatan'),
    ];

    $errors = riwayat_validasi($data);
    if (!$errors) {
        try {
            $idBaru = riwayat_create($data, (int) $admin['id_admin']);
            $siswa = siswa_by_id($data['id_siswa']);
            $prog = program_by_id($data['id_program']);
            log_aktivitas('pilih_program', 'riwayat_program', $idBaru,
                'Program siswa ' . ($siswa['kode_siswa'] ?? '-') . ': ' . ($prog['nama_program'] ?? '-')
                . ' (' . $data['jenis_kelas'] . '/' . $data['paket'] . ')');
            flash('success', 'Program siswa berhasil disimpan. Tarif ' . rupiah(tarif_harga($data['jenis_kelas'], $data['paket']))
                . ' disalin dari tabel tarif.');
            redirect(admin_url('riwayat/detail.php?id=' . $idBaru));
        } catch (BisnisException $e) {
            $errors[] = $e->getMessage();
        } catch (Throwable $e) {
            if (pdo_duplicate($e)) {
                $errors[] = 'Siswa ini sudah terdaftar pada program tersebut di periode yang sama.';
            } else {
                error_log('[REC] pilih program: ' . $e->getMessage());
                $errors[] = 'Program siswa gagal disimpan karena kendala sistem. Tidak ada data yang diubah.';
            }
        }
    }
}

$idPeriode = (int) $data['id_periode'];
$periodeDipilih = $idPeriode > 0 ? periode_by_id($idPeriode) : null;
$siswaEligible = $idPeriode > 0 ? riwayat_siswa_eligible($idPeriode) : [];
$kelasList = $idPeriode > 0 ? kelas_by_periode($idPeriode, true) : [];
$siswaTerpilih = (int) $data['id_siswa'] > 0 ? siswa_by_id((int) $data['id_siswa']) : null;

$pageTitle = 'Pilihkan Program';
$active = 'riwayat';
require VIEW_PATH . '/admin_header.php';
?>

<div class="row justify-content-center">
    <div class="col-xl-10">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <a href="<?= e(admin_url('riwayat/index.php')) ?>" class="btn btn-light border btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Daftar Program Siswa
            </a>
            <?php if ($siswaTerpilih !== null): ?>
                <a href="<?= e(admin_url('siswa/detail.php?id=' . (int) $siswaTerpilih['id_siswa'])) ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-person-badge me-1"></i> Detail Siswa: <?= e($siswaTerpilih['nama_lengkap']) ?> (<?= e($siswaTerpilih['kode_siswa']) ?>)
                </a>
            <?php endif; ?>
        </div>

        <!-- Langkah 1: pilih periode (memuat ulang daftar siswa yang memenuhi syarat) -->
        <div class="card mb-3">
            <div class="card-body">
                <form method="get" action="<?= e(admin_url('riwayat/tambah.php')) ?>" class="row g-2 align-items-end">
                    <?php if ($idSiswaGet > 0): ?>
                        <input type="hidden" name="id_siswa" value="<?= $idSiswaGet ?>">
                    <?php endif; ?>
                    <div class="col-md-8">
                        <label for="pilih_periode" class="form-label required">1. Pilih Periode</label>
                        <select class="form-select" id="pilih_periode" name="id_periode">
                            <option value="">-- Pilih periode --</option>
                            <?php foreach ($periodeList as $p): ?>
                                <option value="<?= (int) $p['id_periode'] ?>" <?= selected($p['id_periode'], $idPeriode) ?>>
                                    <?= e($p['tahun_ajaran']) ?> - <?= e($p['semester']) ?><?= (int) $p['aktif'] === 1 ? ' (aktif)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-outline-brand w-100">
                            <i class="bi bi-arrow-repeat me-1"></i> Muat Siswa Terverifikasi
                        </button>
                    </div>
                    <div class="col-12">
                        <div class="form-text">
                            Daftar siswa di bawah hanya memuat siswa yang memiliki <strong>pendaftaran terverifikasi</strong>
                            pada periode terpilih.
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($idPeriode <= 0 || $periodeDipilih === null): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle me-1"></i>
                Pilih periode terlebih dahulu untuk menampilkan siswa yang dapat dipilihkan program.
            </div>
        <?php elseif (!$siswaEligible): ?>
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle me-1"></i>
                Belum ada siswa aktif dengan pendaftaran terverifikasi pada periode
                <strong><?= e($periodeDipilih['tahun_ajaran']) ?> &middot; <?= e($periodeDipilih['semester']) ?></strong>.
                Verifikasi pendaftaran siswa terlebih dahulu di menu
                <a href="<?= e(admin_url('pendaftaran/index.php')) ?>" class="alert-link">Pendaftaran</a>.
            </div>
        <?php else: ?>
            <?php render_errors($errors); ?>

            <form method="post" action="<?= e(admin_url('riwayat/tambah.php')) ?>" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" id="id_periode" name="id_periode" value="<?= $idPeriode ?>">

                <div class="card mb-3">
                    <div class="card-header">
                        <i class="bi bi-person-check me-1 text-brand"></i>
                        2. Pilih Siswa, Program &amp; Kelas
                        <span class="badge text-bg-light border ms-1"><?= e($periodeDipilih['tahun_ajaran']) ?> &middot; <?= e($periodeDipilih['semester']) ?></span>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="id_siswa" class="form-label required">Siswa (terverifikasi di periode ini)</label>
                                <select class="form-select" id="id_siswa" name="id_siswa" required>
                                    <option value="">-- Pilih siswa --</option>
                                    <?php foreach ($siswaEligible as $s): ?>
                                        <option value="<?= (int) $s['id_siswa'] ?>" <?= selected($s['id_siswa'], $data['id_siswa']) ?>>
                                            <?= e($s['nama_lengkap']) ?> - <?= e($s['kode_siswa']) ?> (<?= e($s['jenjang']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="id_program" class="form-label required">Program</label>
                                <select class="form-select" id="id_program" name="id_program" required>
                                    <option value="">-- Pilih program --</option>
                                    <?php foreach ($programList as $p): ?>
                                        <option value="<?= (int) $p['id_program'] ?>" <?= selected($p['id_program'], $data['id_program']) ?>>
                                            <?= e($p['nama_program']) ?><?= (int) $p['aktif'] === 1 ? '' : ' (nonaktif)' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">Satu siswa hanya boleh satu kali per program di periode yang sama.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="jenis_kelas" class="form-label required">Jenis Kelas</label>
                                <select class="form-select" id="jenis_kelas" name="jenis_kelas" required>
                                    <option value="">-- Pilih jenis kelas --</option>
                                    <?php foreach (opsi_jenis_kelas() as $val => $label): ?>
                                        <option value="<?= e($val) ?>" <?= selected($val, $data['jenis_kelas']) ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="paket" class="form-label required">Paket</label>
                                <select class="form-select" id="paket" name="paket" required>
                                    <option value="">-- Pilih paket --</option>
                                    <?php foreach (opsi_paket() as $val => $label): ?>
                                        <option value="<?= e($val) ?>" <?= selected($val, $data['paket']) ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <div class="alert alert-light border mb-0 d-flex flex-wrap align-items-center gap-2"
                                     id="infoTarif"
                                     data-reguler-semester="<?= e('Tarif berlaku (Reguler / Semester): ' . rupiah(tarif_harga('reguler', 'semester'))) ?>"
                                     data-reguler-harian="<?= e('Tarif berlaku (Reguler / Harian): ' . rupiah(tarif_harga('reguler', 'harian')) . ' per pertemuan') ?>"
                                     data-privat-semester="<?= e('Tarif berlaku (Privat / Semester): ' . rupiah(tarif_harga('privat', 'semester'))) ?>"
                                     data-privat-harian="<?= e('Tarif berlaku (Privat / Harian): ' . rupiah(tarif_harga('privat', 'harian')) . ' per pertemuan') ?>"
                                     hidden>
                                    <i class="bi bi-tags text-brand"></i>
                                    <span class="fw-semibold"></span>
                                </div>
                                <div class="form-text mt-2">
                                    Tarif berlaku:
                                    <?php foreach ($tarifList as $i => $t): ?>
                                        <?= $i > 0 ? ' &middot; ' : '' ?><?= e(ucfirst($t['jenis_kelas'])) ?>/<?= e(ucfirst($t['paket'])) ?> <strong><?= rupiah($t['harga']) ?></strong>
                                    <?php endforeach; ?>.
                                    Harga akan disalin ke riwayat program saat disimpan.
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="id_kelas" class="form-label">Kelas (opsional)</label>
                                <select class="form-select" id="id_kelas" name="id_kelas">
                                    <option value="">-- Belum ditentukan --</option>
                                    <?php foreach ($kelasList as $k): ?>
                                        <option value="<?= (int) $k['id_kelas'] ?>" data-periode="<?= (int) $k['id_periode'] ?>" data-jenis="<?= e($k['jenis_kelas']) ?>"
                                                <?= selected($k['id_kelas'], $data['id_kelas']) ?>>
                                            <?= e($k['nama_kelas']) ?> - <?= e($k['nama_program']) ?>
                                            (<?= e(ucfirst($k['jenis_kelas'])) ?>, <?= e($k['jenjang']) ?><?= $k['hari'] ? ', ' . e($k['hari']) : '' ?><?= $k['jam_mulai'] ? ', ' . e(jam_rentang($k['jam_mulai'], $k['jam_selesai'])) : '' ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">Hanya kelas aktif pada periode terpilih yang sesuai jenis kelas.</div>
                            </div>
                            <div class="col-md-3">
                                <label for="tanggal_mulai" class="form-label">Tanggal Mulai (opsional)</label>
                                <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai"
                                       value="<?= e($data['tanggal_mulai']) ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="status" class="form-label required">Status Program</label>
                                <select class="form-select" id="status" name="status" required>
                                    <?php foreach (['aktif', 'selesai', 'pindah', 'berhenti'] as $st): ?>
                                        <option value="<?= e($st) ?>" <?= selected($st, $data['status']) ?>><?= e(ucfirst($st)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="catatan" class="form-label">Catatan (opsional)</label>
                                <input type="text" class="form-control" id="catatan" name="catatan" maxlength="255"
                                       value="<?= e($data['catatan']) ?>" placeholder="contoh: kelas sore, menunggu konfirmasi jadwal">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-brand btn-lg"><i class="bi bi-save me-1"></i> Simpan Program Siswa</button>
                    <a href="<?= e(admin_url('riwayat/index.php')) ?>" class="btn btn-light border btn-lg">Batal</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
