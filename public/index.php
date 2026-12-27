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

$waLink = static function (string $nomor): string {
    $digit = preg_replace('/\D+/', '', $nomor);
    if ($digit === '') {
        return '';
    }
    if (str_starts_with($digit, '0')) {
        $digit = '62' . substr($digit, 1);
    }
    return 'https://wa.me/' . $digit;
};
$wa1 = trim((string) ($pengaturan['kontak_wa_1'] ?? ''));
$wa2 = trim((string) ($pengaturan['kontak_wa_2'] ?? ''));
$linkWa1 = $waLink($wa1);
$linkWa2 = $waLink($wa2);
$jumlahProgramAktif = count($programAktif);

$pageTitle = 'Beranda';
require VIEW_PATH . '/public_header.php';
?>

<main id="kontenUtama">

<section class="hero" id="beranda">
    <span class="hero-decor hero-decor-1" aria-hidden="true"></span>
    <span class="hero-decor hero-decor-2" aria-hidden="true"></span>
    <span class="hero-decor hero-decor-3" aria-hidden="true"></span>
    <div class="container position-relative">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-7">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="hero-badge">
                        <span class="hero-badge-dot" aria-hidden="true"></span>
                        Bimbel Bahasa Inggris &amp; Mapel Umum
                    </span>
                    <?php if ($periodeAktif): ?>
                        <span class="hero-badge hero-badge-soft">
                            <i class="bi bi-calendar-check" aria-hidden="true"></i>
                            Pendaftaran <?= e($periodeAktif['tahun_ajaran']) ?> &middot; <?= e($periodeAktif['semester']) ?> dibuka
                        </span>
                    <?php endif; ?>
                </div>
                <h1>Belajar Lebih <span class="text-highlight">Percaya Diri</span> Bersama Bimbel REC</h1>
                <p class="lead hero-lead mb-4">
                    Rina English Course membimbing siswa TK, SD, SMP, SMA, hingga umum dengan
                    pengajar berpengalaman, kelas reguler maupun privat, dan biaya yang terjangkau.
                </p>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <a href="<?= e(public_url('daftar.php')) ?>" class="btn btn-amber btn-lg px-4">
                        <i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Daftar Sekarang
                    </a>
                    <a href="#program" class="btn btn-outline-light btn-lg px-4">Lihat Program</a>
                </div>
                <ul class="hero-points">
                    <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> TK–SMA &amp; Umum</li>
                    <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Kelas Reguler &amp; Privat</li>
                    <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Paket Semester &amp; Harian</li>
                </ul>
            </div>
            <div class="col-lg-5">
                <div class="hero-card">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <span class="hero-card-eyebrow">Biaya Pendaftaran</span>
                            <div class="price"><?= rupiah($biayaBaru) ?></div>
                            <div class="hero-card-sub">Siswa baru &middot; siswa lama <?= rupiah($biayaLama) ?></div>
                        </div>
                        <img class="hero-card-logo" src="<?= e(asset('img/logo-rec.jpg')) ?>" alt="Logo Bimbel REC" width="58" height="58" decoding="async">
                    </div>
                    <hr>
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="hero-stat">
                                <span>Tarif mulai</span>
                                <strong><?= $hargaMulai !== null ? rupiah($hargaMulai) : '-' ?></strong>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="hero-stat">
                                <span>Program aktif</span>
                                <strong><?= angka($jumlahProgramAktif) ?> program</strong>
                            </div>
                        </div>
                    </div>
                    <a href="<?= e(public_url('daftar.php')) ?>" class="btn btn-amber w-100 mt-4 fw-bold">
                        Isi Formulir Pendaftaran <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                    </a>
                    <p class="hero-card-note">
                        <i class="bi bi-shield-check" aria-hidden="true"></i> Proses online, data Anda aman
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Profil singkat -->
<section class="section section-profil" id="profil" aria-labelledby="judulProfil">
    <div class="container">
        <div class="row g-4 g-lg-5 align-items-center">
            <div class="col-lg-5">
                <span class="eyebrow">Profil Bimbel</span>
                <h2 id="judulProfil"><?= e($pengaturan['nama_bimbel'] ?? 'Bimbel REC') ?></h2>
                <p>
                    Bimbel REC (Rina English Course) adalah lembaga bimbingan belajar di Sawahlunto, Sumatera Barat.
                    Kami membantu siswa memahami Bahasa Inggris dan berbagai mata pelajaran umum dengan pendekatan
                    yang sabar, terarah, dan disesuaikan dengan jenjang serta kemampuan masing-masing siswa.
                </p>
                <p class="mb-0">
                    Tersedia pilihan kelas <strong>reguler</strong> dan <strong>privat</strong>, dengan paket
                    <strong>semester</strong> maupun <strong>harian</strong> sehingga orang tua dapat memilih
                    yang paling sesuai dengan kebutuhan belajar anak.
                </p>
                <div class="profil-facts">
                    <div class="profil-fact">
                        <strong><?= angka($jumlahProgramAktif) ?></strong>
                        <span>Program aktif</span>
                    </div>
                    <div class="profil-fact">
                        <strong>TK–SMA</strong>
                        <span>Jenjang siswa</span>
                    </div>
                    <div class="profil-fact">
                        <strong>2 Kelas</strong>
                        <span>Reguler &amp; privat</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <article class="feature-card tone-teal">
                            <div class="icon" aria-hidden="true"><i class="bi bi-person-video3"></i></div>
                            <h3>Pengajar Berpengalaman</h3>
                            <p>Dibimbing pengajar lulusan perguruan tinggi yang kompeten di bidang Bahasa Inggris dan mata pelajaran umum.</p>
                        </article>
                    </div>
                    <div class="col-sm-6">
                        <article class="feature-card tone-amber">
                            <div class="icon" aria-hidden="true"><i class="bi bi-people"></i></div>
                            <h3>Jenjang Lengkap</h3>
                            <p>Melayani siswa TK, SD, SMP/MTs, SMA/MA, hingga umum dengan program yang sesuai.</p>
                        </article>
                    </div>
                    <div class="col-sm-6">
                        <article class="feature-card tone-blue">
                            <div class="icon" aria-hidden="true"><i class="bi bi-clock"></i></div>
                            <h3>Jadwal Fleksibel</h3>
                            <p>Pilihan kelas reguler dan privat dengan jadwal hari dan jam yang jelas di setiap kelas.</p>
                        </article>
                    </div>
                    <div class="col-sm-6">
                        <article class="feature-card tone-coral">
                            <div class="icon" aria-hidden="true"><i class="bi bi-wallet2"></i></div>
                            <h3>Biaya Terjangkau</h3>
                            <p>Paket semester dibayar sekaligus saat mendaftar; paket harian dibayar per pertemuan saat datang.</p>
                        </article>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Program -->
<section class="section section-program" id="program" aria-labelledby="judulProgram">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Program Belajar</span>
            <h2 id="judulProgram">Pilih Program yang Sesuai</h2>
            <p class="mb-0">Beragam program belajar untuk mendukung prestasi akademik dan kemampuan Bahasa Inggris siswa.</p>
        </div>
        <div class="row g-3 g-lg-4">
            <?php if (!$programAktif): ?>
                <div class="col-12">
                    <div class="empty-state"><i class="bi bi-journal-x" aria-hidden="true"></i>Program belum tersedia.</div>
                </div>
            <?php endif; ?>
            <?php
            $ikonProgram = ['bi-translate', 'bi-chat-dots', 'bi-calculator', 'bi-book', 'bi-journal-bookmark', 'bi-patch-check', 'bi-award'];
            $warnaProgram = ['teal', 'amber', 'blue', 'purple', 'coral', 'green', 'indigo'];
            foreach ($programAktif as $i => $prog): ?>
                <div class="col-md-6 col-lg-4">
                    <article class="feature-card program-card tone-<?= e($warnaProgram[$i % count($warnaProgram)]) ?> h-100">
                        <div class="icon" aria-hidden="true"><i class="bi <?= e($ikonProgram[$i % count($ikonProgram)]) ?>"></i></div>
                        <h3><?= e($prog['nama_program']) ?></h3>
                        <p><?= e($prog['deskripsi'] ?: 'Program bimbingan belajar di Bimbel REC.') ?></p>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($linkWa1 !== ''): ?>
            <div class="program-help">
                <div>
                    <strong>Bingung memilih program?</strong>
                    <span>Konsultasikan kebutuhan belajar anak dengan admin kami.</span>
                </div>
                <a href="<?= e($linkWa1) ?>" class="btn btn-outline-brand fw-semibold" target="_blank" rel="noopener">
                    <i class="bi bi-whatsapp me-1" aria-hidden="true"></i> Tanya via WhatsApp
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Biaya -->
<section class="section section-biaya" id="biaya" aria-labelledby="judulBiaya">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Daftar Biaya</span>
            <h2 id="judulBiaya">Biaya Pendaftaran &amp; Program</h2>
            <p class="mb-0">Biaya dapat berubah sewaktu-waktu; daftar di bawah mengikuti tarif yang berlaku saat ini.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card price-card h-100">
                    <div class="card-header">
                        <h3 class="h6 mb-0 fw-semibold d-flex align-items-center gap-2">
                            <span class="card-head-icon tone-teal" aria-hidden="true"><i class="bi bi-tags"></i></span>
                            Tarif Program
                        </h3>
                    </div>
                    <div class="table-responsive" tabindex="0" role="region" aria-label="Tabel tarif program belajar">
                        <table class="table price-table align-middle mb-0">
                            <caption class="visually-hidden">Daftar tarif program belajar Bimbel REC</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Jenis Kelas</th>
                                    <th scope="col">Paket</th>
                                    <th scope="col" class="text-end">Biaya</th>
                                    <th scope="col">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!$tarifList): ?>
                                    <tr><td colspan="4" class="text-center text-muted py-4">Tarif program belum tersedia.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($tarifList as $t): ?>
                                    <tr>
                                        <td>
                                            <span class="badge badge-kelas <?= $t['jenis_kelas'] === 'reguler' ? 'badge-reguler' : 'badge-privat' ?>">
                                                <?= e(ucfirst($t['jenis_kelas'])) ?>
                                            </span>
                                        </td>
                                        <td class="fw-semibold"><?= e(ucfirst($t['paket'])) ?><?= $t['paket'] === 'harian' ? ' <span class="text-muted fw-normal small">/ pertemuan</span>' : '' ?></td>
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
                <div class="card biaya-card h-100">
                    <div class="card-header">
                        <h3 class="h6 mb-0 fw-semibold d-flex align-items-center gap-2">
                            <span class="card-head-icon tone-amber" aria-hidden="true"><i class="bi bi-receipt"></i></span>
                            Biaya Pendaftaran
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="biaya-row">
                            <span class="biaya-row-icon tone-teal" aria-hidden="true"><i class="bi bi-person-plus"></i></span>
                            <div class="flex-grow-1">
                                <div class="fw-semibold">Siswa Baru</div>
                                <div class="text-muted small">Belum pernah terdaftar di Bimbel REC</div>
                            </div>
                            <span class="biaya-nominal"><?= rupiah($biayaBaru) ?></span>
                        </div>
                        <div class="biaya-row">
                            <span class="biaya-row-icon tone-amber" aria-hidden="true"><i class="bi bi-arrow-repeat"></i></span>
                            <div class="flex-grow-1">
                                <div class="fw-semibold">Siswa Lama</div>
                                <div class="text-muted small">Daftar ulang dengan kode siswa</div>
                            </div>
                            <span class="biaya-nominal"><?= rupiah($biayaLama) ?></span>
                        </div>
                        <div class="biaya-note">
                            <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
                            <p>
                                Siswa baru memilih paket saat mendaftar: paket semester dibayar sekaligus bersama biaya pendaftaran;
                                paket harian cukup membayar biaya pendaftaran, biaya per pertemuan dibayar saat datang ke tempat les.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Alur pendaftaran -->
<section class="section section-alur" id="alur" aria-labelledby="judulAlur">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Alur Pendaftaran</span>
            <h2 id="judulAlur">Mudah, Cukup 4 Langkah</h2>
            <p class="mb-0">Ikuti langkah berikut agar pendaftaran online Anda cepat diproses admin.</p>
        </div>
        <div class="row g-3 g-lg-4">
            <?php
            $langkah = [
                ['bi-ui-checks', 'Isi Formulir', 'Pilih kategori siswa dan paket belajar (program, jenis kelas, semester/harian), lalu lengkapi data pendaftaran.', 'teal', '01'],
                ['bi-receipt', 'Dapatkan Nomor', 'Sistem memberikan nomor pendaftaran, rincian biaya, dan instruksi pembayaran.', 'amber', '02'],
                ['bi-qr-code', 'Lakukan Pembayaran', 'Bayar melalui QRIS atau transfer bank sesuai instruksi, lalu konfirmasi ke admin.', 'blue', '03'],
                ['bi-patch-check', 'Verifikasi Admin', 'Setelah dana diterima, admin memverifikasi dan siswa resmi terdaftar.', 'purple', '04'],
            ];
            foreach ($langkah as $l): ?>
                <div class="col-md-6 col-lg-3">
                    <article class="step-card tone-<?= e($l[3]) ?> h-100" data-step="<?= e($l[4]) ?>">
                        <span class="step-card-icon" aria-hidden="true"><i class="bi <?= e($l[0]) ?>"></i></span>
                        <h3><?= e($l[1]) ?></h3>
                        <p><?= e($l[2]) ?></p>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Kontak -->
<section class="section section-kontak" id="kontak" aria-labelledby="judulKontak">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Kontak &amp; Lokasi</span>
            <h2 id="judulKontak">Hubungi Kami</h2>
            <p class="mb-0">Ada pertanyaan tentang program atau biaya? Silakan hubungi kontak berikut.</p>
        </div>
        <div class="row g-3 g-lg-4 justify-content-center">
            <div class="col-md-6 col-lg-4">
                <article class="contact-card tone-teal h-100">
                    <div class="icon" aria-hidden="true"><i class="bi bi-geo-alt"></i></div>
                    <h3>Alamat</h3>
                    <p class="mb-0"><?= e($pengaturan['alamat'] ?? '-') ?></p>
                </article>
            </div>
            <div class="col-md-6 col-lg-4">
                <article class="contact-card tone-green h-100">
                    <div class="icon" aria-hidden="true"><i class="bi bi-whatsapp"></i></div>
                    <h3>WhatsApp</h3>
                    <p class="contact-line mb-1">
                        Miss Ana:
                        <?php if ($linkWa1 !== ''): ?>
                            <a href="<?= e($linkWa1) ?>" class="contact-wa" target="_blank" rel="noopener"><?= e($wa1) ?></a>
                        <?php else: ?>
                            <strong>-</strong>
                        <?php endif; ?>
                    </p>
                    <p class="contact-line mb-0">
                        Miss Rina:
                        <?php if ($linkWa2 !== ''): ?>
                            <a href="<?= e($linkWa2) ?>" class="contact-wa" target="_blank" rel="noopener"><?= e($wa2) ?></a>
                        <?php else: ?>
                            <strong>-</strong>
                        <?php endif; ?>
                    </p>
                </article>
            </div>
            <div class="col-md-6 col-lg-4">
                <article class="contact-card tone-amber h-100">
                    <div class="icon" aria-hidden="true"><i class="bi bi-pencil-square"></i></div>
                    <h3>Pendaftaran Online</h3>
                    <p>Daftar kapan saja tanpa perlu datang ke tempat bimbel.</p>
                    <a href="<?= e(public_url('daftar.php')) ?>" class="btn btn-amber btn-sm px-3 fw-bold">
                        Daftar Sekarang <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                    </a>
                </article>
            </div>
        </div>
    </div>
</section>

<section class="cta-section" aria-labelledby="judulCta">
    <div class="container">
        <div class="cta-band">
            <span class="cta-eyebrow">Mulai Langkah Belajarmu</span>
            <h2 id="judulCta">Siap Memulai Belajar Bersama REC?</h2>
            <p>Isi formulir pendaftaran online sekarang dan dapatkan nomor pendaftaran Anda.</p>
            <div class="d-flex flex-wrap gap-2 justify-content-center">
                <a href="<?= e(public_url('daftar.php')) ?>" class="btn btn-amber btn-lg px-4">
                    <i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Daftar Sekarang
                </a>
                <a href="<?= e(public_url('sukses.php')) ?>" class="btn btn-outline-light btn-lg px-4">
                    Cek Status Pendaftaran
                </a>
            </div>
        </div>
    </div>
</section>

</main>

<?php require VIEW_PATH . '/public_footer.php'; ?>
