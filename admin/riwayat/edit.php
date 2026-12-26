<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$id = get_int('id');
$row = $id ? riwayat_by_id($id) : null;
if ($row === null) {
    not_found('Data program siswa tidak ditemukan.');
}

$errors = [];
$data = [
    'tanggal_mulai' => (string) ($row['tanggal_mulai'] ?? ''),
    'status'        => $row['status'],
    'catatan'       => (string) ($row['catatan'] ?? ''),
];

if (is_post()) {
    require_csrf();
    $data = [
        'tanggal_mulai' => post('tanggal_mulai'),
        'status'        => post('status'),
        'catatan'       => post('catatan'),
    ];

    if (!in_array($data['status'], ['aktif', 'selesai', 'pindah', 'berhenti'], true)) {
        $errors[] = 'Status program tidak valid.';
    }
    if ($data['tanggal_mulai'] !== '' && !valid_date($data['tanggal_mulai'])) {
        $errors[] = 'Tanggal mulai tidak valid.';
    }
    if (mb_strlen($data['catatan']) > 255) {
        $errors[] = 'Catatan maksimal 255 karakter.';
    }

    if (!$errors) {
        riwayat_update($id, $data['status'], $data['catatan'], $data['tanggal_mulai']);
        log_aktivitas('ubah_program_siswa', 'riwayat_program', $id,
            'Ubah program siswa ' . $row['kode_siswa'] . ' - ' . $row['nama_program'] . ': status ' . $data['status']);
        flash('success', 'Data program siswa berhasil diperbarui.');
        redirect(admin_url('riwayat/detail.php?id=' . $id));
    }
}

$pageTitle = 'Edit Program Siswa';
$active = 'riwayat';
require VIEW_PATH . '/admin_header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-diagram-3 me-1 text-brand"></i> Ringkasan Program Siswa</div>
            <div class="card-body">
                <dl class="row detail-list mb-0">
                    <div class="col-sm-6">
                        <dt>Siswa</dt>
                        <dd><?= e($row['nama_lengkap']) ?> (<?= e($row['kode_siswa']) ?>)</dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Periode</dt>
                        <dd><?= e($row['tahun_ajaran']) ?> &middot; <?= e($row['semester']) ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Program</dt>
                        <dd><?= e($row['nama_program']) ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Kelas</dt>
                        <dd><?= e($row['nama_kelas'] ?: '-') ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Jenis Kelas / Paket</dt>
                        <dd><?= e(ucfirst($row['jenis_kelas'])) ?> / <?= e(ucfirst($row['paket'])) ?></dd>
                    </div>
                    <div class="col-sm-6">
                        <dt>Tarif (disalin saat dipilih)</dt>
                        <dd class="fw-bold"><?= rupiah($row['tarif']) ?></dd>
                    </div>
                </dl>
                <div class="alert alert-light border small mt-3 mb-0">
                    <i class="bi bi-info-circle text-brand me-1"></i>
                    Siswa, periode, program, kelas, jenis kelas, paket, dan tarif tidak dapat diubah dari halaman ini.
                    Bila salah pilih, hapus program (jika belum ada pembayaran) lalu pilih ulang.
                </div>
            </div>
        </div>

        <?php render_errors($errors); ?>

        <form method="post" action="<?= e(admin_url('riwayat/edit.php?id=' . $id)) ?>" novalidate>
            <?= csrf_field() ?>
            <div class="card">
                <div class="card-header"><i class="bi bi-pencil-square me-1 text-brand"></i> Ubah Status &amp; Catatan</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="status" class="form-label required">Status Program</label>
                            <select class="form-select" id="status" name="status" required>
                                <?php foreach (['aktif', 'selesai', 'pindah', 'berhenti'] as $st): ?>
                                    <option value="<?= e($st) ?>" <?= selected($st, $data['status']) ?>><?= e(ucfirst($st)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Status berhenti/pindah tidak dapat menerima pembayaran baru.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="tanggal_mulai" class="form-label">Tanggal Mulai</label>
                            <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai" value="<?= e($data['tanggal_mulai']) ?>">
                        </div>
                        <div class="col-12">
                            <label for="catatan" class="form-label">Catatan</label>
                            <textarea class="form-control" id="catatan" name="catatan" rows="3" maxlength="255"><?= e($data['catatan']) ?></textarea>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-brand"><i class="bi bi-save me-1"></i> Simpan Perubahan</button>
                        <a href="<?= e(admin_url('riwayat/detail.php?id=' . $id)) ?>" class="btn btn-light border">Batal</a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
