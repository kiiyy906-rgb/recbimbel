<?php
/** Partial form pengajar. Variabel: $data, $errors, $isEdit */
?>
<?php render_errors($errors); ?>

<div class="card">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="nama_pengajar" class="form-label required">Nama Pengajar</label>
                <input type="text" class="form-control" id="nama_pengajar" name="nama_pengajar" maxlength="100"
                       value="<?= e($data['nama_pengajar']) ?>" required>
            </div>
            <div class="col-md-6">
                <label for="bidang" class="form-label required">Bidang</label>
                <select class="form-select" id="bidang" name="bidang" required>
                    <option value="">-- Pilih bidang --</option>
                    <option value="Bahasa Inggris" <?= selected('Bahasa Inggris', $data['bidang']) ?>>Bahasa Inggris</option>
                    <option value="Umum" <?= selected('Umum', $data['bidang']) ?>>Umum</option>
                </select>
            </div>
            <div class="col-md-6">
                <label for="pendidikan_terakhir" class="form-label">Pendidikan Terakhir</label>
                <input type="text" class="form-control" id="pendidikan_terakhir" name="pendidikan_terakhir" maxlength="100"
                       value="<?= e($data['pendidikan_terakhir']) ?>" placeholder="contoh: Universitas Negeri Padang">
            </div>
            <div class="col-md-6">
                <label for="no_hp" class="form-label">No. HP</label>
                <input type="text" class="form-control" id="no_hp" name="no_hp" maxlength="20"
                       value="<?= e($data['no_hp']) ?>" placeholder="08xxxxxxxxxx">
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="aktif" name="aktif" value="1"
                           <?= checked(1, $data['aktif']) ?>>
                    <label class="form-check-label" for="aktif">Pengajar aktif</label>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-brand"><i class="bi bi-save me-1"></i> Simpan</button>
            <a href="<?= e(admin_url('pengajar/index.php')) ?>" class="btn btn-light border">Batal</a>
        </div>
    </div>
</div>
