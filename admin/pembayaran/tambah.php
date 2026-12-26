<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$admin = admin_user();
$idRiwayat = get_int('id_riwayat');

// =====================================================================
// MODE 1: Pilih program siswa yang akan dibayar
// =====================================================================
if ($idRiwayat <= 0) {
    $q = get('q');
    $page = max(1, get_int('page', 1));
    $filter = ['q' => $q];
    $total = riwayat_list($filter, 1, 0)['total'];
    $meta = pagination_meta($total, PER_PAGE, $page);
    $list = riwayat_list($filter, PER_PAGE, $meta['offset']);

    $pageTitle = 'Catat Pembayaran Program';
    $active = 'pembayaran';
    require VIEW_PATH . '/admin_header.php';
    ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <form method="get" action="<?= e(admin_url('pembayaran/tambah.php')) ?>" class="d-flex flex-wrap gap-2">
            <input type="text" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari nama / kode siswa..." style="min-width:230px;">
            <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i> Cari</button>
            <?php if ($q !== ''): ?>
                <a href="<?= e(admin_url('pembayaran/tambah.php')) ?>" class="btn btn-light border">Reset</a>
            <?php endif; ?>
        </form>
        <a href="<?= e(admin_url('pembayaran/index.php')) ?>" class="btn btn-light border">
            <i class="bi bi-arrow-left me-1"></i> Daftar Pembayaran
        </a>
    </div>

    <div class="alert alert-info d-flex gap-2">
        <i class="bi bi-info-circle mt-1"></i>
        <div class="small">
            Pilih program siswa yang akan dicatat pembayarannya. Pembayaran program hanya untuk siswa yang sudah
            dipilihkan program di menu <strong>Program Siswa</strong>.
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Siswa</th>
                        <th>Periode</th>
                        <th>Program</th>
                        <th>Kelas</th>
                        <th>Jenis / Paket</th>
                        <th class="text-end">Tarif</th>
                        <th class="text-end">Dibayar</th>
                        <th class="text-end">Sisa</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$list['rows']): ?>
                        <tr><td colspan="10"><div class="empty-state"><i class="bi bi-diagram-3"></i>Belum ada program siswa yang dapat dibayar.</div></td></tr>
                    <?php endif; ?>
                    <?php foreach ($list['rows'] as $row): ?>
                        <?php
                        $tarif = (float) $row['tarif'];
                        $dibayar = (float) $row['total_dibayar'];
                        $sisa = max(0, $tarif - $dibayar);
                        $isHarian = $row['paket'] === 'harian';
                        $lunas = !$isHarian && $sisa <= 0.009;
                        $tutup = in_array($row['status'], ['berhenti', 'pindah'], true);
                        ?>
                        <tr>
                            <td>
                                <span class="fw-semibold"><?= e($row['nama_lengkap']) ?></span>
                                <div class="text-muted" style="font-size:.72rem;"><?= e($row['kode_siswa']) ?></div>
                            </td>
                            <td>
                                <?= e($row['tahun_ajaran']) ?>
                                <div class="text-muted" style="font-size:.72rem;"><?= e($row['semester']) ?></div>
                            </td>
                            <td class="fw-semibold"><?= e($row['nama_program']) ?></td>
                            <td><?= e($row['nama_kelas'] ?: '-') ?></td>
                            <td><?= e(ucfirst($row['jenis_kelas'])) ?> / <?= e(ucfirst($row['paket'])) ?></td>
                            <td class="text-end"><?= rupiah($tarif) ?></td>
                            <td class="text-end fw-semibold"><?= rupiah($dibayar) ?></td>
                            <td class="text-end">
                                <?php if ($isHarian): ?>
                                    <span class="text-muted small">per pertemuan</span>
                                <?php elseif ($lunas): ?>
                                    <span class="badge text-bg-success">Lunas</span>
                                <?php else: ?>
                                    <?= rupiah($sisa) ?>
                                <?php endif; ?>
                            </td>
                            <td><?= status_badge($row['status']) ?></td>
                            <td class="text-end">
                                <?php if ($tutup): ?>
                                    <button type="button" class="btn btn-sm btn-light border" disabled title="Program berstatus <?= e($row['status']) ?>">Tidak tersedia</button>
                                <?php elseif ($lunas): ?>
                                    <button type="button" class="btn btn-sm btn-light border" disabled>Sudah lunas</button>
                                <?php else: ?>
                                    <a href="<?= e(admin_url('pembayaran/tambah.php?id_riwayat=' . (int) $row['id_riwayat'])) ?>" class="btn btn-sm btn-brand">
                                        <i class="bi bi-cash-coin me-1"></i> Pilih
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($meta['total'] > 0): ?>
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2 border-top">
                <span class="text-muted small">Menampilkan <?= $meta['from'] ?>-<?= $meta['to'] ?> dari <?= $meta['total'] ?> data</span>
                <?= pagination_links($meta, $q !== '' ? ['q' => $q] : []) ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
    require VIEW_PATH . '/admin_footer.php';
    exit;
}

// =====================================================================
// MODE 2: Form pembayaran untuk satu program siswa
// =====================================================================
$rp = riwayat_by_id($idRiwayat);
if ($rp === null) {
    not_found('Data program siswa tidak ditemukan.');
}

$tarif = round((float) $rp['tarif'], 2);
$isHarian = $rp['paket'] === 'harian';
$totalDibayar = round(pembayaran_total_riwayat($idRiwayat), 2);
$sisa = max(0, round($tarif - $totalDibayar, 2));
$lunas = !$isHarian && $sisa <= 0.009;
$statusDitutup = in_array($rp['status'], ['berhenti', 'pindah'], true);
$jumlahPertemuan = $isHarian ? count(pembayaran_by_riwayat($idRiwayat)) : 0;
$jumlahDefault = $isHarian ? $tarif : $sisa;

$errors = [];
$data = [
    'tanggal_bayar'     => date('Y-m-d'),
    'jumlah'            => $jumlahDefault > 0 ? (string) (0 + $jumlahDefault) : '',
    'metode'            => 'tunai',
    'tanggal_pertemuan' => '',
    'keterangan'        => '',
];

if (is_post()) {
    require_csrf();
    $data = [
        'tanggal_bayar'     => post('tanggal_bayar'),
        'jumlah'            => post('jumlah'),
        'metode'            => post('metode'),
        'tanggal_pertemuan' => post('tanggal_pertemuan'),
        'keterangan'        => post('keterangan'),
    ];

    $jumlah = parse_uang($data['jumlah']);

    if ($statusDitutup) {
        $errors[] = 'Program berstatus ' . $rp['status'] . ', sehingga tidak dapat menerima pembayaran baru.';
    }
    if ($lunas) {
        $errors[] = 'Program paket semester ini sudah lunas.';
    }
    if (!in_array($data['metode'], ['tunai', 'transfer', 'qris'], true)) {
        $errors[] = 'Metode pembayaran wajib dipilih.';
    }
    if (!valid_date($data['tanggal_bayar'])) {
        $errors[] = 'Tanggal pembayaran tidak valid.';
    } elseif ($data['tanggal_bayar'] > date('Y-m-d')) {
        $errors[] = 'Tanggal pembayaran tidak boleh melebihi hari ini.';
    }
    if ($jumlah === null || $jumlah <= 0) {
        $errors[] = 'Jumlah pembayaran wajib diisi dengan angka yang valid dan lebih besar dari nol.';
    }
    if ($isHarian) {
        if ($data['tanggal_pertemuan'] === '') {
            $errors[] = 'Tanggal pertemuan wajib diisi untuk paket harian.';
        } elseif (!valid_date($data['tanggal_pertemuan'])) {
            $errors[] = 'Tanggal pertemuan tidak valid.';
        }
        if ($jumlah !== null && abs($jumlah - $tarif) > 0.009) {
            $errors[] = 'Untuk paket harian, jumlah pembayaran harus sama dengan tarif per pertemuan (' . rupiah($tarif) . ').';
        }
    } elseif ($jumlah !== null && !$lunas && $jumlah > $sisa + 0.009) {
        $errors[] = 'Jumlah pembayaran (' . rupiah($jumlah) . ') melebihi sisa tagihan (' . rupiah($sisa) . ').';
    }
    if (mb_strlen($data['keterangan']) > 255) {
        $errors[] = 'Keterangan maksimal 255 karakter.';
    }

    if (!$errors) {
        try {
            $hasil = pembayaran_create_program($idRiwayat, [
                'tanggal_bayar'     => $data['tanggal_bayar'],
                'jumlah'            => $jumlah,
                'metode'            => $data['metode'],
                'tanggal_pertemuan' => $isHarian ? $data['tanggal_pertemuan'] : '',
                'keterangan'        => $data['keterangan'],
            ], (int) $admin['id_admin']);

            log_aktivitas('pembayaran_program', 'pembayaran', $hasil['id_pembayaran'],
                'Pembayaran program ' . $rp['kode_siswa'] . ' - ' . $rp['nama_program'] . ' ' . rupiah($jumlah)
                . '; kuitansi ' . $hasil['no_kuitansi']);

            $pesan = 'Pembayaran ' . rupiah($jumlah) . ' berhasil dicatat dengan kuitansi ' . $hasil['no_kuitansi'] . '. ';
            if ($hasil['paket'] === 'harian') {
                $pesan .= 'Pembayaran pertemuan tanggal ' . tanggal_id($data['tanggal_pertemuan']) . ' tercatat.';
            } else {
                $pesan .= 'Total dibayar ' . rupiah($hasil['total']) . ' dari tarif ' . rupiah($hasil['tarif']) . '.';
            }
            flash('success', $pesan);
            redirect(admin_url('riwayat/detail.php?id=' . $idRiwayat . '#pembayaran'));
        } catch (BisnisException $e) {
            $errors[] = $e->getMessage();
        } catch (Throwable $e) {
            error_log('[REC] pembayaran program: ' . $e->getMessage());
            $errors[] = 'Pembayaran gagal disimpan karena kendala sistem. Tidak ada data yang diubah.';
        }
    }
}

$pageTitle = 'Catat Pembayaran Program';
$active = 'pembayaran';
require VIEW_PATH . '/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="<?= e(admin_url('riwayat/detail.php?id=' . $idRiwayat)) ?>" class="btn btn-light border btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Detail Program Siswa
    </a>
    <a href="<?= e(admin_url('pembayaran/tambah.php')) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-repeat me-1"></i> Pilih Program Lain
    </a>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-diagram-3 me-1 text-brand"></i> Program Siswa</div>
            <div class="card-body">
                <dl class="row detail-list mb-0">
                    <div class="col-12">
                        <dt>Siswa</dt>
                        <dd><?= e($rp['nama_lengkap']) ?> (<?= e($rp['kode_siswa']) ?>)</dd>
                    </div>
                    <div class="col-12">
                        <dt>Periode</dt>
                        <dd><?= e($rp['tahun_ajaran']) ?> &middot; <?= e($rp['semester']) ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Program</dt>
                        <dd><?= e($rp['nama_program']) ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Kelas</dt>
                        <dd><?= e($rp['nama_kelas'] ?: '-') ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Jenis / Paket</dt>
                        <dd><?= e(ucfirst($rp['jenis_kelas'])) ?> / <?= e(ucfirst($rp['paket'])) ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Status Program</dt>
                        <dd><?= status_badge($rp['status']) ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Tarif</dt>
                        <dd class="fw-bold"><?= rupiah($tarif) ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Total Dibayar</dt>
                        <dd class="fw-bold text-brand"><?= rupiah($totalDibayar) ?></dd>
                    </div>
                    <div class="col-12">
                        <dt><?= $isHarian ? 'Pertemuan Tercatat' : 'Sisa Tagihan' ?></dt>
                        <dd class="mb-0 fw-bold">
                            <?php if ($isHarian): ?>
                                <?= $jumlahPertemuan ?> pertemuan
                            <?php elseif ($lunas): ?>
                                <span class="badge text-bg-success">Lunas</span>
                            <?php else: ?>
                                <?= rupiah($sisa) ?>
                            <?php endif; ?>
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <?php if ($statusDitutup || $lunas): ?>
            <div class="alert alert-<?= $lunas ? 'success' : 'warning' ?>">
                <i class="bi bi-<?= $lunas ? 'check-circle' : 'exclamation-triangle' ?> me-1"></i>
                <?php if ($lunas): ?>
                    Program paket semester ini sudah lunas (total dibayar <?= rupiah($totalDibayar) ?> dari tarif <?= rupiah($tarif) ?>),
                    sehingga tidak dapat menerima pembayaran baru.
                <?php else: ?>
                    Program berstatus <strong><?= e($rp['status']) ?></strong>, sehingga tidak dapat menerima pembayaran baru.
                    Ubah status menjadi aktif melalui menu Edit Program Siswa bila diperlukan.
                <?php endif; ?>
            </div>
            <a href="<?= e(admin_url('riwayat/detail.php?id=' . $idRiwayat)) ?>" class="btn btn-light border">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail Program
            </a>
        <?php else: ?>
            <div id="paketInfo" data-paket="<?= e($rp['paket']) ?>" hidden></div>

            <?php render_errors($errors); ?>

            <div class="card">
                <div class="card-header"><i class="bi bi-cash-coin me-1 text-brand"></i> Form Pembayaran</div>
                <div class="card-body">
                    <div class="alert alert-light border small">
                        <?php if ($isHarian): ?>
                            <i class="bi bi-info-circle text-brand me-1"></i>
                            Paket <strong>harian</strong>: satu pembayaran untuk satu tanggal pertemuan sebesar
                            <strong><?= rupiah($tarif) ?></strong>. Tanggal pertemuan yang sama tidak dapat dicatat dua kali.
                        <?php else: ?>
                            <i class="bi bi-info-circle text-brand me-1"></i>
                            Paket <strong>semester</strong>: pembayaran dapat dicicil beberapa kali hingga total mencapai tarif
                            <strong><?= rupiah($tarif) ?></strong>. Sisa tagihan saat ini <strong><?= rupiah($sisa) ?></strong>.
                        <?php endif; ?>
                    </div>

                    <form method="post" action="<?= e(admin_url('pembayaran/tambah.php?id_riwayat=' . $idRiwayat)) ?>" novalidate>
                        <?= csrf_field() ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="tanggal_bayar" class="form-label required">Tanggal Pembayaran</label>
                                <input type="date" class="form-control" id="tanggal_bayar" name="tanggal_bayar"
                                       max="<?= e(date('Y-m-d')) ?>" value="<?= e($data['tanggal_bayar']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="metode" class="form-label required">Metode Pembayaran</label>
                                <select class="form-select" id="metode" name="metode" required>
                                    <?php foreach (opsi_metode() as $val => $label): ?>
                                        <option value="<?= e($val) ?>" <?= selected($val, $data['metode']) ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="jumlah" class="form-label required">Jumlah Bayar (Rp)</label>
                                <?php if ($isHarian): ?>
                                    <input type="text" class="form-control bg-light fw-bold" id="jumlah" name="jumlah"
                                           value="<?= e((string) (0 + $tarif)) ?>" readonly>
                                    <div class="form-text">Paket harian: jumlah mengikuti tarif per pertemuan.</div>
                                <?php else: ?>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="text" inputmode="numeric" class="form-control" id="jumlah" name="jumlah"
                                               value="<?= e($data['jumlah']) ?>" placeholder="contoh: 250000" required>
                                        <button type="button" class="btn btn-outline-brand"
                                                data-autofill-harga="#jumlah" data-harga="<?= e((string) (0 + $sisa)) ?>">
                                            Isi Sisa
                                        </button>
                                    </div>
                                    <div class="form-text">Boleh dicicil, maksimal sebesar sisa tagihan (<?= rupiah($sisa) ?>).</div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-6" data-harian-only <?= $isHarian ? '' : 'hidden' ?>>
                                <label for="tanggal_pertemuan" class="form-label required">Tanggal Pertemuan</label>
                                <input type="date" class="form-control" id="tanggal_pertemuan" name="tanggal_pertemuan"
                                       value="<?= e($data['tanggal_pertemuan']) ?>">
                                <div class="form-text">Tanggal pelaksanaan pertemuan yang dibayar.</div>
                            </div>

                            <div class="col-12">
                                <label for="keterangan" class="form-label">Keterangan (opsional)</label>
                                <input type="text" class="form-control" id="keterangan" name="keterangan" maxlength="255"
                                       value="<?= e($data['keterangan']) ?>" placeholder="contoh: cicilan pertama, dibayar tunai di kantor">
                            </div>
                            <?php require VIEW_PATH . '/payment_info.php'; ?>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <button type="submit" class="btn btn-brand btn-lg">
                                <i class="bi bi-save me-1"></i> Simpan &amp; Terbitkan Kuitansi
                            </button>
                            <a href="<?= e(admin_url('riwayat/detail.php?id=' . $idRiwayat)) ?>" class="btn btn-light border btn-lg">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
