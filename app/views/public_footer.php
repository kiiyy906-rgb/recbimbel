<?php $pengaturanFooter = pengaturan_all(); ?>
<footer class="public-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="brand-mark">REC</span>
                    <span class="brand-text text-white">
                        <strong>Bimbel REC</strong>
                        <small>Rina English Course</small>
                    </span>
                </div>
                <p class="text-white-50 mb-0">
                    Bimbingan belajar Bahasa Inggris dan mata pelajaran umum dengan pengajar berpengalaman,
                    suasana belajar yang nyaman, dan pendampingan sesuai kebutuhan siswa.
                </p>
            </div>
            <div class="col-sm-6 col-lg-4">
                <h6 class="text-uppercase text-white-50 small fw-semibold mb-3">Kontak</h6>
                <ul class="list-unstyled footer-list">
                    <li><i class="bi bi-geo-alt"></i><span><?= e($pengaturanFooter['alamat'] ?? '-') ?></span></li>
                    <li><i class="bi bi-whatsapp"></i><span><?= e($pengaturanFooter['kontak_wa_1'] ?? '-') ?></span></li>
                    <li><i class="bi bi-whatsapp"></i><span><?= e($pengaturanFooter['kontak_wa_2'] ?? '-') ?></span></li>
                </ul>
            </div>
            <div class="col-sm-6 col-lg-3">
                <h6 class="text-uppercase text-white-50 small fw-semibold mb-3">Tautan</h6>
                <ul class="list-unstyled footer-list">
                    <li><i class="bi bi-chevron-right"></i><a href="<?= e(public_url('daftar.php')) ?>">Pendaftaran Online</a></li>
                    <li><i class="bi bi-chevron-right"></i><a href="<?= e(public_url('index.php#biaya')) ?>">Daftar Biaya</a></li>
                    <li><i class="bi bi-chevron-right"></i><a href="<?= e(admin_url('login.php')) ?>">Login Admin</a></li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary my-4">
        <div class="d-flex flex-wrap justify-content-between gap-2 small text-white-50">
            <span>&copy; <?= date('Y') ?> <?= e($pengaturanFooter['nama_bimbel'] ?? APP_SHORT) ?>. Hak cipta dilindungi.</span>
            <span>Sistem Informasi Manajemen Bimbel</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
