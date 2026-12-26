<?php
/** Partial form kelas. Variabel: $data, $errors, $isEdit, $periodeList, $programList, $pengajarList */
?>
<?php render_errors($errors); ?>

<div class="card">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="id_periode" class="form-label required">Periode</label>
                <select class="form-select" id="id_periode" name="id_periode" required>
                    <option value="">-- Pilih periode --</option>
                    <?php foreach ($periodeList as $p): ?>
                        <option value="<?= (int) $p['id_periode'] ?>" <?= selected($p['id_periode'], $data['id_periode']) ?>>
                            <?= e($p['tahun_ajaran']) ?> - <?= e($p['semester']) ?><?= (int) $p['aktif'] === 1 ? ' (aktif)' : '' ?>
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
            </div>
            <div class="col-md-6">
                <label for="nama_kelas" class="form-label required">Nama Kelas</label>
                <input type="text" class="form-control" id="nama_kelas" name="nama_kelas" maxlength="100"
                       value="<?= e($data['nama_kelas']) ?>" placeholder="contoh: English Kids A" required>
            </div>
            <div class="col-md-6">
                <label for="id_pengajar" class="form-label">Pengajar</label>
                <select class="form-select" id="id_pengajar" name="id_pengajar">
                    <option value="">-- Belum ditentukan --</option>
                    <?php foreach ($pengajarList as $g): ?>
                        <option value="<?= (int) $g['id_pengajar'] ?>" <?= selected($g['id_pengajar'], $data['id_pengajar']) ?>>
                            <?= e($g['nama_pengajar']) ?> (<?= e($g['bidang']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="jenjang" class="form-label required">Jenjang</label>
                <select class="form-select" id="jenjang" name="jenjang" required>
                    <option value="">-- Pilih --</option>
                    <?php foreach (opsi_jenjang() as $j): ?>
                        <option value="<?= e($j) ?>" <?= selected($j, $data['jenjang']) ?>><?= e($j) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="jenis_kelas" class="form-label required">Jenis Kelas</label>
                <select class="form-select" id="jenis_kelas" name="jenis_kelas" required>
                    <option value="">-- Pilih --</option>
                    <?php foreach (opsi_jenis_kelas() as $val => $label): ?>
                        <option value="<?= e($val) ?>" <?= selected($val, $data['jenis_kelas']) ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="kapasitas" class="form-label">Kapasitas</label>
                <input type="number" class="form-control" id="kapasitas" name="kapasitas" min="1" max="9999"
                       value="<?= e($data['kapasitas']) ?>" placeholder="contoh: 12">
            </div>
            <div class="col-md-4">
                <label for="hari" class="form-label">Hari</label>
                <input type="text" class="form-control" id="hari" name="hari" maxlength="30" list="daftarHari"
                       value="<?= e($data['hari']) ?>" placeholder="contoh: Senin &amp; Rabu">
                <datalist id="daftarHari">
                    <option value="Senin"></option><option value="Selasa"></option><option value="Rabu"></option>
                    <option value="Kamis"></option><option value="Jumat"></option><option value="Sabtu"></option>
                    <option value="Minggu"></option><option value="Senin &amp; Rabu"></option>
                    <option value="Selasa &amp; Kamis"></option><option value="Sabtu &amp; Minggu"></option>
                </datalist>
            </div>
            <div class="col-md-4">
                <label for="jam_mulai" class="form-label">Jam Mulai</label>
                <input type="time" class="form-control" id="jam_mulai" name="jam_mulai" value="<?= e(substr((string) $data['jam_mulai'], 0, 5)) ?>">
            </div>
            <div class="col-md-4">
                <label for="jam_selesai" class="form-label">Jam Selesai</label>
                <input type="time" class="form-control" id="jam_selesai" name="jam_selesai" value="<?= e(substr((string) $data['jam_selesai'], 0, 5)) ?>">
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="aktif" name="aktif" value="1"
                           <?= checked(1, $data['aktif']) ?>>
                    <label class="form-check-label" for="aktif">Kelas aktif (ditampilkan sebagai pilihan)</label>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-brand"><i class="bi bi-save me-1"></i> Simpan</button>
            <a href="<?= e(admin_url('kelas/index.php?id_periode=' . (int) $data['id_periode'])) ?>" class="btn btn-light border">Batal</a>
        </div>
    </div>
</div>
