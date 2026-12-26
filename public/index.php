<?php
require_once __DIR__ . '/../app/bootstrap.php';

$pengaturan = pengaturan_all(true);
$programAktif = program_all(true);
$tarifList = tarif_all();
$periodeAktif = periode_aktif();

$biayaBaru = (float) ($pengaturan['biaya_pendaftaran_baru'] ?? 0);
$biayaLama = (float) ($pengaturan['biaya_pendaftaran_lama'] ?? 0);

// Harga termurah untuk highlight hero.
$hargaMulai = null;
foreach ($tarifList as $t) {
    $h = (float) $t['harga'];
    if ($hargaMulai === null || $h < $hargaMulai) {
        $hargaMulai = $h;
    }
}

$pageTitle = 'Beranda';
require VIEW_PATH . '/public_header.php';
?>

<section class="hero">
    <div class="container position-relative">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="hero-badge"><i class="bi bi-stars"></i> Bimbel Bahasa Inggris &amp; Mata Pelajaran Umum</span>
                <h1 class="display-5 mb-3">Belajar Lebih Percaya Diri<br>Bersama Bimbel REC</h1>
                <p class="lead mb-4">
                    Rina English Course membimbing siswa TK, SD, SMP, SMA, hingga umum dengan
                    pengajar berpengalaman, kelas reguler maupun privat, dan biaya yang terjangkau.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= e(public_url('daftar.php')) ?>" class="btn btn-warning btn-lg fw-semibold px-4">
                        <i class="bi bi-pencil-square me-1"></i> Daftar Sekarang
                    </a>
                    <a href="#program" class="btn btn-outline-light btn-lg px-4">Lihat Program</a>
                </div>
                <?php if ($periodeAktif): ?>
                    <p class="small text-white-50 mt-3 mb-0">
                        <i class="bi bi-calendar-check me-1"></i>
                        Pendaftaran periode <?= e($periodeAktif['tahun_ajaran']) ?> semester <?= e($periodeAktif['semester']) ?> telah dibuka.
                    </p>
                <?php endif; ?>
            </div>
            <div class="col-lg-5">
                <div class="hero-card">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <div class="small text-white-50 text-uppercase fw-semibold" style="letter-spacing:.08em;">Biaya Pendaftaran</div>
                            <div class="price"><?= rupiah($biayaBaru) ?></div>
                            <div class="small text-white-50">Siswa baru &middot; siswa lama <?= rupiah($biayaLama) ?></div>
                        </div>
                        <span class="brand-mark">REC</span>
                    </div>
                    <hr class="border-light opacity-25">
                    <div class="row g-3 small">
                        <div class="col-6">
                            <div class="text-white-50">Tarif mulai</div>
                            <div class="fw-bold fs-5"><?= $hargaMulai !== null ? rupiah($hargaMulai) : '-' ?></div>
                        </div>
                        <div class="col-6">
                            <div class="text-white-50">Jumlah program</div>
                            <div class="fw-bold fs-5"><?= count($programAktif) ?> program</div>
                        </div>
                    </div>
                    <a href="<?= e(public_url('daftar.php')) ?>" class="btn btn-light w-100 mt-4 fw-semibold">
                        Isi Formulir Pendaftaran <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Profil singkat -->
<section class="section" id="profil">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-5">
                <span class="eyebrow text-brand fw-bold text-uppercase small" style="letter-spacing:.12em;">Profil Bimbel</span>
                <h2 class="fw-bold mb-3"><?= e($pengaturan['nama_bimbel'] ?? 'Bimbel REC') ?></h2>
                <p class="text-muted">
                    Bimbel REC (Rina English Course) adalah lembaga bimbingan belajar di Sawahlunto, Sumatera Barat.
                    Kami membantu siswa memahami Bahasa Inggris dan berbagai mata pelajaran umum dengan pendekatan
                    yang sabar, terarah, dan disesuaikan dengan jenjang serta kemampuan masing-masing siswa.
                </p>
                <p class="text-muted mb-0">
                    Tersedia pilihan kelas <strong>reguler</strong> dan <strong>privat</strong>, dengan paket
                    <strong>semester</strong> maupun <strong>harian</strong> sehingga orang tua dapat memilih
                    yang paling sesuai dengan kebutuhan belajar anak.
                </p>
            </div>
            <div class="col-lg-7">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="feature-card">
                            <div class="icon"><i class="bi bi-person-video3"></i></div>
                            <h5>Pengajar Berpengalaman</h5>
                            <p class="text-muted small mb-0">Dibimbing pengajar lulusan perguruan tinggi yang kompeten di bidang Bahasa Inggris dan mata pelajaran umum.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="feature-card">
                            <div class="icon"><i class="bi bi-people"></i></div>
                            <h5>Jenjang Lengkap</h5>
                            <p class="text-muted small mb-0">Melayani siswa TK, SD, SMP/MTs, SMA/MA, hingga umum dengan program yang sesuai.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="feature-card">
                            <div class="icon"><i class="bi bi-clock"></i></div>
                            <h5>Jadwal Fleksibel</h5>
                            <p class="text-muted small mb-0">Pilihan kelas reguler dan privat dengan jadwal hari dan jam yang jelas di setiap kelas.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="feature-card">
                            <div class="icon"><i class="bi bi-wallet2"></i></div>
                            <h5>Biaya Terjangkau</h5>
                            <p class="text-muted small mb-0">Paket semester dibayar sekaligus saat mendaftar; paket harian dibayar per pertemuan saat datang.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Program -->
<section class="section section-alt" id="program">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Program Belajar</span>
            <h2>Pilih Program yang Sesuai</h2>
            <p class="text-muted mb-0">Beragam program belajar untuk mendukung prestasi akademik dan kemampuan Bahasa Inggris siswa.</p>
        </div>
        <div class="row g-3">
            <?php if (!$programAktif): ?>
                <div class="col-12"><div class="empty-state"><i class="bi bi-journal-x"></i>Program belum tersedia.</div></div>
            <?php endif; ?>
            <?php
            $ikonProgram = ['bi-translate', 'bi-chat-dots', 'bi-calculator', 'bi-book', 'bi-journal-bookmark', 'bi-patch-check', 'bi-award'];
            foreach ($programAktif as $i => $prog): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="icon"><i class="bi <?= e($ikonProgram[$i % count($ikonProgram)]) ?>"></i></div>
                        <h5><?= e($prog['nama_program']) ?></h5>
                        <p class="text-muted small mb-0"><?= e($prog['deskripsi'] ?: 'Program bimbingan belajar di Bimbel REC.') ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Biaya -->
<section class="section" id="biaya">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Daftar Biaya</span>
            <h2>Biaya Pendaftaran &amp; Program</h2>
            <p class="text-muted mb-0">Biaya dapat berubah sewaktu-waktu; daftar di bawah mengikuti tarif yang berlaku saat ini.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-tags me-1 text-brand"></i> Tarif Program</div>
                    <div class="table-responsive">
                        <table class="table price-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Jenis Kelas</th>
                                    <th>Paket</th>
                                    <th class="text-end">Biaya</th>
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
                                        <td><?= e(ucfirst($t['paket'])) ?><?= $t['paket'] === 'harian' ? ' <span class="text-muted small">/ pertemuan</span>' : '' ?></td>
                                        <td class="text-end fw-bold"><?= rupiah($t['harga']) ?></td>
                                        <td class="text-muted small"><?= e($t['keterangan'] ?: '-') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-receipt me-1 text-brand"></i> Biaya Pendaftaran</div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div>
                                <div class="fw-semibold">Siswa Baru</div>
                                <div class="text-muted small">Belum pernah terdaftar di Bimbel REC</div>
                            </div>
                            <span class="fs-5 fw-bold text-brand"><?= rupiah($biayaBaru) ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center py-3">
                            <div>
                                <div class="fw-semibold">Siswa Lama</div>
                                <div class="text-muted small">Daftar ulang dengan kode siswa</div>
                            </div>
                            <span class="fs-5 fw-bold text-brand"><?= rupiah($biayaLama) ?></span>
                        </div>
                        <div class="alert alert-light border small mb-0">
                            <i class="bi bi-info-circle text-brand me-1"></i>
                            Siswa baru memilih paket saat mendaftar: paket semester dibayar sekaligus bersama biaya pendaftaran;
                            paket harian cukup membayar biaya pendaftaran, biaya per pertemuan dibayar saat datang ke tempat les.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Alur pendaftaran -->
<section class="section section-alt" id="alur">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Alur Pendaftaran</span>
            <h2>Mudah, Cukup 4 Langkah</h2>
        </div>
        <div class="row g-3">
            <?php
            $langkah = [
                ['bi-ui-checks', '1. Isi Formulir', 'Pilih kategori siswa dan paket belajar (program, jenis kelas, semester/harian), lalu lengkapi data pendaftaran.'],
                ['bi-receipt', '2. Dapatkan Nomor', 'Sistem memberikan nomor pendaftaran, rincian biaya, dan instruksi pembayaran.'],
                ['bi-qr-code', '3. Lakukan Pembayaran', 'Bayar melalui QRIS atau transfer bank sesuai instruksi, lalu konfirmasi ke admin.'],
                ['bi-patch-check', '4. Verifikasi Admin', 'Setelah dana diterima, admin memverifikasi dan siswa resmi terdaftar.'],
            ];
            foreach ($langkah as $l): ?>
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card text-center">
                        <div class="icon mx-auto"><i class="bi <?= e($l[0]) ?>"></i></div>
                        <h5><?= e($l[1]) ?></h5>
                        <p class="text-muted small mb-0"><?= e($l[2]) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Kontak -->
<section class="section" id="kontak">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Kontak &amp; Lokasi</span>
            <h2>Hubungi Kami</h2>
            <p class="text-muted mb-0">Ada pertanyaan tentang program atau biaya? Silakan hubungi kontak berikut.</p>
        </div>
        <div class="row g-3 justify-content-center">
            <div class="col-md-4">
                <div class="contact-card">
                    <div class="icon"><i class="bi bi-geo-alt"></i></div>
                    <h6 class="fw-bold">Alamat</h6>
                    <p class="text-muted small mb-0"><?= e($pengaturan['alamat'] ?? '-') ?></p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="contact-card">
                    <div class="icon"><i class="bi bi-whatsapp"></i></div>
                    <h6 class="fw-bold">WhatsApp</h6>
                    <p class="text-muted small mb-1">Miss Ana: <strong><?= e($pengaturan['kontak_wa_1'] ?? '-') ?></strong></p>
                    <p class="text-muted small mb-0">Miss Rina: <strong><?= e($pengaturan['kontak_wa_2'] ?? '-') ?></strong></p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="contact-card">
                    <div class="icon"><i class="bi bi-pencil-square"></i></div>
                    <h6 class="fw-bold">Pendaftaran Online</h6>
                    <p class="text-muted small mb-3">Daftar kapan saja tanpa perlu datang ke tempat bimbel.</p>
                    <a href="<?= e(public_url('daftar.php')) ?>" class="btn btn-brand btn-sm">Daftar Sekarang</a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5" style="background: linear-gradient(135deg, var(--rec-brand), var(--rec-brand-dark));">
    <div class="container text-center text-white">
        <h2 class="fw-bold mb-2">Siap Memulai Belajar Bersama REC?</h2>
        <p class="mb-4 text-white-50">Isi formulir pendaftaran online sekarang dan dapatkan nomor pendaftaran Anda.</p>
        <a href="<?= e(public_url('daftar.php')) ?>" class="btn btn-warning btn-lg fw-semibold px-4">
            <i class="bi bi-pencil-square me-1"></i> Daftar Sekarang
        </a>
    </div>
</section>

<?php require VIEW_PATH . '/public_footer.php'; ?>
