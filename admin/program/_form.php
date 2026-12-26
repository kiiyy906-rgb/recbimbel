<?php
/** Partial form program. Variabel: $data, $errors, $isEdit */
?>
<?php render_errors($errors); ?>

<div class="card">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12">
                <label for="nama_program" class="form-label required">Nama Program</label>
                <input type="text" class="form-control" id="nama_program" name="nama_program" maxlength="100"
                       value="<?= e($data['nama_program']) ?>" required>
            </div>
            <div class="col-12">
                <label for="deskripsi" class="form-label">Deskripsi</label>
                <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3" maxlength="255"><?= e($data['deskripsi']) ?></textarea>
                <div class="form-text">Maksimal 255 karakter.</div>
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="aktif" name="aktif" value="1"
                           <?= checked(1, $data['aktif']) ?>>
                    <label class="form-check-label" for="aktif">Program aktif</label>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-brand"><i class="bi bi-save me-1"></i> Simpan</button>
            <a href="<?= e(admin_url('program/index.php')) ?>" class="btn btn-light border">Batal</a>
        </div>
    </div>
</div>
