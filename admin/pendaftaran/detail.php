<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$id = get_int('id');
$p = $id ? pendaftaran_by_id($id) : null;
if ($p === null) {
    not_found('Data pendaftaran tidak ditemukan.');
}

$admin = admin_user();

if (is_post()) {
    require_csrf();
    $action = post('action');

    if ($action === 'verifikasi') {
        $metode = post('metode');
        $tanggalBayar = post('tanggal_bayar');
        $catatan = post('catatan');

        $errors = [];
        if (!in_array($metode, ['tunai', 'transfer', 'qris'], true)) {
            $errors[] = 'Metode pembayaran wajib dipilih.';
        }
        if (!valid_date($tanggalBayar)) {
            $errors[] = 'Tanggal pembayaran tidak valid.';
        } elseif ($tanggalBayar > date('Y-m-d')) {
            $errors[] = 'Tanggal pembayaran tidak boleh melebihi hari ini.';
        }
        if (mb_strlen($catatan) > 255) {
            $errors[] = 'Catatan maksimal 255 karakter.';
        }

        if ($errors) {
            foreach ($errors as $err) {
                flash('danger', $err);
            }
        } else {
            try {
                $hasil = pendaftaran_verifikasi($id, (int) $admin['id_admin'], $metode, $tanggalBayar, $catatan);
                log_aktivitas('verifikasi_pendaftaran', 'pendaftaran', $id,
                    'Verifikasi ' . $p['no_pendaftaran'] . '; kuitansi ' . $hasil['no_kuitansi']
                    . '; siswa ' . $hasil['kode_siswa']);
                flash('success', 'Pendaftaran ' . $p['no_pendaftaran'] . ' berhasil diverifikasi. '
                    . 'Kuitansi ' . $hasil['no_kuitansi'] . ' diterbitkan'
                    . ($p['kategori'] === 'baru' ? ', dan data siswa dibuat dengan kode ' . $hasil['kode_siswa'] . '.' : '.'));
            } catch (BisnisException $e) {
                flash('danger', $e->getMessage());
            } catch (Throwable $e) {
                error_log('[REC] verifikasi pendaftaran: ' . $e->getMessage());
                flash('danger', 'Verifikasi gagal diproses karena kendala sistem. Tidak ada data yang diubah.');
            }
        }
        redirect(admin_url('pendaftaran/detail.php?id=' . $id));
    }

    if ($action === 'batalkan') {
        $alasan = post('alasan');
        if (mb_strlen($alasan) > 200) {
            flash('danger', 'Alasan pembatalan maksimal 200 karakter.');
        } else {
            try {
                pendaftaran_batalkan($id, (int) $admin['id_admin'], $alasan);
                log_aktivitas('batalkan_pendaftaran', 'pendaftaran', $id,
                    'Batalkan ' . $p['no_pendaftaran'] . ($alasan !== '' ? ': ' . $alasan : ''));
                flash('success', 'Pendaftaran ' . $p['no_pendaftaran'] . ' telah dibatalkan.');
            } catch (BisnisException $e) {
                flash('danger', $e->getMessage());
            } catch (Throwable $e) {
                error_log('[REC] batalkan pendaftaran: ' . $e->getMessage());
                flash('danger', 'Pembatalan gagal diproses karena kendala sistem.');
            }
        }
        redirect(admin_url('pendaftaran/detail.php?id=' . $id));
    }
}

$pembayaran = pendaftaran_pembayaran($id);
$riwayatList = pendaftaran_riwayat_list($p);
$riwayat = $riwayatList[0] ?? null;
$pembayaranProgram = [];
foreach ($riwayatList as $rw) {
    foreach (pembayaran_by_riwayat((int) $rw['id_riwayat']) as $b) {
        $b['nama_program'] = $rw['nama_program'];
        $pembayaranProgram[] = $b;
    }
}
usort($pembayaranProgram, function (array $a, array $b): int {
    $tgl = strcmp((string) $b['tanggal_bayar'], (string) $a['tanggal_bayar']);
    return $tgl !== 0 ? $tgl : ((int) $b['id_pembayaran'] <=> (int) $a['id_pembayaran']);
});
$programPendaftaran = pendaftaran_program_list($id);
if (!$programPendaftaran && !empty($p['id_program'])) {
    $programPendaftaran = [[
        'id_program'   => (int) $p['id_program'],
        'nama_program' => $p['nama_program'] ?: ('Program #' . (int) $p['id_program']),
        'jenis_kelas'  => $p['jenis_kelas'],
        'paket'        => $p['paket'],
        'tarif'        => $p['tarif'],
    ]];
}
$jumlahProgram = count($programPendaftaran);
$punyaPaket = $jumlahProgram > 0;
$totalAwal = pendaftaran_total_awal($p);
$biayaPaket = pendaftaran_tagihan_paket($p);

$pageTitle = 'Detail Pendaftaran';
$active = 'pendaftaran';
require VIEW_PATH . '/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="<?= e(admin_url('pendaftaran/index.php')) ?>" class="btn btn-light border btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Daftar Pendaftaran
    </a>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(admin_url('pendaftaran/cetak.php?id=' . $id)) ?>" target="_blank" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer me-1"></i> Cetak Bukti Pendaftaran
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clipboard-data me-1 text-brand"></i> <?= e($p['no_pendaftaran']) ?></span>
                <?= status_badge($p['status']) ?>
            </div>
            <div class="card-body">
                <dl class="row detail-list mb-0">
                    <div class="col-sm-6">
                        <dt>Nama Calon Siswa</dt>
                        <dd><?= e($p['nama_calon']) ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Kategori</dt>
                        <dd>
                            <?= $p['kategori'] === 'baru' ? 'Siswa Baru' : 'Siswa Lama' ?>
                            <?php if (!empty($p['kode_siswa_input'])): ?>
                                <span class="text-muted">(kode input: <?= e($p['kode_siswa_input']) ?>)</span>
                            <?php endif; ?>
                        </dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Jalur Pendaftaran</dt>
                        <dd><?= $p['jalur'] === 'online' ? 'Online (formulir publik)' : 'Langsung (diinput admin)' ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Periode</dt>
                        <dd><?= e($p['tahun_ajaran']) ?> &middot; <?= e($p['semester']) ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Tanggal Daftar</dt>
                        <dd><?= e(datetime_id($p['tanggal_daftar'])) ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Biaya Pendaftaran</dt>
                        <dd class="fw-bold"><?= rupiah($p['biaya']) ?></dd>
                    </div>
                    <?php if ($punyaPaket): ?>
                        <div class="col-sm-6">
                            <dt>Program Belajar</dt>
                            <dd>
                                <?= e(implode(', ', array_column($programPendaftaran, 'nama_program'))) ?>
                                <?php if ($jumlahProgram > 1): ?>
                                    <span class="badge text-bg-light border ms-1"><?= $jumlahProgram ?> program</span>
                                <?php endif; ?>
                            </dd>
                        </div>
                        <div class="col-sm-6">
                            <dt>Paket Belajar</dt>
                            <dd>
                                <?= e(ucfirst((string) $p['jenis_kelas'])) ?> &middot; Paket <?= e(ucfirst((string) $p['paket'])) ?>
                            </dd>
                        </div>
                        <div class="col-sm-6">
                            <dt>Biaya Paket</dt>
                            <dd>
                                <?php if (($p['paket'] ?? '') === 'harian'): ?>
                                    <?= rupiah($p['tarif']) ?> / pertemuan
                                <?php elseif ($jumlahProgram > 1): ?>
                                    <?= rupiah($biayaPaket) ?>
                                    <span class="text-muted small">(berlaku untuk <?= $jumlahProgram ?> program, tanpa biaya tambahan)</span>
                                <?php else: ?>
                                    <?= rupiah($p['tarif']) ?>
                                <?php endif; ?>
                            </dd>
                        </div>
                        <div class="col-sm-6">
                            <dt>Total Tagihan Awal</dt>
                            <dd class="fw-bold text-brand"><?= rupiah($totalAwal) ?></dd>
                        </div>
                    <?php endif; ?>
                    <div class="col-sm-6">
                        <dt>Jenis Kelamin</dt>
                        <dd><?= e(jenis_kelamin_label($p['jenis_kelamin'])) ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Tempat, Tanggal Lahir</dt>
                        <dd><?= e($p['tempat_lahir'] ?: '-') ?>, <?= e($p['tanggal_lahir'] ? tanggal_id($p['tanggal_lahir']) : '-') ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Jenjang</dt>
                        <dd><?= e($p['jenjang']) ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Asal Sekolah</dt>
                        <dd><?= e($p['asal_sekolah'] ?: '-') ?></dd>
                    </div>
                    <div class="col-12">
                        <dt>Alamat</dt>
                        <dd><?= e($p['alamat'] ?: '-') ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Nama Wali</dt>
                        <dd><?= e($p['nama_wali'] ?: '-') ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>No HP Wali</dt>
                        <dd><?= e($p['no_hp_wali']) ?></dd>
                    </div>

                    <?php if ($p['id_siswa']): ?>
                        <div class="col-sm-6">
                            <dt>Data Siswa</dt>
                            <dd>
                                <a href="<?= e(admin_url('siswa/detail.php?id=' . (int) $p['id_siswa'])) ?>" class="fw-semibold">
                                    <?= e($p['kode_siswa'] ?: 'Lihat siswa') ?> <i class="bi bi-box-arrow-up-right small"></i>
                                </a>
                                <?php if (($p['status_siswa'] ?? '') === 'nonaktif'): ?>
                                    <span class="badge text-bg-secondary ms-1">nonaktif</span>
                                <?php endif; ?>
                            </dd>
                        </div>
                    <?php elseif ($p['status'] === 'menunggu_pembayaran' && $p['kategori'] === 'baru'): ?>
                        <div class="col-sm-6">
                            <dt>Data Siswa</dt>
                            <dd class="text-muted">Dibuat otomatis saat verifikasi</dd>
                        </div>
                    <?php endif; ?>

                    <?php if ($p['tanggal_verifikasi']): ?>
                        <div class="col-sm-6">
                            <dt>Diverifikasi Oleh</dt>
                            <dd><?= e($p['admin_verifikasi'] ?: '-') ?>, <?= e(datetime_id($p['tanggal_verifikasi'])) ?></dd>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($p['catatan'])): ?>
                        <div class="col-12">
                            <dt>Catatan</dt>
                            <dd class="mb-0"><?= e($p['catatan']) ?></dd>
                        </div>
                    <?php endif; ?>
                </dl>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-receipt me-1 text-brand"></i> Pembayaran Pendaftaran</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No. Kuitansi</th>
                            <th>Tanggal Bayar</th>
                            <th>Metode</th>
                            <th class="text-end">Jumlah</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$pembayaran): ?>
                            <tr><td colspan="6"><div class="empty-state py-4"><i class="bi bi-receipt"></i>Belum ada pembayaran tercatat.</div></td></tr>
                        <?php endif; ?>
                        <?php foreach ($pembayaran as $b): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($b['no_kuitansi']) ?></td>
                                <td><?= e(tanggal_id($b['tanggal_bayar'])) ?></td>
                                <td><?= e(metode_label($b['metode'])) ?></td>
                                <td class="text-end fw-semibold"><?= rupiah($b['jumlah']) ?></td>
                                <td><?= status_badge($b['status']) ?></td>
                                <td class="text-end">
                                    <a href="<?= e(admin_url('pembayaran/cetak.php?id=' . (int) $b['id_pembayaran'])) ?>"
                                       target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> Kuitansi</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ($riwayat !== null): ?>
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>
                        <i class="bi bi-cash-stack me-1 text-brand"></i> Pembayaran Paket Program
                        <span class="text-muted small">(<?= e(implode(', ', array_column($riwayatList, 'nama_program'))) ?>)</span>
                    </span>
                    <?php if (count($riwayatList) === 1): ?>
                        <a href="<?= e(admin_url('riwayat/detail.php?id=' . (int) $riwayat['id_riwayat'])) ?>"
                           class="btn btn-sm btn-outline-brand">
                            <i class="bi bi-diagram-3 me-1"></i> Detail Program
                        </a>
                    <?php else: ?>
                        <a href="<?= e(admin_url('riwayat/index.php?q=' . rawurlencode((string) ($p['kode_siswa'] ?? '')))) ?>"
                           class="btn btn-sm btn-outline-brand">
                            <i class="bi bi-diagram-3 me-1"></i> Daftar Program Siswa
                        </a>
                    <?php endif; ?>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>No. Kuitansi</th>
                                <th>Tanggal</th>
                                <th>Metode</th>
                                <th class="text-end">Jumlah</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$pembayaranProgram): ?>
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-state py-4">
                                            <i class="bi bi-cash-stack"></i>
                                            <?= ($p['paket'] ?? '') === 'harian'
                                                ? 'Belum ada pembayaran harian. Pembayaran dicatat per pertemuan.'
                                                : 'Belum ada pembayaran paket.' ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($pembayaranProgram as $b): ?>
                                <tr>
                                    <td class="fw-semibold">
                                        <?= e($b['no_kuitansi']) ?>
                                        <div class="small text-muted fw-normal"><?= e($b['nama_program'] ?? '') ?></div>
                                    </td>
                                    <td>
                                        <?= e(tanggal_id($b['tanggal_bayar'])) ?>
                                        <?php if (!empty($b['tanggal_pertemuan'])): ?>
                                            <div class="small text-muted">Pertemuan: <?= e(tanggal_id($b['tanggal_pertemuan'])) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e(metode_label($b['metode'])) ?></td>
                                    <td class="text-end fw-semibold"><?= rupiah($b['jumlah']) ?></td>
                                    <td><?= status_badge($b['status']) ?></td>
                                    <td class="text-end">
                                        <a href="<?= e(admin_url('pembayaran/cetak.php?id=' . (int) $b['id_pembayaran'])) ?>"
                                           target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> Kuitansi</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-5">
        <?php if ($p['status'] === 'menunggu_pembayaran'): ?>
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-patch-check me-1 text-brand"></i> Verifikasi Pendaftaran</div>
                <div class="card-body">
                    <div class="alert alert-warning small">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Pastikan dana sebesar <strong><?= rupiah($totalAwal) ?></strong> sudah diterima
                        (cek mutasi rekening / QRIS) sebelum memverifikasi.
                        <?php if ($punyaPaket): ?>
                            <div class="mt-1">
                                Rincian: biaya pendaftaran <?= rupiah($p['biaya']) ?>
                                <?php if ($biayaPaket > 0): ?>
                                    + paket <?= e((string) $p['paket']) ?> <?= rupiah($biayaPaket) ?><?= $jumlahProgram > 1 ? ' (' . $jumlahProgram . ' program, tanpa biaya tambahan)' : '' ?>
                                <?php else: ?>
                                    (paket harian <?= rupiah($p['tarif']) ?>/pertemuan dibayar saat datang)
                                <?php endif; ?>.
                            </div>
                        <?php endif; ?>
                        <?php if ($p['kategori'] === 'baru'): ?>
                            Verifikasi akan membuat data siswa baru beserta kode siswa otomatis
                            <?= $punyaPaket ? ', program belajar, dan pembayaran paket semester bila dipilih' : '' ?>.
                        <?php else: ?>
                            Pendaftaran akan dihubungkan ke siswa <strong><?= e($p['kode_siswa'] ?: $p['kode_siswa_input']) ?></strong>
                            <?= $punyaPaket ? ' dan program belajar yang dipilih dibuatkan riwayatnya' : '' ?>.
                        <?php endif; ?>
                    </div>
                    <form method="post" action="<?= e(admin_url('pendaftaran/detail.php?id=' . $id)) ?>" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="verifikasi">
                        <div class="mb-3">
                            <label for="metode" class="form-label required">Metode Pembayaran Diterima</label>
                            <select class="form-select" id="metode" name="metode" required>
                                <?php foreach (opsi_metode() as $val => $label): ?>
                                    <option value="<?= e($val) ?>" <?= selected('transfer', $val) ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row g-3">
                            <?php require VIEW_PATH . '/payment_info.php'; ?>
                        </div>
                        <div class="mb-3">
                            <label for="tanggal_bayar" class="form-label required">Tanggal Pembayaran</label>
                            <input type="date" class="form-control" id="tanggal_bayar" name="tanggal_bayar"
                                   value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="catatan" class="form-label">Catatan Verifikasi (opsional)</label>
                            <textarea class="form-control" id="catatan" name="catatan" rows="2" maxlength="255"
                                      placeholder="contoh: Transfer BRI 21/12, dana masuk"></textarea>
                        </div>
                        <button type="submit" class="btn btn-brand w-100"
                                data-confirm="Verifikasi pendaftaran <?= e($p['no_pendaftaran']) ?>? Total <?= e(rupiah($totalAwal)) ?> akan dicatat sebagai pembayaran dan status menjadi terverifikasi.">
                            <i class="bi bi-check2-circle me-1"></i> Verifikasi Pendaftaran
                        </button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="bi bi-x-circle me-1 text-danger"></i> Batalkan Pendaftaran</div>
                <div class="card-body">
                    <form method="post" action="<?= e(admin_url('pendaftaran/detail.php?id=' . $id)) ?>" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="batalkan">
                        <div class="mb-3">
                            <label for="alasan" class="form-label">Alasan Pembatalan (opsional)</label>
                            <textarea class="form-control" id="alasan" name="alasan" rows="2" maxlength="200"
                                      placeholder="contoh: tidak ada konfirmasi pembayaran"></textarea>
                        </div>
                        <button type="submit" class="btn btn-outline-danger w-100"
                                data-confirm="Batalkan pendaftaran <?= e($p['no_pendaftaran']) ?>? Status akan menjadi dibatalkan.">
                            <i class="bi bi-x-circle me-1"></i> Batalkan Pendaftaran
                        </button>
                    </form>
                </div>
            </div>

        <?php elseif ($p['status'] === 'terverifikasi'): ?>
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-patch-check-fill me-1 text-success"></i> Terverifikasi</div>
                <div class="card-body">
                    <p class="mb-2 small">Pendaftaran telah diverifikasi oleh <strong><?= e($p['admin_verifikasi'] ?: '-') ?></strong>
                        pada <?= e(datetime_id($p['tanggal_verifikasi'])) ?>.</p>
                    <?php if ($p['id_siswa']): ?>
                        <a href="<?= e(admin_url('siswa/detail.php?id=' . (int) $p['id_siswa'])) ?>" class="btn btn-outline-brand btn-sm w-100 mb-2">
                            <i class="bi bi-person-badge me-1"></i> Buka Data Siswa (<?= e($p['kode_siswa'] ?: '-') ?>)
                        </a>
                        <?php if ($riwayatList): ?>
                            <?php foreach ($riwayatList as $rw): ?>
                                <a href="<?= e(admin_url('riwayat/detail.php?id=' . (int) $rw['id_riwayat'])) ?>" class="btn btn-brand btn-sm w-100 mb-2">
                                    <i class="bi bi-diagram-3 me-1"></i> Lihat Program Siswa (<?= e($rw['nama_program']) ?>)
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <a href="<?= e(admin_url('riwayat/tambah.php?id_siswa=' . (int) $p['id_siswa'])) ?>" class="btn btn-brand btn-sm w-100">
                                <i class="bi bi-diagram-3 me-1"></i> Pilihkan Program untuk Periode Ini
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-header"><i class="bi bi-x-octagon me-1 text-secondary"></i> Pendaftaran Dibatalkan</div>
                <div class="card-body">
                    <p class="small text-muted mb-0">
                        Pendaftaran ini berstatus dibatalkan. <?= !empty($p['catatan']) ? 'Catatan: ' . e($p['catatan']) : '' ?>
                    </p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
