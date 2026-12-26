<?php
/**
 * Kop laporan untuk mode cetak. Variabel yang dipakai:
 * $judulLaporan (string), $deskripsiFilter (string)
 */
$pengaturan = pengaturan_all();
$admin = admin_user();
?>
<div class="print-only mb-3">
    <div class="d-flex justify-content-between align-items-start border-bottom border-dark pb-2 mb-3">
        <div>
            <div class="fw-bold fs-5"><?= e($pengaturan['nama_bimbel'] ?? APP_SHORT) ?></div>
            <div class="small" style="max-width:420px;"><?= e($pengaturan['alamat'] ?? '') ?></div>
            <div class="small">
                WA: <?= e($pengaturan['kontak_wa_1'] ?? '-') ?><?= !empty($pengaturan['kontak_wa_2']) ? ' / ' . e($pengaturan['kontak_wa_2']) : '' ?>
            </div>
        </div>
        <div class="text-end small">
            Dicetak: <?= e(datetime_id(date('Y-m-d H:i:s'))) ?><br>
            Oleh: <?= e($admin['nama'] ?? '-') ?>
        </div>
    </div>
    <h2 class="h5 fw-bold text-center text-uppercase mb-1"><?= e($judulLaporan) ?></h2>
    <div class="text-center small mb-3"><?= e($deskripsiFilter) ?></div>
</div>
