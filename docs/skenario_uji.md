# Skenario Uji Black-Box

**Sistem Informasi Manajemen Bimbel REC (Rina English Course)**

Pengujian black-box dilakukan dengan menjalankan aplikasi melalui browser / HTTP request tanpa melihat kode internal, lalu membandingkan hasil yang tampil dengan hasil yang diharapkan.

## Lingkungan Pengujian

| Komponen | Keterangan |
|---|---|
| Aplikasi | `http://localhost/bimbel-rec` (jika folder belum diganti nama: `http://localhost/REC%20(RIna%20English%20Course)`) |
| Database | `bimbel_rec` hasil impor `sql/database_bimbel_rec.sql` (opsional ditambah `sql/seed_demo.sql`) |
| Admin uji | `admin` / `admin12345` (dibuat melalui `setup.php`) |
| Data awal | Periode 1 = 2026/2027 Ganjil (aktif), periode 2 = 2026/2027 Genap; 7 program; 4 pengajar; tarif reguler/semester Rp 500.000, privat/semester Rp 1.000.000, reguler/harian Rp 25.000, privat/harian Rp 45.000; biaya pendaftaran baru Rp 50.000, lama Rp 25.000 |
| Tanggal pengujian | Data contoh memakai tanggal saat seed dijalankan; sesuaikan tanggal pada skenario dengan tanggal tersebut |

Kolom **Masukan** berisi data yang diisikan/dikirim, **Hasil yang diharapkan** berisi respons sistem yang harus terlihat (pesan, perubahan data, atau status HTTP). Skenario bernomor ganjil umumnya jalur valid dan skenario validasi berada tepat setelahnya.

---

## A. Halaman Publik & Pendaftaran Online

| No | Fitur | Skenario | Masukan | Hasil yang diharapkan |
|---|---|---|---|---|
| 1 | Beranda | Menampilkan seluruh bagian halaman | Buka `/public/` | HTTP 200; hero dengan tombol **Daftar Sekarang**; bagian profil (`#profil`), program (`#program`), biaya (`#biaya`), alur pendaftaran (`#alur`), kontak & alamat (`#kontak`) tampil; kontak WA dan alamat sesuai `pengaturan` |
| 2 | Beranda – program | Program nonaktif tidak ditampilkan | Admin menonaktifkan program `Calistung`, lalu buka beranda | `Calistung` tidak muncul pada daftar program beranda; program aktif lainnya tetap tampil |
| 3 | Beranda – biaya | Tarif & biaya pendaftaran mengikuti database | Admin mengubah tarif reguler/semester menjadi `550000`, lalu buka beranda | Tabel biaya menampilkan `Rp 550.000`; biaya pendaftaran baru/lama sesuai `pengaturan` (Rp 50.000 / Rp 25.000) |
| 4 | Beranda – navigasi | Tombol daftar mengarah ke formulir | Klik tombol **Daftar Sekarang** | Diarahkan ke halaman pendaftaran online (`/public/daftar.php`) |
| 5 | Pendaftaran online – siswa baru valid | Mengirim biodata lengkap + pilihan paket siswa baru | Pilih **Siswa Baru**; centang program `Bahasa Inggris`, jenis kelas `reguler`, paket `semester`, metode `QRIS`; isi nama `Uji Coba Baru`, jenis kelamin `P`, tempat lahir `Sawahlunto`, tanggal lahir `2010-05-10`, alamat `Jl. Uji No. 1`, jenjang `SD`, asal sekolah `SDN 01`, nama wali `Wali Uji`, no HP `081234567890`; kirim | Redirect ke halaman sukses; nomor pendaftaran berpola `REC-YYYYMM-xxxx`; halaman sukses menampilkan rincian biaya pendaftaran Rp 50.000 + paket semester Rp 500.000 = total Rp 550.000; baris `pendaftaran` tersimpan dengan `jalur='online'`, `kategori='baru'`, `status='menunggu_pembayaran'`, `biaya=50000`, `id_program`, `jenis_kelas='reguler'`, `paket='semester'`, `tarif=500000`, `id_periode` = periode aktif, `id_siswa` NULL; baris `pendaftaran_program` tersimpan untuk program terpilih |
| 5a | Pendaftaran online – paket harian | Memilih paket harian siswa baru | Pilih **Siswa Baru**; pilih program, jenis kelas `reguler`, paket `harian`; isi biodata valid; kirim | Halaman sukses menampilkan total yang dibayar saat pendaftaran hanya biaya pendaftaran Rp 50.000; biaya paket harian Rp 25.000/pertemuan tidak dibayar sekarang; `pendaftaran.paket='harian'` dan `tarif=25000` tersimpan; `pendaftaran_program` berisi paket harian |
| 5b | Pendaftaran online – paket wajib | Tidak memilih program / jenis kelas / paket siswa baru | Pilih **Siswa Baru**, kosongkan pilihan paket, isi biodata valid, kirim | Pesan "Program belajar wajib dipilih (boleh lebih dari satu).", "Jenis kelas (reguler/privat) wajib dipilih.", "Paket belajar (semester/harian) wajib dipilih."; pendaftaran tidak tersimpan |
| 5c | Pendaftaran online – tarif server | Mengirim tarif palsu lewat POST | Kirim `paket=semester&jenis_kelas=reguler` dengan tambahan `tarif=1`; lihat data tersimpan | Tarif yang tersimpan tetap diambil dari tabel `tarif` (Rp 500.000), bukan nilai kiriman formulir |
| 5d | Pendaftaran online – multi-program semester | Memilih lebih dari satu program siswa baru | Pilih **Siswa Baru**; centang program `Bahasa Inggris` dan `Speaking Class`, jenis kelas `reguler`, paket `semester`; isi biodata valid; kirim | Ringkasan biaya menampilkan biaya paket semester Rp 500.000 (sekali, tanpa biaya tambahan untuk program lain) dan total Rp 550.000; halaman sukses menampilkan kedua program dan badge `2 program`; tabel `pendaftaran_program` berisi 2 baris; kolom `pendaftaran.id_program` berisi salah satu program pertama, `tarif=500000` |
| 5e | Pendaftaran online – multi-program harian | Memilih lebih dari satu program dengan paket harian | Pilih **Siswa Baru**; centang 2 program, jenis kelas `privat`, paket `harian`; isi biodata valid; kirim | Total dibayar saat pendaftaran hanya biaya pendaftaran Rp 50.000; biaya paket harian Rp 45.000/pertemuan tidak dibayar sekarang; `pendaftaran_program` berisi 2 baris dengan `paket='harian'` dan `tarif=45000` |
| 5f | Pendaftaran online – multi-program tidak valid | Mengirim program nonaktif/tidak dikenal | Kirim `id_program[]=1` dan `id_program[]=999` (atau program berstatus nonaktif) dengan paket valid dan biodata valid | Pesan "Ada program belajar yang dipilih tidak tersedia atau sudah nonaktif."; pendaftaran tidak tersimpan |
| 6 | Pendaftaran online – field wajib | Field wajib dikosongkan | Kosongkan nama, alamat, dan no HP wali, lalu kirim | Pesan error: "Nama wajib diisi (2-100 karakter).", "Alamat wajib diisi.", "No HP wali wajib diisi."; isian lain tetap terisi; tidak ada baris baru di `pendaftaran` |
| 7 | Pendaftaran online – no HP | Format no HP tidak valid | Isi no HP wali `abc123` atau `0812` | Pesan "No HP wali tidak valid (9-15 digit angka)."; pendaftaran tidak tersimpan |
| 8 | Pendaftaran online – tanggal lahir | Tanggal lahir di masa depan | Isi tanggal lahir tanggal besok | Pesan "Tanggal lahir tidak boleh melewati tanggal hari ini."; pendaftaran tidak tersimpan |
| 9 | Pendaftaran online – jenjang | Nilai jenjang tidak dikenal | Kirim `jenjang=XYZ` (mis. melalui alat uji HTTP) | Pesan "Jenjang wajib dipilih."; pendaftaran tidak tersimpan |
| 10 | Pendaftaran online – siswa lama | Cek kode siswa valid | Pilih **Siswa Lama**, isi kode `REC20260001`, klik **Cek Kode** | Biodata siswa (nama, jenis kelamin, tempat/tanggal lahir, alamat, jenjang, asal sekolah, nama wali) terisi otomatis; ringkasan biaya menjadi `Rp 25.000` |
| 11 | Pendaftaran online – siswa lama valid | Mengirim pendaftaran siswa lama dengan pilihan paket | Setelah Cek Kode, centang program `Bahasa Inggris`, jenis kelas `reguler`, paket `harian`, isi no HP wali valid lalu kirim | Redirect sukses; baris `pendaftaran` dengan `jalur='online'`, `kategori='lama'`, `id_siswa` terisi, `kode_siswa_input='REC20260001'`, `biaya=25000`, `jenis_kelas='reguler'`, `paket='harian'`, `status='menunggu_pembayaran'`; biodata disalin dari data siswa; `pendaftaran_program` berisi program terpilih |
| 11a | Pendaftaran online – metode bayar siswa lama | Memilih metode pembayaran saat mendaftar siswa lama | Pilih **Siswa Lama**, cek kode valid; pada bagian **Metode Pembayaran** pilih **QRIS** lalu **No Rekening** | Kedua kategori (baru & lama) menampilkan pilihan metode; memilih **QRIS** hanya menampilkan panel gambar QR, memilih **No Rekening** hanya menampilkan panel nama bank, nomor rekening, atas nama, dan tombol salin; pilihan yang dipilih diteruskan ke halaman sukses |
| 11b | Pendaftaran online – siswa lama multi-program semester | Siswa lama memilih lebih dari satu program dengan paket semester | Pilih **Siswa Lama**, cek kode `REC20260002`, centang 2 program (`Bahasa Inggris` dan `Speaking Class`), jenis kelas `reguler`, paket `semester`, pilih metode **No Rekening**, isi no HP wali valid, kirim | Ringkasan biaya menampilkan biaya pendaftaran Rp 25.000 + biaya paket semester Rp 500.000 (sekali, tanpa biaya tambahan untuk program lain) = total Rp 525.000; halaman sukses menampilkan kedua program, badge `2 program`, dan panel rekening (`723791723`); `pendaftaran_program` berisi 2 baris |
| 11c | Pendaftaran online – siswa lama tanpa paket | Siswa lama tidak memilih program/jenis kelas/paket | Pilih **Siswa Lama**, cek kode valid, kosongkan pilihan paket, kirim | Pesan "Program belajar wajib dipilih (boleh lebih dari satu).", "Jenis kelas (reguler/privat) wajib dipilih.", "Paket belajar (semester/harian) wajib dipilih."; pendaftaran tidak tersimpan |
| 12 | Pendaftaran online – kode siswa | Kode siswa tidak ditemukan | Pilih **Siswa Lama**, isi kode `REC99999999`, kirim | Pesan "Kode siswa "REC99999999" tidak ditemukan. Periksa kembali atau pilih siswa baru."; tidak tersimpan |
| 13 | Pendaftaran online – kode siswa | Kode siswa kosong | Pilih **Siswa Lama** tanpa mengisi kode, kirim | Pesan "Kode siswa wajib diisi untuk pendaftaran siswa lama."; tidak tersimpan |
| 14 | Pendaftaran online – kode siswa | Kode siswa berstatus nonaktif | Isi kode siswa yang sudah dinonaktifkan (mis. `REC20260008`), kirim | Pesan "Kode siswa "REC20260008" berstatus nonaktif. Silakan hubungi admin untuk mengaktifkan kembali."; tidak tersimpan |
| 15 | Pendaftaran online – siswa lama | No HP wali hasil auto-fill ditimpa tidak valid | Timpa no HP wali dengan `12ab`, kirim | Pesan "No HP wali tidak valid (9-15 digit angka)."; tidak tersimpan |
| 16 | Pendaftaran online – honeypot | Field tersembunyi diisi (indikasi bot) | Kirim formulir dengan field `website` berisi `http://spam.example` | Pesan "Permintaan tidak dapat diproses. Silakan muat ulang halaman dan coba lagi."; tidak ada pendaftaran tersimpan; log `daftar_online_spam` tercatat |
| 17 | Pendaftaran online – CSRF | Token CSRF tidak ada / salah | Kirim POST ke `public/daftar.php` tanpa `csrf_token` atau dengan token salah | HTTP 419; halaman error ramah "Sesi Anda telah berakhir / permintaan tidak valid"; tidak ada data tersimpan |
| 18 | Pendaftaran online – batas percobaan | Mengirim lebih dari 5 pendaftaran per jam dari IP sama | Kirim 6 pendaftaran valid berturut-turut dari IP yang sama | Pengiriman ke-6 ditolak dengan pesan "Terlalu banyak pendaftaran dari koneksi ini dalam satu jam terakhir..."; 5 pendaftaran sebelumnya tetap tersimpan |
| 19 | Pendaftaran online – periode | Tidak ada periode aktif | Nonaktifkan semua periode (langsung di database), lalu kirim pendaftaran valid | Pesan "Pendaftaran online belum dibuka karena belum ada periode aktif. Silakan hubungi admin."; tidak tersimpan |
| 20 | Halaman sukses | Menampilkan bukti & instruksi pembayaran | Setelah pendaftaran valid diarahkan ke `public/sukses.php?no=...` | Nomor pendaftaran, rincian biaya pendaftaran + paket, total yang harus dibayar, status menunggu pembayaran, langkah pembayaran, serta pilihan metode **QRIS** / **No Rekening** tampil |
| 20a | Halaman sukses – metode QRIS | Memilih metode QRIS | Pada kartu Instruksi Pembayaran, pilih tombol **QRIS** | Panel QR tampil berisi gambar QR pembayaran (dari unggahan Admin atau folder `QR/`); panel nomor rekening tersembunyi |
| 20b | Halaman sukses – metode No Rekening | Memilih metode No Rekening | Pada kartu Instruksi Pembayaran, pilih tombol **No Rekening** | Panel rekening tampil berisi nama bank `SeaBank`, nomor rekening `723791723`, atas nama `Rinawaty`, dan tombol **Salin**; panel QR tersembunyi; tombol Salin menyalin nomor rekening dan berubah menjadi "Tersalin" |
| 21 | Halaman sukses – akses langsung | Membuka halaman sukses tanpa sesi pendaftar | Di sesi/browser baru buka `/public/sukses.php?no=REC-202612-0001` (nomor milik orang lain) | Data pendaftaran tidak ditampilkan; yang tampil adalah form "Lihat Instruksi Pembayaran" (pencarian bukti) |
| 22 | Halaman sukses – cari bukti | Nomor pendaftaran + no HP wali cocok | Isi nomor pendaftaran benar dan no HP wali sesuai data saat mendaftar, kirim | Data pendaftaran dan instruksi pembayaran tampil kembali |
| 23 | Halaman sukses – cari bukti | Nomor benar, no HP wali salah | Isi nomor pendaftaran benar dan no HP wali yang tidak sesuai, kirim | Pesan "Nomor pendaftaran atau no HP wali tidak cocok. Periksa kembali data Anda."; data tidak tampil |
| 24 | API cek kode | Kode siswa aktif valid | GET `/public/api/cek_kode.php?kode=REC20260001` | JSON `{"ok":true,"siswa":{...}}` berisi `nama_lengkap`, `jenis_kelamin`, `jk_label`, `tempat_lahir`, `tanggal_lahir`, `alamat`, `jenjang`, `asal_sekolah`, `nama_wali`, `no_hp_wali` |
| 25 | API cek kode | Kode siswa tidak ditemukan | GET `/public/api/cek_kode.php?kode=REC00000000` | JSON `ok:false` dengan pesan "Kode siswa tidak ditemukan. Periksa kembali atau pilih siswa baru." |
| 26 | API cek kode | Format kode tidak valid | GET `/public/api/cek_kode.php?kode=ab` | JSON `ok:false` dengan pesan "Format kode siswa tidak valid." |

---

## B. Autentikasi, Hak Akses & Keamanan

| No | Fitur | Skenario | Masukan | Hasil yang diharapkan |
|---|---|---|---|---|
| 27 | Setup admin | Membuat admin pertama (valid) | Pada database tanpa admin, buka `/setup.php`; isi nama `Ana Daturahmi`, username `admin`, password `admin12345`, konfirmasi `admin12345`; kirim | Pesan "Admin berhasil dibuat" dan peringatan menghapus `setup.php`; baris `admin` tersimpan dengan `password_hash` berisi hash bcrypt (60 karakter berawalan `$2y$`, bukan teks polos) dan `aktif=1`; log `setup_admin` tercatat |
| 28 | Setup admin | Konfirmasi password tidak sama | Password `admin12345`, konfirmasi `admin12346` | Pesan "Konfirmasi password tidak sama."; admin tidak dibuat |
| 29 | Setup admin | Password kurang dari 8 karakter | Password `1234567`, konfirmasi `1234567` | Pesan "Password minimal 8 karakter."; admin tidak dibuat |
| 30 | Setup admin | Username tidak valid | Username `Admin Baru!` | Pesan "Username 3-50 karakter, hanya huruf kecil, angka, titik, dan garis bawah."; admin tidak dibuat |
| 31 | Setup admin | Setup dijalankan saat admin sudah ada | Buka `/setup.php` setelah akun admin ada | Halaman menampilkan "Setup tidak tersedia — Sudah ada akun admin di database..."; form tidak ditampilkan; data admin tidak berubah |
| 32 | Login | Login valid | Username `admin`, password `admin12345`, kirim | Redirect ke dashboard dengan flash "Selamat datang, Ana Daturahmi."; kolom `last_login` terisi; ID sesi berganti; log `login` tercatat |
| 32a | Login | Password admin diganti lewat hash bcrypt di database | Buat hash dengan `php -r "echo password_hash('admin12345', PASSWORD_BCRYPT);"` lalu jalankan `UPDATE admin SET password_hash = '<hash>' WHERE username = 'admin';`; login `admin` / `admin12345`; coba juga password salah; (opsional) uji baris ber-hash MD5 lama | Kolom `admin.password_hash` berisi hash bcrypt 60 karakter berawalan `$2y$`; login dengan password baru berhasil, password salah ditolak dengan pesan "Username atau password salah."; hash MD5 lama yang dipakai login berhasil otomatis di-upgrade menjadi bcrypt |
| 33 | Login | Password salah | Username `admin`, password `salah123`, kirim | Pesan "Username atau password salah."; tetap di halaman login; log `login_gagal` tercatat |
| 34 | Login | Username tidak terdaftar | Username `tidakada`, password apa saja | Pesan "Username atau password salah."; log `login_gagal` tercatat |
| 35 | Login | Field kosong | Username dan/atau password kosong | Pesan "Username dan password wajib diisi." |
| 36 | Login | Akun admin nonaktif | Set `admin.aktif = 0`, lalu login dengan password benar | Pesan "Akun admin ini sedang dinonaktifkan."; tidak masuk ke dashboard |
| 37 | Login – throttle | Gagal login 5 kali dalam 15 menit | Lakukan 5 kali login gagal dari IP sama, lalu coba lagi meski password benar | Pesan "Terlalu banyak percobaan login gagal. Coba lagi dalam 15 menit."; login ditolak |
| 38 | Hak akses | Membuka halaman admin tanpa login | Di sesi tanpa login buka `/admin/index.php`, `/admin/siswa/index.php`, `/admin/laporan/pendaftaran.php`, `/admin/log/index.php` | Semua diarahkan (HTTP 302) ke `/admin/login.php` dengan pesan "Silakan login terlebih dahulu." |
| 39 | Hak akses | Mengunduh CSV laporan tanpa login | Buka `/admin/laporan/pembayaran.php?aksi=export` tanpa login | Diarahkan ke halaman login; tidak ada file CSV terunduh |
| 40 | CSRF admin | POST tanpa token / token salah | Kirim POST tambah program tanpa `csrf_token` atau dengan token salah | HTTP 419 halaman error ramah; program tidak tersimpan |
| 41 | Logout | Keluar dari panel admin | Klik **Logout** pada menu profil | Sesi dihapus; redirect ke halaman login dengan flash "Anda telah logout."; log `logout` tercatat; membuka dashboard kembali diarahkan ke login |
| 42 | Keamanan – SQL injection | Input berisi karakter SQL | Isi pencarian siswa dengan `' OR '1'='1`; coba login dengan username `' OR 1=1 --` | Tidak ada error SQL; pencarian diperlakukan sebagai teks biasa (hasil kosong); login gagal dengan pesan umum |
| 43 | Keamanan – XSS | Input berisi tag script | Tambah/ubah siswa dengan nama `<script>alert(1)</script>` (atau isi catatan), lalu buka daftar/detail siswa | Teks tampil ter-escape apa adanya; tidak ada dialog script; tidak ada error |
| 44 | Keamanan – file sensitif | Mengakses file konfigurasi/SQL melalui web | Buka `/app/config.php` dan `/sql/database_bimbel_rec.sql` melalui Apache | Ditolak (HTTP 403) oleh `.htaccess`; isi file tidak tampil (pada server bawaan PHP, file `.php` dieksekusi sehingga tidak membocorkan isi) |

---

## C. Dashboard

| No | Fitur | Skenario | Masukan | Hasil yang diharapkan |
|---|---|---|---|---|
| 45 | Dashboard | Menampilkan statistik & pendaftaran terbaru | Login lalu buka `/admin/index.php` | Kartu "Pendaftaran menunggu pembayaran", "Siswa aktif", "Pembayaran terverifikasi bulan ini" (dalam Rupiah), "Pendaftaran bulan ini" sesuai data database; tabel 5 pendaftaran terbaru (nomor, nama, tanggal, status) dan tautan aksi cepat tampil |
| 46 | Dashboard | Statistik berubah setelah transaksi | Verifikasi 1 pendaftaran atau catat 1 pembayaran program, lalu kembali ke dashboard | Angka menunggu pembayaran berkurang (atau total pembayaran bulan ini / siswa aktif bertambah) sesuai transaksi yang dilakukan |

---

## D. Pendaftaran (Admin)

| No | Fitur | Skenario | Masukan | Hasil yang diharapkan |
|---|---|---|---|---|
| 47 | Daftar pendaftaran | Tampil dengan paginasi | Buka menu **Pendaftaran** | Tabel memuat nomor pendaftaran, tanggal, nama calon, jalur, kategori, biaya, status, aksi; maksimal 10 baris per halaman; navigasi halaman berikutnya berfungsi |
| 47a | Notifikasi realtime admin | Lonceng notifikasi pendaftaran menunggu verifikasi | Login admin, buka dashboard; di browser/perangkat lain kirim pendaftaran online baru (status `menunggu_pembayaran`) | Lonceng topbar menampilkan badge jumlah pendaftaran menunggu verifikasi; dropdown berisi daftar terbaru (nama, nomor, total, waktu daftar, tautan detail); dalam ±5 detik badge bertambah, item baru muncul di daftar, dan toast "Pendaftaran Baru" tampil dengan tombol **Buka & Verifikasi**; setelah pendaftaran diverifikasi/dibatalkan, badge dan daftar berkurang pada polling berikutnya |
| 48 | Filter status | Memfilter status tertentu | Pilih status `menunggu_pembayaran`, klik Filter | Hanya pendaftaran berstatus menunggu pembayaran yang tampil |
| 49 | Filter jalur | Memfilter jalur tertentu | Pilih jalur `online`, klik Filter | Hanya pendaftaran jalur online yang tampil |
| 50 | Filter periode | Periode tanpa data | Pilih periode 2 (2026/2027 Genap) yang belum punya pendaftaran | Tampil empty state "Belum ada data pendaftaran..." |
| 51 | Pencarian | Mencari nama / nomor / no HP | Isi `REC-202612-0001` atau nama siswa, klik Cari | Hanya pendaftaran yang cocok yang tampil |
| 52 | Input langsung – siswa baru valid | Mencatat pendaftaran langsung siswa baru dengan paket semester | Menu **Pendaftaran → Input Langsung**; pilih **Siswa Baru**; centang program, jenis kelas, paket `semester`; isi biodata valid; metode `tunai`; tanggal bayar hari ini; kirim | Redirect ke detail; pendaftaran `jalur='langsung'`, `kategori='baru'`, `status='terverifikasi'`, `id_admin_verifikasi` dan `tanggal_verifikasi` terisi; siswa baru dibuat dengan kode `REC` + tahun + 4 digit dan `id_siswa` terisi; `pendaftaran_program` dan `riwayat_program` otomatis dibuat; pembayaran `jenis='pendaftaran'` sebesar biaya baru dan pembayaran `jenis='program'` sebesar tarif paket semester (dua kuitansi `KW-YYYYMM-xxxx`); flash sukses menyebut nomor pendaftaran, kode siswa, kuitansi pendaftaran, dan kuitansi paket; log `pendaftaran_langsung` tercatat |
| 52a | Input langsung – paket harian | Mencatat pendaftaran langsung siswa baru paket harian | Pilih **Siswa Baru**, pilih paket `harian`, isi biodata valid, metode & tanggal, kirim | `riwayat_program` otomatis dibuat dengan paket harian; hanya ada pembayaran pendaftaran (tanpa pembayaran program); total tagihan awal = biaya pendaftaran |
| 52b | Input langsung – paket wajib | Tidak memilih paket siswa baru | Pilih **Siswa Baru**, kosongkan program/jenis kelas/paket, isi biodata valid, kirim | Pesan "Program belajar wajib dipilih (boleh lebih dari satu).", "Jenis kelas (reguler/privat) wajib dipilih.", "Paket belajar (semester/harian) wajib dipilih."; tidak ada pendaftaran, siswa, atau pembayaran tersimpan |
| 52c | Input langsung – siswa baru multi-program semester | Mencatat pendaftaran langsung siswa baru dengan 2 program paket semester | Pilih **Siswa Baru**; centang 2 program, jenis kelas `reguler`, paket `semester`; isi biodata valid; metode `tunai`; tanggal hari ini; kirim | `pendaftaran_program` berisi 2 baris; 2 `riwayat_program` dibuat otomatis (program utama tarif Rp 500.000, program tambahan tarif Rp 0 termasuk paket); pembayaran pendaftaran Rp 50.000 + satu pembayaran program Rp 500.000; total tagihan awal Rp 550.000 (tanpa biaya tambahan); flash sukses menyebut kode siswa, kuitansi pendaftaran, dan satu kuitansi paket; halaman detail & cetak menampilkan kedua program |
| 53 | Input langsung – siswa lama valid | Mencatat pendaftaran langsung siswa lama | Pilih **Siswa Lama**; isi kode `REC20260001`; centang 1 program, jenis kelas `reguler`, paket `harian`; isi metode & tanggal; kirim | Pendaftaran `jalur='langsung'`, `kategori='lama'`, `id_siswa` = siswa lama, `biaya=25000`, `status='terverifikasi'`; `pendaftaran_program` tersimpan; `riwayat_program` untuk program terpilih dibuat; pembayaran pendaftaran terverifikasi; tidak ada siswa baru yang dibuat |
| 53a | Input langsung – siswa lama multi-program semester | Mencatat pendaftaran langsung siswa lama dengan 2 program paket semester | Pilih **Siswa Lama**; isi kode siswa aktif; centang 2 program, jenis kelas `reguler`, paket `semester`; isi metode & tanggal; kirim | `pendaftaran_program` berisi 2 baris; 2 `riwayat_program` dibuat (program tambahan tarif Rp 0 bila baru); pembayaran pendaftaran Rp 25.000 + satu pembayaran program Rp 500.000; total tagihan awal Rp 525.000 (tanpa biaya tambahan); satu kuitansi pendaftaran + satu kuitansi program tercetak |
| 54 | Input langsung – field wajib | Biodata wajib dikosongkan | Kosongkan nama dan no HP wali, kirim | Pesan error "Nama wajib diisi (2-100 karakter)." dan "No HP wali wajib diisi."; tidak ada pendaftaran, siswa, atau pembayaran tersimpan |
| 55 | Input langsung – kode siswa | Kode siswa tidak ditemukan | Pilih **Siswa Lama**, isi kode `REC00000000`, kirim | Pesan "Kode siswa "REC00000000" tidak ditemukan."; tidak tersimpan |
| 56 | Input langsung – kode siswa | Kode siswa kosong | Pilih **Siswa Lama** tanpa kode, kirim | Pesan "Kode siswa wajib diisi untuk pendaftaran siswa lama." |
| 57 | Input langsung – kode siswa | Siswa lama nonaktif | Pilih **Siswa Lama**, isi kode siswa nonaktif, kirim | Pesan "Siswa dengan kode ... berstatus nonaktif. Aktifkan kembali terlebih dahulu." |
| 58 | Input langsung – tanggal bayar | Tanggal bayar melebihi hari ini | Isi tanggal bayar tanggal besok | Pesan "Tanggal pembayaran tidak boleh melebihi hari ini."; tidak tersimpan |
| 59 | Input langsung – metode | Metode tidak valid | Kirim `metode=giro` (alat uji HTTP) | Pesan "Metode pembayaran wajib dipilih."; tidak tersimpan |
| 60 | Input langsung – periode | Tidak ada periode aktif | Nonaktifkan semua periode, buka form input langsung | Peringatan "Belum ada periode aktif. Aktifkan periode terlebih dahulu..." dan form pendaftaran tidak ditampilkan |
| 61 | Verifikasi online – siswa baru | Memverifikasi pendaftaran online siswa baru | Buka detail pendaftaran `menunggu_pembayaran` kategori baru; pilih metode `tunai`; tanggal hari ini; klik **Verifikasi** | Dalam satu transaksi: siswa baru dibuat (kode `REC`+tahun+4 digit), `pendaftaran.id_siswa` terisi, baris `pembayaran` `jenis='pendaftaran'` `status='terverifikasi'` sebesar `biaya`, `status='terverifikasi'`, `id_admin_verifikasi` dan `tanggal_verifikasi` terisi; flash sukses menyebut kode siswa & kuitansi; log `verifikasi_pendaftaran` tercatat. Bila paket semester: `riwayat_program` otomatis + pembayaran program sebesar tarif; bila paket harian: `riwayat_program` otomatis tanpa pembayaran program |
| 61a | Info pembayaran mengikuti metode (admin) | Panel info QR/rekening pada form pembayaran admin | Buka form verifikasi pendaftaran, input langsung, atau pembayaran program; ganti metode `QRIS`, `Transfer Bank`, `Tunai` | Metode `QRIS` menampilkan panel gambar QR; metode `Transfer Bank` menampilkan panel nama bank, nomor rekening, atas nama, dan tombol salin; metode `Tunai` menyembunyikan panel info |
| 62 | Verifikasi online – siswa lama | Memverifikasi pendaftaran online siswa lama | Buka detail pendaftaran online kategori lama (`menunggu_pembayaran`) dengan pilihan paket, isi metode & tanggal, verifikasi | `id_siswa` tertaut ke siswa lama (tidak membuat siswa baru); pembayaran terverifikasi sebesar biaya lama (Rp 25.000); status menjadi `terverifikasi`; kode siswa pendaftaran tetap kode lama; untuk setiap program pada `pendaftaran_program`, `riwayat_program` dibuat (bila belum ada); paket semester membuat satu pembayaran program sebesar tarif pada program utama, program tambahan tanpa biaya tambahan |
| 62a | Verifikasi online – siswa lama multi-program | Memverifikasi pendaftaran siswa lama dengan 2 program paket semester | Kirim pendaftaran online siswa lama dengan 2 program paket semester, lalu verifikasi dari detail admin | 2 `riwayat_program` dibuat untuk program terpilih (program tambahan tarif Rp 0 bila baru); pembayaran pendaftaran Rp 25.000 + satu pembayaran program Rp 500.000 (total Rp 525.000); detail menampilkan kedua program, total Rp 525.000, dan tautan detail untuk tiap program |
| 62b | Verifikasi online – tidak duplikat riwayat/pembayaran | Memverifikasi pendaftaran untuk program yang sudah pernah diambil siswa pada periode yang sama | Siswa lama yang sudah punya `riwayat_program` terverifikasi untuk program X mendaftar lagi dengan program X (paket semester), lalu verifikasi | `riwayat_program` untuk X tidak dibuat ulang (tetap 1 baris); karena riwayat X sudah punya pembayaran terverifikasi, tidak dibuat pembayaran program ganda; pembayaran pendaftaran tetap tercatat |
| 63 | Verifikasi online – ulang | Memverifikasi pendaftaran yang sudah diproses | Kirim ulang form verifikasi pada pendaftaran `terverifikasi` | Ditolak dengan pesan "Pendaftaran ini sudah diproses sebelumnya (status saat ini: terverifikasi)"; tidak ada siswa atau pembayaran ganda |
| 64 | Verifikasi online – validasi | Metode / tanggal tidak valid | Metode `giro`; atau tanggal kosong; atau tanggal besok | Pesan "Metode pembayaran wajib dipilih." / "Tanggal pembayaran tidak valid." / "Tanggal pembayaran tidak boleh melebihi hari ini."; status tetap `menunggu_pembayaran` |
| 65 | Pembatalan | Membatalkan pendaftaran menunggu pembayaran | Buka detail pendaftaran `menunggu_pembayaran`, isi alasan `Tidak ada pembayaran`, klik **Batalkan** | Status menjadi `dibatalkan`; alasan tersimpan pada `catatan`; flash "Pendaftaran ... telah dibatalkan."; log `batalkan_pendaftaran` tercatat |
| 66 | Pembatalan | Membatalkan pendaftaran terverifikasi | Coba batalkan pendaftaran berstatus `terverifikasi` | Ditolak dengan pesan "Hanya pendaftaran berstatus menunggu pembayaran yang dapat dibatalkan."; status tidak berubah |
| 67 | Verifikasi online | Memverifikasi pendaftaran yang dibatalkan | Coba verifikasi pendaftaran `dibatalkan` | Ditolak "Pendaftaran ini sudah diproses sebelumnya (status saat ini: dibatalkan)"; tidak ada data berubah |
| 68 | Cetak bukti pendaftaran | Menampilkan bukti siap cetak | Klik **Cetak Bukti** pada detail pendaftaran | Halaman cetak menampilkan kop bimbel, nomor pendaftaran, data pendaftar, periode, rincian biaya pendaftaran + paket, total tagihan awal, status, waktu verifikasi, pembayaran pendaftaran & program; tombol cetak berfungsi; elemen navigasi admin tidak tercetak |
| 69 | Detail pendaftaran | ID tidak ditemukan | Buka `/admin/pendaftaran/detail.php?id=99999` | Halaman "Data tidak ditemukan" yang ramah (HTTP 404), tanpa pesan error SQL |

---

## E. Siswa

| No | Fitur | Skenario | Masukan | Hasil yang diharapkan |
|---|---|---|---|---|
| 70 | Daftar siswa | Tampil dengan paginasi | Buka menu **Siswa** | Tabel memuat kode siswa, nama, jenjang, wali/no HP, status, aksi; maksimal 10 baris per halaman; paginasi berfungsi |
| 71 | Pencarian siswa | Cari berdasarkan nama/kode/no HP | Isi `Aisyah` atau `REC20260001`, klik Cari | Hanya siswa yang cocok yang tampil |
| 72 | Filter status siswa | Memfilter siswa nonaktif | Pilih status `nonaktif`, klik Filter | Hanya siswa berstatus nonaktif yang tampil |
| 73 | Tambah siswa | Menambah siswa valid | Isi biodata lengkap valid (nama, JK, tempat/tanggal lahir, alamat, jenjang, asal sekolah, wali, no HP), simpan | Siswa tersimpan dengan kode otomatis `REC` + tahun + 4 digit, status `aktif`; flash "Siswa berhasil ditambahkan dengan kode ..."; log `tambah_siswa` tercatat |
| 74 | Tambah siswa – validasi | Field wajib kosong | Kosongkan nama, jenis kelamin, alamat, dan no HP wali, simpan | Pesan error "Nama wajib diisi (2-100 karakter).", "Jenis kelamin wajib dipilih (Laki-laki atau Perempuan).", "Alamat wajib diisi.", "No HP wali wajib diisi."; tidak tersimpan |
| 75 | Tambah siswa – validasi | No HP tidak valid & tanggal lahir masa depan | No HP `12ab`, tanggal lahir tanggal besok | Pesan "No HP wali tidak valid (9-15 digit angka)." dan "Tanggal lahir tidak boleh melewati tanggal hari ini."; tidak tersimpan |
| 76 | Edit siswa | Mengubah data siswa | Ubah nama/alamat/no HP menjadi nilai valid, simpan | Data berubah; flash "Data siswa berhasil diperbarui."; log `ubah_siswa` tercatat |
| 77 | Detail siswa | Menampilkan seluruh riwayat siswa | Buka detail siswa (mis. `REC20260001`) | Tampil biodata lengkap, tabel riwayat pendaftaran, tabel program per periode, dan tabel pembayaran siswa |
| 78 | Nonaktifkan siswa | Menonaktifkan siswa aktif | Klik **Nonaktifkan** pada siswa aktif | Status menjadi `nonaktif` (baris tidak dihapus); flash "... berhasil dinonaktifkan."; log `nonaktifkan_siswa` tercatat; siswa tidak dapat dipilih untuk program baru, pendaftaran langsung, maupun pendaftaran online siswa lama |
| 79 | Aktifkan siswa | Mengaktifkan kembali siswa | Klik **Aktifkan** pada siswa nonaktif | Status kembali `aktif`; log `aktifkan_siswa` tercatat; siswa dapat dipilih kembali |
| 80 | Detail siswa | ID tidak ditemukan | Buka `/admin/siswa/detail.php?id=99999` | Halaman "Data tidak ditemukan" yang ramah (HTTP 404) |

---

## F. Pengajar

| No | Fitur | Skenario | Masukan | Hasil yang diharapkan |
|---|---|---|---|---|
| 81 | Daftar pengajar | Tampil, cari, paginasi | Buka menu **Pengajar**; cari `Rina` | Tabel pengajar tampil dengan pencarian dan paginasi; hanya baris yang cocok yang tampil saat mencari |
| 82 | Tambah pengajar | Data valid | Nama `Pengajar Uji`, bidang `Bahasa Inggris`, pendidikan `S1 Pendidikan Bahasa Inggris`, no HP `08123456789`, simpan | Tersimpan; flash "Pengajar berhasil ditambahkan."; log `tambah_pengajar` tercatat |
| 83 | Tambah pengajar – validasi | Data tidak valid | Nama kosong, bidang kosong, no HP `abc` | Pesan "Nama pengajar wajib diisi (maksimal 100 karakter).", "Bidang wajib dipilih (Bahasa Inggris atau Umum).", "No. HP tidak valid (9-15 digit angka)."; tidak tersimpan |
| 84 | Edit pengajar | Mengubah data valid | Ubah nama/bidang/no HP, simpan | Data berubah; flash "Data pengajar berhasil diperbarui."; log `ubah_pengajar` tercatat |
| 85 | Status pengajar | Nonaktifkan / aktifkan | Klik **Nonaktifkan** lalu **Aktifkan** | Status berubah sesuai aksi; flash menampilkan status baru; log `ubah_status_pengajar` tercatat |
| 86 | Hapus pengajar | Pengajar belum dipakai kelas | Hapus pengajar yang tidak mengampu kelas mana pun | Pengajar terhapus; flash "Pengajar berhasil dihapus."; log `hapus_pengajar` tercatat |
| 87 | Hapus pengajar | Pengajar masih dipakai kelas | Hapus pengajar yang mengampu kelas (mis. Rinawaty) | Ditolak: "Pengajar tidak dapat dihapus karena masih dipakai pada kelas. Nonaktifkan saja."; data tetap ada |
| 88 | Hapus pengajar | ID tidak ditemukan | Kirim aksi hapus dengan ID yang tidak ada | Flash "Data pengajar tidak ditemukan."; tidak ada perubahan |

---

## G. Program

| No | Fitur | Skenario | Masukan | Hasil yang diharapkan |
|---|---|---|---|---|
| 89 | Daftar program | Tampil, cari, paginasi | Buka menu **Program**; cari `Bahasa` | Tabel program tampil; pencarian dan paginasi berfungsi |
| 90 | Tambah program | Data valid | Nama `TOEFL Preparation`, deskripsi `Kelas persiapan TOEFL`, simpan | Tersimpan; flash "Program berhasil ditambahkan."; log `tambah_program` tercatat |
| 91 | Tambah program – validasi | Nama kosong | Nama dikosongkan, simpan | Pesan "Nama program wajib diisi (maksimal 100 karakter)."; tidak tersimpan |
| 92 | Tambah program – duplikat | Nama program sudah ada | Nama `Bahasa Inggris`, simpan | Pesan "Nama program sudah ada. Gunakan nama lain."; tidak tersimpan |
| 93 | Edit & status program | Ubah data dan nonaktifkan | Ubah deskripsi lalu simpan; klik **Nonaktifkan** | Perubahan tersimpan; log `ubah_program` dan `ubah_status_program` tercatat; program nonaktif tidak tampil di beranda dan tidak dapat dipilih di form Program Siswa |
| 94 | Hapus program | Program belum dipakai | Hapus program `TOEFL Preparation` (belum punya kelas/riwayat) | Program terhapus; flash "Program berhasil dihapus."; log `hapus_program` tercatat |
| 95 | Hapus program | Program masih dipakai | Hapus program `Bahasa Inggris` (dipakai kelas/riwayat) | Ditolak: "Program tidak dapat dihapus karena masih dipakai pada kelas atau program siswa. Nonaktifkan saja."; data tetap ada |

---

## H. Tarif

| No | Fitur | Skenario | Masukan | Hasil yang diharapkan |
|---|---|---|---|---|
| 96 | Halaman tarif | Menampilkan 4 kombinasi tarif | Buka menu **Tarif** | Tampil 4 baris: reguler/semester Rp 500.000, privat/semester Rp 1.000.000, reguler/harian Rp 25.000, privat/harian Rp 45.000 beserta keterangan masing-masing |
| 97 | Ubah tarif | Mengubah harga valid | Ubah reguler/semester menjadi `550000`, simpan | Flash "Tarif berhasil diperbarui: Reguler/semester: Rp 500.000 -> Rp 550.000"; harga di database berubah; log `ubah_tarif` tercatat dengan rincian perubahan |
| 98 | Ubah tarif – validasi | Harga tidak valid | Isi harga kosong / `-100` / `abc`, simpan | Pesan "Harga untuk ... tidak valid."; tidak ada tarif yang berubah |
| 99 | Ubah tarif | Simpan tanpa perubahan | Langsung klik **Simpan Tarif** | Flash "Tidak ada perubahan tarif."; tidak ada log `ubah_tarif` baru |
| 100 | Ubah tarif – validasi | Keterangan terlalu panjang | Isi keterangan lebih dari 100 karakter | Pesan "Keterangan tarif maksimal 100 karakter."; tidak tersimpan |
| 101 | Tarif tersalin | Perubahan tarif tidak mengubah riwayat lama | Ubah tarif reguler/semester, lalu lihat riwayat program siswa yang sudah ada dan buat riwayat baru | `riwayat_program.tarif` yang lama tidak berubah; riwayat baru memakai tarif terbaru |

---

## I. Kelas

| No | Fitur | Skenario | Masukan | Hasil yang diharapkan |
|---|---|---|---|---|
| 102 | Daftar kelas | Tampil, filter periode, cari | Buka menu **Kelas**; pilih periode 1; cari `English` | Tabel kelas tampil; filter periode dan pencarian kelas/program/pengajar berfungsi |
| 103 | Tambah kelas | Data valid | Periode `2026/2027 Ganjil`, program `Bahasa Inggris`, pengajar `Rinawaty, M.Pd`, nama `English Test Kelas`, jenjang `SD`, jenis kelas `reguler`, hari `Senin`, jam `15:00`–`16:30`, kapasitas `12`, simpan | Tersimpan; flash "Kelas berhasil ditambahkan."; log `tambah_kelas` tercatat |
| 104 | Tambah kelas – validasi | Field wajib kosong | Kosongkan periode, program, nama kelas, jenjang, jenis kelas, simpan | Pesan "Periode wajib dipilih.", "Program wajib dipilih.", "Nama kelas wajib diisi (maksimal 100 karakter).", "Jenjang wajib dipilih.", "Jenis kelas wajib dipilih (reguler atau privat)." |
| 105 | Tambah kelas – validasi | Jam selesai lebih kecil dari jam mulai | Jam mulai `15:00`, jam selesai `14:00` | Pesan "Jam selesai harus lebih besar dari jam mulai."; tidak tersimpan |
| 106 | Tambah kelas – validasi | Format jam salah | Jam mulai `25:99` | Pesan "Format jam mulai tidak valid."; tidak tersimpan |
| 107 | Tambah kelas – validasi | Kapasitas tidak valid | Kapasitas `0` atau `abc` | Pesan "Kapasitas harus berupa angka 1-9999."; tidak tersimpan |
| 108 | Edit kelas | Mengubah data valid | Ubah nama/hari/jam/kapasitas, simpan | Data berubah; flash "Kelas berhasil diperbarui."; log `ubah_kelas` tercatat |
| 109 | Status kelas | Nonaktifkan / aktifkan | Klik **Nonaktifkan** lalu **Aktifkan** | Status berubah; log `ubah_status_kelas` tercatat; kelas nonaktif tidak dapat dipilih saat memilihkan program siswa |
| 110 | Hapus kelas | Kelas belum dipakai riwayat | Hapus kelas `English Test Kelas` | Terhapus; flash "Kelas berhasil dihapus."; log `hapus_kelas` tercatat |
| 111 | Hapus kelas | Kelas masih dipakai riwayat program | Hapus kelas `English Kids A` yang dipakai program siswa | Ditolak: "Kelas tidak dapat dihapus karena sudah dipakai pada program siswa. Nonaktifkan saja."; data tetap ada |

---

## J. Periode

| No | Fitur | Skenario | Masukan | Hasil yang diharapkan |
|---|---|---|---|---|
| 112 | Daftar periode | Tampil | Buka menu **Periode** | Tabel periode menampilkan tahun ajaran, semester, tanggal mulai/selesai, status aktif, dan aksi |
| 113 | Tambah periode | Data valid | Tahun ajaran `2027/2028`, semester `Ganjil`, tanggal mulai `2027-07-01`, tanggal selesai `2027-12-31`, simpan | Tersimpan (nonaktif); flash "Periode berhasil ditambahkan."; log `tambah_periode` tercatat |
| 114 | Tambah periode – validasi | Format tahun ajaran salah | Tahun ajaran `2027-2028` atau `2027` | Pesan "Tahun ajaran harus berformat 2026/2027."; tidak tersimpan |
| 115 | Tambah periode – validasi | Semester tidak valid | Kirim `semester=Semester1` (alat uji HTTP) | Pesan "Semester wajib dipilih (Ganjil atau Genap)."; tidak tersimpan |
| 116 | Tambah periode – duplikat | Kombinasi tahun + semester sudah ada | Tahun ajaran `2026/2027`, semester `Ganjil` | Pesan "Periode dengan tahun ajaran dan semester tersebut sudah ada."; tidak tersimpan |
| 117 | Tambah periode – validasi | Tanggal selesai lebih awal dari tanggal mulai | Mulai `2027-06-01`, selesai `2027-01-01` | Pesan "Tanggal selesai tidak boleh lebih awal dari tanggal mulai."; tidak tersimpan |
| 118 | Aktifkan periode | Mengaktifkan periode lain | Klik **Aktifkan** pada periode `2027/2028 Ganjil` | Periode tersebut `aktif=1` dan seluruh periode lain otomatis `aktif=0` (hanya satu aktif); flash "Periode 2027/2028 Ganjil sekarang aktif."; log `aktifkan_periode` tercatat |
| 119 | Hapus periode | Periode aktif | Coba hapus periode yang sedang aktif | Ditolak: "Periode aktif tidak boleh dihapus. Aktifkan periode lain terlebih dahulu." |
| 120 | Hapus periode | Periode sudah dipakai | Hapus periode nonaktif yang memiliki kelas/pendaftaran/riwayat program | Ditolak: "Periode tidak dapat dihapus karena sudah dipakai pada kelas, pendaftaran, atau program siswa." |
| 121 | Hapus periode | Periode belum dipakai | Hapus periode `2027/2028 Ganjil` yang baru dibuat dan belum punya relasi | Terhapus; flash "Periode berhasil dihapus."; log `hapus_periode` tercatat |

---

## K. Program Siswa (Riwayat Program)

| No | Fitur | Skenario | Masukan | Hasil yang diharapkan |
|---|---|---|---|---|
| 122 | Daftar program siswa | Tampil, filter, cari | Buka menu **Program Siswa**; filter periode 1, program `Bahasa Inggris`, status `aktif`; cari nama/kode siswa | Tabel program siswa tampil; filter periode/program/status dan pencarian bekerja; paginasi 10 baris |
| 123 | Pilih program – valid | Memilihkan program untuk siswa eligible | Klik **Pilih Program**; pilih periode 1; pilih siswa yang punya pendaftaran terverifikasi di periode 1; program `Bahasa Inggris`; jenis kelas `reguler`; paket `semester`; kelas `English Kids A`; tanggal mulai valid; status `aktif`; simpan | Tersimpan; `riwayat_program.tarif` = `500000` (disalin dari tabel `tarif`); flash menyebut tarif `Rp 500.000`; log `pilih_program` tercatat |
| 124 | Pilih program – tidak eligible | Siswa tanpa pendaftaran terverifikasi di periode terpilih | Kirim `id_siswa` siswa yang tidak punya pendaftaran terverifikasi di periode terpilih | Pesan "Siswa belum memiliki pendaftaran yang terverifikasi pada periode ..."; tidak tersimpan |
| 125 | Pilih program – siswa nonaktif | Siswa berstatus nonaktif | Nonaktifkan siswa, lalu kirim form program untuk siswa tersebut | Siswa nonaktif tidak muncul di pilihan siswa eligible; bila dipaksa POST ditolak "Siswa berstatus nonaktif. Aktifkan kembali sebelum memilihkan program." |
| 126 | Pilih program – duplikat | Program sama untuk siswa & periode yang sama | Pilih program yang sudah pernah diambil siswa tersebut pada periode yang sama | Pesan "Siswa ini sudah terdaftar pada program tersebut di periode yang sama." (atau pesan duplikat serupa); tidak ada baris ganda |
| 127 | Pilih program – kelas | Kelas dari periode berbeda | Pilih kelas milik periode lain | Pesan "Kelas yang dipilih tidak berada pada periode tersebut."; tidak tersimpan |
| 128 | Pilih program – kelas | Jenis kelas kelas tidak sesuai | Jenis kelas `reguler` tetapi memilih kelas `privat` | Pesan "Kelas yang dipilih tidak sesuai dengan jenis kelas (reguler/privat)."; tidak tersimpan |
| 129 | Pilih program – kelas | Kelas nonaktif | Pilih kelas yang sudah dinonaktifkan | Pesan "Kelas yang dipilih berstatus nonaktif."; tidak tersimpan |
| 130 | Pilih program – validasi | Field wajib kosong / nilai tidak valid | Kirim tanpa periode/siswa/program/jenis/paket; atau `status=libur`; atau `tanggal_mulai=2026-02-30` | Pesan "Periode wajib dipilih.", "Siswa wajib dipilih.", "Program wajib dipilih.", "Jenis kelas wajib dipilih.", "Paket wajib dipilih.", "Status program tidak valid.", "Tanggal mulai tidak valid." sesuai field yang salah |
| 131 | Edit program siswa | Ubah status, catatan, tanggal mulai | Ubah status menjadi `selesai`, isi catatan, ubah tanggal mulai valid, simpan | Tersimpan; flash "Data program siswa berhasil diperbarui."; log `ubah_program_siswa` tercatat |
| 132 | Edit program siswa – validasi | Nilai tidak valid | `status=libur`, `tanggal_mulai=abc`, catatan > 255 karakter | Pesan "Status program tidak valid." / "Tanggal mulai tidak valid." / "Catatan maksimal 255 karakter."; tidak tersimpan |
| 133 | Detail program siswa | Menampilkan info & pembayaran | Buka detail riwayat program | Tampil data siswa, periode, program, kelas, jenis/paket, tarif, total dibayar, sisa tagihan, daftar pembayaran, serta tombol aksi (edit, catat pembayaran, hapus bila memenuhi syarat) |
| 134 | Hapus program siswa | Belum ada pembayaran | Hapus riwayat program yang belum memiliki pembayaran | Terhapus; flash "Program siswa berhasil dihapus."; log `hapus_program_siswa` tercatat |
| 135 | Hapus program siswa | Sudah ada pembayaran | Coba hapus riwayat program yang sudah memiliki pembayaran | Ditolak: "Program siswa tidak dapat dihapus karena sudah memiliki catatan pembayaran..."; data tetap ada |

---

## L. Pembayaran Program & Kuitansi

| No | Fitur | Skenario | Masukan | Hasil yang diharapkan |
|---|---|---|---|---|
| 136 | Daftar pembayaran | Tampil, ringkasan, filter, cari | Buka menu **Pembayaran** | Ringkasan total terverifikasi, total pendaftaran, total program, dan rincian per metode (tunai/transfer/qris) tampil; filter jenis (`pendaftaran`/`program`), filter periode, pencarian no. kuitansi/nama siswa, dan paginasi berfungsi |
| 137 | Catat pembayaran – pilih program | Daftar program siswa yang dapat dibayar | Buka **Catat Pembayaran** | Tabel program siswa tampil dengan kolom siswa, periode, program, kelas, jenis/paket, tarif, dibayar, sisa, status, aksi; pencarian nama/kode siswa berfungsi |
| 138 | Pembayaran semester – cicilan | Membayar sebagian tarif semester | Pilih riwayat reguler/semester tarif Rp 500.000 tanpa pembayaran; isi jumlah `200000`, tanggal hari ini, metode `transfer`, keterangan `Cicilan pertama`; simpan | Tersimpan; kuitansi berpola `KW-YYYYMM-xxxx`; total dibayar Rp 200.000, sisa Rp 300.000; flash sukses menyebut nomor kuitansi; log `pembayaran_program` tercatat |
| 139 | Pembayaran semester – pelunasan | Melunasi sisa tagihan | Pada riwayat yang sama, isi jumlah `300000`, metode `tunai`, simpan | Tersimpan; total dibayar Rp 500.000, sisa Rp 0, status tampil **Lunas**; nomor kuitansi berikutnya berurutan |
| 140 | Pembayaran semester – lunas | Menambah pembayaran saat sudah lunas | Buka form pembayaran riwayat yang sudah lunas, lalu paksa kirim POST | Form menandai program sudah lunas; POST ditolak "Program paket semester ini sudah lunas."; tidak ada pembayaran baru |
| 141 | Pembayaran semester – lebih bayar | Jumlah melebihi sisa tagihan | Sisa tagihan Rp 300.000, isi jumlah `350000`, simpan | Pesan "Jumlah pembayaran (Rp 350.000) melebihi sisa tagihan (Rp 300.000)."; tidak tersimpan |
| 142 | Pembayaran – jumlah | Jumlah nol / negatif / kosong / teks | Isi jumlah `0`, `-5000`, kosong, atau `abc`, simpan | Pesan "Jumlah pembayaran wajib diisi dengan angka yang valid dan lebih besar dari nol."; tidak tersimpan |
| 143 | Pembayaran – tanggal bayar | Tanggal bayar di masa depan | Isi tanggal bayar tanggal besok | Pesan "Tanggal pembayaran tidak boleh melebihi hari ini."; tidak tersimpan |
| 144 | Pembayaran – tanggal bayar | Tanggal tidak valid | Isi tanggal `2026-02-30` atau kosong | Pesan "Tanggal pembayaran tidak valid."; tidak tersimpan |
| 145 | Pembayaran – metode | Metode tidak valid | Kirim `metode=giro` atau kosong | Pesan "Metode pembayaran wajib dipilih."; tidak tersimpan |
| 146 | Pembayaran harian – pertemuan | Tanggal pertemuan tidak diisi | Pilih riwayat privat/harian tarif Rp 45.000; kosongkan tanggal pertemuan; simpan | Pesan "Tanggal pertemuan wajib diisi untuk paket harian."; tidak tersimpan |
| 147 | Pembayaran harian – jumlah | Jumlah tidak sama dengan tarif per pertemuan | Isi jumlah `50000` (tarif Rp 45.000), simpan | Pesan "Untuk paket harian, jumlah pembayaran harus sama dengan tarif per pertemuan (Rp 45.000)."; tidak tersimpan |
| 148 | Pembayaran harian – valid | Mencatat pembayaran satu pertemuan | Isi jumlah `45000`, tanggal pertemuan valid, metode `tunai`, simpan | Tersimpan; kuitansi terbit; daftar pertemuan bertambah; ringkasan menampilkan jumlah pertemuan & total dibayar |
| 149 | Pembayaran harian – duplikat | Pertemuan yang sama dicatat dua kali | Catat lagi pembayaran untuk tanggal pertemuan yang sama | Pesan "Pembayaran untuk pertemuan tanggal ... sudah pernah dicatat."; tidak ada baris ganda |
| 150 | Pembayaran – status program | Program berstatus berhenti/pindah | Ubah status riwayat menjadi `berhenti`, lalu coba catat pembayaran | Ditolak: "Program berstatus berhenti, sehingga tidak dapat menerima pembayaran baru."; tidak tersimpan |
| 151 | Pembayaran – keterangan | Keterangan lebih dari 255 karakter | Isi keterangan 300 karakter, simpan | Pesan "Keterangan maksimal 255 karakter."; tidak tersimpan |
| 152 | Pembayaran – ID tidak ada | Riwayat tidak ditemukan | Buka `/admin/pembayaran/tambah.php?id_riwayat=99999` | Halaman "Data tidak ditemukan" yang ramah (HTTP 404) |
| 153 | Nomor kuitansi | Mengikuti bulan tanggal bayar | Catat pembayaran dengan tanggal bayar di bulan sebelumnya (mis. tanggal 1 bulan lalu) | Nomor kuitansi memakai `KW-YYYYMM-` sesuai bulan tanggal bayar, bukan bulan saat input |
| 154 | Cetak kuitansi program | Menampilkan kuitansi program siap cetak | Klik **Cetak Kuitansi** pada pembayaran program | Tampil kop, nomor kuitansi, tanggal bayar, nama siswa, program, jenis/paket, jumlah, metode, "Total Dibayar s.d. Kuitansi Ini", dan sisa tagihan (paket semester); siap dicetak |
| 155 | Cetak kuitansi pendaftaran | Menampilkan kuitansi pendaftaran | Cetak kuitansi pembayaran pendaftaran | Tampil data pendaftaran, nomor pendaftaran, biaya, jumlah dibayar, metode, dan nomor kuitansi |
| 156 | Kuitansi historis | Cetak ulang kuitansi cicilan lama | Setelah pelunasan, cetak ulang kuitansi cicilan pertama | "Total Dibayar s.d. Kuitansi Ini" = Rp 200.000 dan sisa = Rp 300.000 (bukan total terkini Rp 500.000 / Rp 0) |
| 157 | Kuitansi – ID tidak ada | Kuitansi tidak ditemukan | Buka `/admin/pembayaran/cetak.php?id=99999` | Halaman "Data tidak ditemukan" yang ramah (HTTP 404) |

---

## M. Laporan

| No | Fitur | Skenario | Masukan | Hasil yang diharapkan |
|---|---|---|---|---|
| 158 | Laporan pendaftaran | Tanpa filter | Buka menu **Laporan Pendaftaran** | Tabel memuat seluruh pendaftaran; ringkasan jumlah pendaftaran, terverifikasi, menunggu/dibatalkan, total biaya, biaya terverifikasi; deskripsi filter "Semua periode" |
| 159 | Laporan pendaftaran – periode | Filter periode | Pilih periode 2 (tanpa data), lalu periode 1 | Periode 2: empty state "Belum ada data pendaftaran sesuai filter" + deskripsi "Periode 2026/2027 - Genap"; periode 1: hanya pendaftaran periode tersebut |
| 160 | Laporan pendaftaran – tanggal | Rentang tanggal daftar | Isi `dari` dan `sampai` sesuai tanggal pendaftaran | Hanya pendaftaran dalam rentang tanggal tersebut yang tampil; deskripsi filter menampilkan rentang |
| 161 | Laporan pendaftaran – tanggal invalid | Format tanggal salah | `dari=abc&sampai=2026-13-45` | Peringatan "Tanggal awal tidak valid dan diabaikan..." dan "Tanggal akhir tidak valid dan diabaikan..."; filter tanggal diabaikan dan data tetap tampil |
| 162 | Laporan pendaftaran – rentang terbalik | Tanggal awal > tanggal akhir | `dari=2026-12-25&sampai=2026-12-01` | Peringatan "Tanggal awal melebihi tanggal akhir, sehingga rentang tanggal diabaikan."; data tetap tampil |
| 163 | Laporan pendaftaran – cetak | Mode cetak | Tambahkan `?cetak=1` | Kop cetak tampil (nama bimbel, judul laporan, deskripsi filter, "Dicetak: ... Oleh: ..."); otomatis memanggil dialog cetak browser; tanpa paginasi |
| 164 | Laporan pendaftaran – CSV | Export CSV | Klik **Export CSV** (`?aksi=export`) | Terunduh file `laporan_pendaftaran_YYYYMMDD_HHMMSS.csv`; header `Content-Type: text/csv` dan `Content-Disposition: attachment`; isi diawali BOM UTF-8, delimiter `;`, header kolom: No, No. Pendaftaran, Tanggal Daftar, Tahun Ajaran, Semester, Jalur, Kategori, Nama Calon, Jenjang, Kode Siswa, Biaya, Status; seluruh baris sesuai filter |
| 165 | Laporan pendaftaran – CSV | Export dengan filter tanpa data | Export CSV saat filter periode 2 dipilih | File CSV hanya berisi baris header |
| 166 | Laporan – log export | Log aktivitas export | Setelah melakukan export CSV | Log `export_laporan` tercatat dengan keterangan "Export CSV laporan pendaftaran ..." dan tampil di menu Log Aktivitas |
| 167 | Laporan pembayaran | Tanpa filter | Buka menu **Laporan Pembayaran** | Hanya pembayaran berstatus `terverifikasi` yang tampil; ringkasan total pembayaran, total pendaftaran, total program, dan rincian per metode; kolom jenis dan tanggal pertemuan (paket harian) tampil |
| 168 | Laporan pembayaran – filter | Filter periode, tanggal, dan validasi | Filter periode/tanggal; coba juga tanggal `zzz` dan rentang terbalik | Data & ringkasan menyesuaikan filter; tanggal invalid/terbalik memberi peringatan dan diabaikan; filter tanpa data menampilkan empty state |
| 169 | Laporan pembayaran – cetak & CSV | Mode cetak dan export | `?cetak=1` dan `?aksi=export` | Mode cetak: kop + auto print + tanpa paginasi. CSV: kolom No, No. Kuitansi, Tanggal Bayar, Tanggal Pertemuan, Jenis, Nama Siswa, Tahun Ajaran, Semester, Metode, Jumlah, Status; hanya baris terverifikasi sesuai filter; log `export_laporan` tercatat |
| 170 | Laporan program siswa | Tanpa filter | Buka menu **Laporan Program** | Tabel memuat semua program siswa dengan tarif, total dibayar, sisa tagihan (paket semester), badge **Lunas** untuk yang lunas; ringkasan total tarif, total dibayar, tunggakan, dan jumlah paket semester lunas |
| 171 | Laporan program siswa – filter | Filter periode/program/status | Pilih program tertentu; pilih status `berhenti`; coba `id_program=999` | Hanya baris yang cocok tampil; status tanpa data menampilkan empty state; program tidak dikenal diabaikan dan filter lain tetap bekerja |
| 172 | Laporan program siswa – cetak & CSV | Mode cetak dan export | `?cetak=1` dan `?aksi=export` (dengan & tanpa filter program) | Mode cetak: kop + auto print. CSV: kolom No, Kode Siswa, Nama Siswa, Tahun Ajaran, Semester, Program, Jenis Kelas, Paket, Tarif, Total Dibayar, Sisa Tagihan (Semester), Status; sisa semester lunas = 0; baris paket harian sisa kosong; log `export_laporan` tercatat |

---

## N. Pengaturan

| No | Fitur | Skenario | Masukan | Hasil yang diharapkan |
|---|---|---|---|---|
| 173 | Halaman pengaturan | Tampil lengkap | Buka menu **Pengaturan** | Form berisi nama bimbel, alamat, kontak WA 1 & 2, biaya pendaftaran baru & lama, nama bank, nomor rekening, atas nama, unggah QR, dan pratinjau QR (bila sudah ada) |
| 174 | Simpan pengaturan | Data valid | Ubah biaya baru `60000`, biaya lama `30000`, bank `Bank BRI`, norek `0123456789`, atas nama `Rina`, kontak valid; simpan | Flash "Pengaturan berhasil disimpan."; database berubah; log `ubah_pengaturan` tercatat; pendaftaran online baru memakai biaya terbaru |
| 175 | Pengaturan – validasi | Biaya tidak valid | Biaya pendaftaran `-100` atau `abc` | Pesan "... harus berupa angka bulat rupiah (tanpa titik/koma)."; tidak tersimpan |
| 176 | Pengaturan – validasi | Kontak WA tidak valid | `kontak_wa_1=12345` atau `abc` | Pesan "Kontak WA 1 tidak valid (9-15 digit angka)."; tidak tersimpan |
| 177 | Pengaturan – validasi | Nama kosong / alamat terlalu panjang | Nama bimbel kosong; atau alamat > 255 karakter | Pesan "Nama bimbel wajib diisi (maksimal 150 karakter)." / "Alamat maksimal 255 karakter."; tidak tersimpan |
| 178 | Pengaturan – validasi | Data bank terlalu panjang | Nama bank > 100 karakter; nomor rekening > 50 karakter | Pesan "Nama bank / atas nama maksimal 100 karakter." / "Nomor rekening maksimal 50 karakter."; tidak tersimpan |
| 179 | Unggah QR – JPG | Gambar JPG valid ≤ 2 MB | Unggah file `.jpg` berukuran < 2 MB, simpan | Berkas tersimpan di folder `uploads/` dengan nama acak; `pengaturan.qr_pembayaran` berisi nama berkas; pratinjau QR tampil; log `unggah_qr` tercatat |
| 180 | Unggah QR – PNG | Gambar PNG valid ≤ 2 MB | Unggah file `.png` berukuran < 2 MB, simpan | Berkas tersimpan dengan nama acak; QR tampil di pratinjau dan di halaman sukses publik |
| 181 | Unggah QR – ukuran | Berkas melebihi 2 MB | Unggah gambar berukuran ± 3 MB | Pesan "Ukuran gambar QR maksimal 2 MB."; QR lama tidak berubah |
| 182 | Unggah QR – format | Ekstensi/isi bukan JPG/PNG | Unggah `.php`, `.gif`, atau file teks yang diberi nama `.jpg` | Pesan "Gambar QR hanya boleh berformat JPG atau PNG." atau "Isi berkas bukan gambar JPG/PNG yang valid."; berkas tidak tersimpan |
| 183 | Hapus QR | Menghapus gambar QR | Klik **Hapus QR** (atau **Sembunyikan QR** untuk QR default folder `QR/`) | Berkas terhapus dari `uploads/`; `qr_pembayaran` dikosongkan; `qr_folder_fallback=0`; log `hapus_qr` tercatat; halaman sukses tidak menampilkan QR |
| 184 | Integrasi pengaturan | Instruksi pembayaran di halaman sukses | Setelah mengisi bank & mengunggah QR, lakukan pendaftaran online baru; pilih metode QRIS lalu No Rekening | Pilihan **QRIS** menampilkan gambar QR pembayaran; pilihan **No Rekening** menampilkan nama bank, nomor rekening, atas nama, dan tombol salin |
| 184a | Halaman Notifikasi Telegram | Status bot & token | Buka menu **Notifikasi Telegram** | Kartu status menampilkan badge **Terhubung**, nama bot, tautan `@bimbelrec_bot`; token tersamar (tidak tampil utuh); form sakelar aktif/nonaktif, textarea Chat ID, tombol **Simpan**, **Deteksi Chat ID**, **Kirim Pesan Uji**, dan panduan mengirim `/start`; menu sidebar **Notifikasi Telegram** aktif |
| 184b | Simpan chat tujuan Telegram | Validasi & simpan | Isi Chat ID `abc` lalu Simpan; lalu isi `123456789` (atau beberapa ID dipisah baris baru) dan Simpan; matikan sakelar lalu Simpan | Input tidak valid memberi pesan "Chat ID / username tidak valid..." dan tidak tersimpan; input valid tersimpan di `pengaturan.telegram_chat_ids` (koma) dan `telegram_notif_aktif=1`; flash "Pengaturan notifikasi Telegram berhasil disimpan."; log `ubah_pengaturan` tercatat; tanpa centang sakelar → `telegram_notif_aktif=0`; kartu ringkasan di halaman Pengaturan sesuai |
| 184c | Deteksi & tambah chat Telegram | Mengambil chat dari bot | Kirim `/start` ke @bimbelrec_bot dari akun Telegram admin, lalu klik **Deteksi Chat ID**; klik **Tambahkan** pada chat yang muncul; bila belum ada chat, klik Deteksi lagi | Tanpa pembaruan: flash peringatan "Belum ada chat yang terdeteksi..."; setelah `/start`: tabel Chat Terdeteksi menampilkan nama, Chat ID, tipe, pesan terakhir; klik Tambahkan menyimpan chat ID ke `telegram_chat_ids` dan flash "Chat ... ditambahkan ke daftar tujuan."; chat yang sudah ada tidak terduplikasi |
| 184d | Kirim pesan uji Telegram | Uji koneksi bot | Dengan Chat ID tersimpan, klik **Kirim Pesan Uji**; ulangi dengan Chat ID palsu `123456789` | Chat valid menerima pesan "Uji Notifikasi — Bimbel REC" bertanggal WIB; flash "Pesan uji Telegram terkirim ke 1 chat." dan log `uji_telegram`; Chat ID tidak valid menerima pesan galat dari Telegram (mis. "chat not found") yang ditampilkan di halaman tanpa error fatal; tanpa Chat ID tersimpan muncul pesan agar mendeteksi/mengisi Chat ID dulu |
| 184e | Notifikasi pendaftaran online ke Telegram | Integrasi penuh dengan pendaftaran publik | Dengan sakelar aktif & Chat ID valid, kirim pendaftaran online baru (siswa baru maupun siswa lama, 1 atau beberapa program); ulangi saat sakelar nonaktif; ulangi dengan Chat ID tidak valid | Chat tujuan menerima pesan berisi nomor pendaftaran, nama calon, HP wali, daftar program, jenis kelas & paket, total dibayar saat daftar, waktu daftar, status, dan tautan detail admin; halaman sukses & data `pendaftaran`/`pendaftaran_program` tetap normal (waktu kirim wajar); saat nonaktif tidak ada pesan; bila pengiriman gagal (chat ID salah/tanpa internet) pendaftaran tetap tersimpan dan pengguna tetap diarahkan ke halaman sukses |

---

## O. Log Aktivitas

| No | Fitur | Skenario | Masukan | Hasil yang diharapkan |
|---|---|---|---|---|
| 185 | Halaman log | Tampil & paginasi | Buka menu **Log Aktivitas** | Tabel memuat waktu, admin, aksi (label ramah), data (tabel #id), keterangan, IP; 10 baris per halaman; navigasi halaman berfungsi; halaman di luar jangkauan menampilkan halaman terakhir tanpa error |
| 186 | Filter aksi | Memfilter aksi tertentu | Pilih aksi `Login`, klik Filter; lalu coba aksi yang tidak dikenal | Hanya log beraksi Login yang tampil; aksi tidak dikenal diabaikan (tampil semua) |
| 187 | Pencarian log | Cari keterangan/admin/IP | Cari nomor kuitansi (mis. `KW-202612-0004`), nama admin `Ana`, atau alamat IP | Hanya baris yang cocok yang tampil |
| 188 | Filter tanggal log | Rentang tanggal & validasi | Isi `dari`/`sampai` sesuai tanggal aktivitas; coba tanggal lampau tanpa data; coba tanggal invalid dan rentang terbalik | Tanggal aktivitas menampilkan baris terkait; tanggal lampau menampilkan empty state "Belum ada aktivitas yang tercatat sesuai filter."; tanggal invalid/terbalik memberi peringatan dan filter diabaikan |
| 189 | Log tindakan penting | Mencatat aksi admin | Lakukan: login, verifikasi pendaftaran, pembatalan pendaftaran, tambah/ubah/nonaktifkan siswa, hapus master data, ubah tarif, pilih program, ubah program siswa, hapus program siswa, pembayaran program, ubah pengaturan, unggah/hapus QR, export laporan, logout | Setiap tindakan tercatat di `log_aktivitas` dengan kode aksi dan label yang sesuai, lalu tampil di halaman Log Aktivitas |
| 190 | Log aktivitas publik | Mencatat aktivitas pengunjung | Lakukan pendaftaran online, cek kode siswa, dan kirim form dengan honeypot terisi | Log `daftar_online`, `cek_kode`, dan `daftar_online_spam` tercatat dengan `id_admin` NULL; di halaman log tampil sebagai "Publik / Sistem" beserta IP pengunjung |

---

## Ringkasan Cakupan

| Modul | Nomor Skenario | Jumlah |
|---|---|---|
| Halaman publik & pendaftaran online | 1–26 (termasuk 5a–5f, 11a–11c, 20a–20b) | 37 |
| Autentikasi, hak akses & keamanan | 27–44 (termasuk 32a) | 19 |
| Dashboard | 45–46 | 2 |
| Pendaftaran (admin) | 47–69 (termasuk 47a, 52a–52c, 53a, 61a, 62a–62b) | 31 |
| Siswa | 70–80 | 11 |
| Pengajar | 81–88 | 8 |
| Program | 89–95 | 7 |
| Tarif | 96–101 | 6 |
| Kelas | 102–111 | 10 |
| Periode | 112–121 | 10 |
| Program siswa | 122–135 | 14 |
| Pembayaran program & kuitansi | 136–157 | 22 |
| Laporan | 158–172 | 15 |
| Pengaturan | 173–184 (termasuk 184a–184e) | 17 |
| Log aktivitas | 185–190 | 6 |
| **Total** | | **215** |
