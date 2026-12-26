<?php
/** Partial form siswa. Variabel: $data, $errors, $isEdit, $row (opsional) */
?>
<?php render_errors($errors); ?>

<div class="card">
    <div class="card-body">
        <?php if (!empty($isEdit) && !empty($row)): ?>
            <div class="alert alert-light border d-flex flex-wrap gap-3 small mb-3">
                <span><strong>Kode Siswa:</strong> <?= e($row['kode_siswa']) ?></span>
                <span><strong>Status:</strong> <?= status_badge($row['status']) ?></span>
                <span><strong>Terdaftar:</strong> <?= e(tanggal_id(substr((string) $row['created_at'], 0, 10))) ?></span>
            </div>
        <?php else: ?>
            <div class="alert alert-light border small mb-3">
                <i class="bi bi-info-circle text-brand me-1"></i>
                Kode siswa dibuat otomatis dengan format <strong>REC + tahun + 4 digit urut</strong> (contoh: REC20260001).
            </div>
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-7">
                <label for="nama" class="form-label required">Nama Lengkap</label>
                <input type="text" class="form-control" id="nama" name="nama" maxlength="100" value="<?= e($data['nama']) ?>" required>
            </div>
            <div class="col-md-5">
                <label for="jenis_kelamin" class="form-label required">Jenis Kelamin</label>
                <select class="form-select" id="jenis_kelamin" name="jenis_kelamin" required>
                    <option value="">-- Pilih --</option>
                    <option value="L" <?= selected('L', $data['jenis_kelamin']) ?>>Laki-laki</option>
                    <option value="P" <?= selected('P', $data['jenis_kelamin']) ?>>Perempuan</option>
                </select>
            </div>
            <div class="col-md-7">
                <label for="tempat_lahir" class="form-label">Tempat Lahir</label>
                <input type="text" class="form-control" id="tempat_lahir" name="tempat_lahir" maxlength="60" value="<?= e($data['tempat_lahir']) ?>">
            </div>
            <div class="col-md-5">
                <label for="tanggal_lahir" class="form-label">Tanggal Lahir</label>
                <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" max="<?= date('Y-m-d') ?>" value="<?= e($data['tanggal_lahir']) ?>">
            </div>
            <div class="col-12">
                <label for="alamat" class="form-label">Alamat</label>
                <textarea class="form-control" id="alamat" name="alamat" rows="2" maxlength="255"><?= e($data['alamat']) ?></textarea>
            </div>
            <div class="col-md-4">
                <label for="jenjang" class="form-label required">Jenjang</label>
                <select class="form-select" id="jenjang" name="jenjang" required>
                    <option value="">-- Pilih jenjang --</option>
                    <?php foreach (opsi_jenjang() as $j): ?>
                        <option value="<?= e($j) ?>" <?= selected($j, $data['jenjang']) ?>><?= e($j) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-8">
                <label for="asal_sekolah" class="form-label">Asal Sekolah</label>
                <input type="text" class="form-control" id="asal_sekolah" name="asal_sekolah" maxlength="100" value="<?= e($data['asal_sekolah']) ?>">
            </div>
            <div class="col-md-6">
                <label for="nama_wali" class="form-label">Nama Wali / Orang Tua</label>
                <input type="text" class="form-control" id="nama_wali" name="nama_wali" maxlength="100" value="<?= e($data['nama_wali']) ?>">
            </div>
            <div class="col-md-6">
                <label for="no_hp_wali" class="form-label required">No HP Wali / Orang Tua</label>
                <input type="tel" class="form-control" id="no_hp_wali" name="no_hp_wali" maxlength="20" value="<?= e($data['no_hp_wali']) ?>" required>
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-brand"><i class="bi bi-save me-1"></i> Simpan</button>
            <a href="<?= e(admin_url(!empty($isEdit) && !empty($row) ? 'siswa/detail.php?id=' . (int) $row['id_siswa'] : 'siswa/index.php')) ?>" class="btn btn-light border">Batal</a>
        </div>
    </div>
</div>
