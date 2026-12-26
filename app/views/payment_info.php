<?php
/**
 * Info referensi pembayaran (QRIS / no rekening) yang tampil mengikuti
 * pilihan metode pada <select id="metode">. Dipakai di form pembayaran admin.
 */
$infoQr = qr_pembayaran_info();
$infoPengaturan = pengaturan_all();
$infoRek = trim((string) ($infoPengaturan['bank_norek'] ?? ''));
?>
<div class="col-12" data-payment-info data-metode-select="#metode" hidden>
    <div class="alert alert-light border mb-0">
        <div class="small fw-semibold text-muted text-uppercase mb-2">
            Info Pembayaran<span data-payment-info-label></span>
        </div>

        <div data-payment-info-panel="qris" hidden>
            <?php if ($infoQr !== null): ?>
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <div class="qr-box text-center">
                        <img src="<?= e($infoQr['url']) ?>" alt="QR Pembayaran Bimbel REC" style="max-width:150px;">
                    </div>
                    <div class="small text-muted" style="max-width:280px;">
                        Scan QRIS untuk menerima pembayaran sebesar total tagihan.
                    </div>
                </div>
            <?php else: ?>
                <div class="small text-muted">Gambar QR pembayaran belum diatur di menu Pengaturan.</div>
            <?php endif; ?>
        </div>

        <div data-payment-info-panel="transfer" hidden>
            <?php if ($infoRek !== ''): ?>
                <div class="rekening-box mb-0">
                    <div class="fw-semibold"><?= e($infoPengaturan['bank_nama'] ?? 'Bank') ?></div>
                    <div class="norek d-flex align-items-center justify-content-between gap-2 flex-wrap">
                        <span><?= e($infoRek) ?></span>
                        <button type="button" class="btn btn-sm btn-outline-brand" data-copy-text="<?= e($infoRek) ?>">
                            <i class="bi bi-clipboard me-1"></i> Salin
                        </button>
                    </div>
                    <div class="small">a.n. <?= e($infoPengaturan['bank_atas_nama'] ?? '-') ?></div>
                </div>
            <?php else: ?>
                <div class="small text-muted">Nomor rekening bank belum diatur di menu Pengaturan.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
