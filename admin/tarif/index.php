<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$tarifList = tarif_all();
$errors = [];

if (is_post()) {
    require_csrf();

    $input = $_POST['tarif'] ?? [];
    $baru = [];
    $perubahan = [];

    foreach ($tarifList as $t) {
        $id = (int) $t['id_tarif'];
        $hargaRaw = is_array($input) ? ($input[$id]['harga'] ?? '') : '';
        $ket = is_array($input) ? trim((string) ($input[$id]['keterangan'] ?? '')) : '';

        $hargaRaw = str_replace(['.', ' '], '', (string) $hargaRaw);
        $hargaRaw = str_replace(',', '.', $hargaRaw);

        if ($hargaRaw === '' || !is_numeric($hargaRaw) || (float) $hargaRaw < 0) {
            $errors[] = 'Harga untuk ' . ucfirst($t['jenis_kelas']) . ' / ' . ucfirst($t['paket']) . ' tidak valid.';
            continue;
        }
        if (mb_strlen($ket) > 100) {
            $errors[] = 'Keterangan tarif maksimal 100 karakter.';
        }

        $harga = round((float) $hargaRaw, 2);
        if ($harga !== (float) $t['harga']) {
            $perubahan[] = ucfirst($t['jenis_kelas']) . '/' . $t['paket'] . ': '
                . rupiah($t['harga']) . ' -> ' . rupiah($harga);
        }
        $baru[$id] = ['harga' => $harga, 'keterangan' => $ket !== '' ? $ket : null];
    }

    if (!$errors && $baru) {
        tarif_update_many($baru);
        if ($perubahan) {
            log_aktivitas('ubah_tarif', 'tarif', null, mb_substr(implode('; ', $perubahan), 0, 255));
            flash('success', 'Tarif berhasil diperbarui: ' . implode('; ', $perubahan));
        } else {
            flash('info', 'Tidak ada perubahan tarif.');
        }
        redirect(admin_url('tarif/index.php'));
    }
}

$pageTitle = 'Tarif';
$active = 'tarif';
require VIEW_PATH . '/admin_header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="alert alert-info d-flex gap-2">
            <i class="bi bi-info-circle mt-1"></i>
            <div class="small">
                Tarif dipakai saat admin memilih program siswa (harga disalin ke riwayat program)
                dan sebagai nilai default pembayaran. Format angka tanpa titik, contoh: <code>500000</code>.
            </div>
        </div>

        <?php render_errors($errors); ?>

        <form method="post" action="<?= e(admin_url('tarif/index.php')) ?>" novalidate>
            <?= csrf_field() ?>
            <div class="card">
                <div class="card-header"><i class="bi bi-tags me-1 text-brand"></i> Daftar Tarif</div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Jenis Kelas</th>
                                <th>Paket</th>
                                <th style="width:220px;">Harga (Rp)</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tarifList as $t): ?>
                                <tr>
                                    <td>
                                        <span class="badge <?= $t['jenis_kelas'] === 'reguler' ? 'text-bg-primary' : 'text-bg-info' ?>">
                                            <?= e(ucfirst($t['jenis_kelas'])) ?>
                                        </span>
                                    </td>
                                    <td><?= e(ucfirst($t['paket'])) ?></td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" class="form-control" min="0" step="500"
                                                   name="tarif[<?= (int) $t['id_tarif'] ?>][harga]"
                                                   value="<?= e((string) (float) $t['harga']) ?>" required>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm" maxlength="100"
                                               name="tarif[<?= (int) $t['id_tarif'] ?>][keterangan]"
                                               value="<?= e($t['keterangan'] ?? '') ?>">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-body border-top d-flex gap-2">
                    <button type="submit" class="btn btn-brand"><i class="bi bi-save me-1"></i> Simpan Tarif</button>
                    <a href="<?= e(admin_url('tarif/index.php')) ?>" class="btn btn-light border">Muat Ulang</a>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
