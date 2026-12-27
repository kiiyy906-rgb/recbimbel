<?php $pengaturanFooter = pengaturan_all(); ?>
<footer class="public-footer">
    <div class="container">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-5">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <img class="brand-logo" src="<?= e(asset('img/logo-rec.jpg')) ?>" alt="" width="46" height="46" decoding="async">
                    <span class="brand-text text-white">
                        <strong>Bimbel REC</strong>
                        <small>Rina English Course</small>
                    </span>
                </div>
                <p class="mb-0">
                    Bimbingan belajar Bahasa Inggris dan mata pelajaran umum dengan pengajar berpengalaman,
                    suasana belajar yang nyaman, dan pendampingan sesuai kebutuhan siswa.
                </p>
                <div class="footer-chips">
                    <span><i class="bi bi-check-circle-fill" aria-hidden="true"></i> TK–SMA &amp; Umum</span>
                    <span><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Reguler &amp; Privat</span>
                    <span><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Semester &amp; Harian</span>
                </div>
            </div>
            <div class="col-sm-6 col-lg-4">
                <h6 class="footer-heading">Kontak</h6>
                <ul class="list-unstyled footer-list">
                    <li><i class="bi bi-geo-alt" aria-hidden="true"></i><span><?= e($pengaturanFooter['alamat'] ?? '-') ?></span></li>
                    <li><i class="bi bi-whatsapp" aria-hidden="true"></i><span>Miss Ana: <?= e($pengaturanFooter['kontak_wa_1'] ?? '-') ?></span></li>
                    <li><i class="bi bi-whatsapp" aria-hidden="true"></i><span>Miss Rina: <?= e($pengaturanFooter['kontak_wa_2'] ?? '-') ?></span></li>
                </ul>
            </div>
            <div class="col-sm-6 col-lg-3">
                <h6 class="footer-heading">Tautan</h6>
                <ul class="list-unstyled footer-list">
                    <li><i class="bi bi-chevron-right" aria-hidden="true"></i><a href="<?= e(public_url('daftar.php')) ?>">Pendaftaran Online</a></li>
                    <li><i class="bi bi-chevron-right" aria-hidden="true"></i><a href="<?= e(public_url('sukses.php')) ?>">Cek Status Pendaftaran</a></li>
                    <li><i class="bi bi-chevron-right" aria-hidden="true"></i><a href="<?= e(public_url('index.php#biaya')) ?>">Daftar Biaya</a></li>
                    <li><i class="bi bi-chevron-right" aria-hidden="true"></i><a href="<?= e(admin_url('login.php')) ?>">Login Admin</a></li>
                </ul>
            </div>
        </div>
        <hr class="my-4">
        <div class="d-flex flex-wrap justify-content-between gap-2 footer-bottom">
            <span>&copy; <?= date('Y') ?> <?= e($pengaturanFooter['nama_bimbel'] ?? APP_SHORT) ?>. Hak cipta dilindungi.</span>
            <span>Sistem Informasi Manajemen Bimbel</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
