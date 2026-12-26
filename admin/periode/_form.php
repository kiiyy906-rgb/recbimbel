<?php
/**
 * Partial form periode. Variabel: $data, $errors, $isEdit
 */
?>
<?php render_errors($errors); ?>

<div class="card">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="tahun_ajaran" class="form-label required">Tahun Ajaran</label>
                <input type="text" class="form-control" id="tahun_ajaran" name="tahun_ajaran"
                       value="<?= e($data['tahun_ajaran']) ?>" placeholder="2026/2027"
                       pattern="\d{4}/\d{4}" maxlength="9" required>
                <div class="form-text">Format: 2026/2027</div>
            </div>
            <div class="col-md-6">
                <label for="semester" class="form-label required">Semester</label>
                <select class="form-select" id="semester" name="semester" required>
                    <option value="">-- Pilih semester --</option>
                    <option value="Ganjil" <?= selected('Ganjil', $data['semester']) ?>>Ganjil</option>
                    <option value="Genap" <?= selected('Genap', $data['semester']) ?>>Genap</option>
                </select>
            </div>
            <div class="col-md-6">
                <label for="tanggal_mulai" class="form-label">Tanggal Mulai</label>
                <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai"
                       value="<?= e($data['tanggal_mulai']) ?>">
            </div>
            <div class="col-md-6">
                <label for="tanggal_selesai" class="form-label">Tanggal Selesai</label>
                <input type="date" class="form-control" id="tanggal_selesai" name="tanggal_selesai"
                       value="<?= e($data['tanggal_selesai']) ?>">
            </div>
            <?php if (!$isEdit): ?>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="aktif" name="aktif" value="1"
                               <?= checked(1, $data['aktif']) ?>>
                        <label class="form-check-label" for="aktif">
                            Jadikan periode aktif (periode lain otomatis nonaktif)
                        </label>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-brand">
                <i class="bi bi-save me-1"></i> Simpan
            </button>
            <a href="<?= e(admin_url('periode/index.php')) ?>" class="btn btn-light border">Batal</a>
        </div>
    </div>
</div>
