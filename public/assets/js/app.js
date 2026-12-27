/**
 * JavaScript aplikasi Bimbel REC.
 * Hanya interaksi ringan: konfirmasi, auto-hide alert, form pendaftaran.
 */
(function () {
    'use strict';

    // Konfirmasi untuk tombol/link berbahaya.
    document.addEventListener('click', function (event) {
        var el = event.target.closest('[data-confirm]');
        if (!el) {
            return;
        }
        var pesan = el.getAttribute('data-confirm') || 'Yakin melanjutkan?';
        if (!window.confirm(pesan)) {
            event.preventDefault();
            event.stopPropagation();
        }
    });

    // Alert hilang otomatis setelah 6 detik.
    document.querySelectorAll('.alert.alert-dismissible').forEach(function (alertEl) {
        window.setTimeout(function () {
            if (window.bootstrap && bootstrap.Alert) {
                bootstrap.Alert.getOrCreateInstance(alertEl).close();
            }
        }, 6000);
    });

    // Form pendaftaran publik: tampilkan field sesuai kategori.
    var formDaftar = document.getElementById('formDaftar');
    if (formDaftar) {
        var radios = formDaftar.querySelectorAll('input[name="kategori"]');
        var blokBaru = document.getElementById('blokBaru');
        var blokLama = document.getElementById('blokLama');

        // Ringkasan biaya pendaftaran + paket (form publik dan form admin).
        var ringkasan = document.getElementById('ringkasanBiaya');
        var dataTarifEl = document.getElementById('dataTarifPaket');
        var tarifMap = {};
        if (dataTarifEl) {
            try {
                tarifMap = JSON.parse(dataTarifEl.textContent || '{}') || {};
            } catch (e) {
                tarifMap = {};
            }
        }
        var biayaPendaftaranDasar = ringkasan ? parseFloat(ringkasan.dataset.biayaPendaftaran || '0') : 0;
        var formatRupiah = function (angka) {
            return 'Rp ' + Math.round(angka).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        };

        var syncPaketBiaya = function () {
            if (!ringkasan) { return; }
            var kat = formDaftar.querySelector('input[name="kategori"]:checked');
            var kategori = kat ? kat.value : 'baru';
            var biayaDasar = biayaPendaftaranDasar;
            if (kat && kat.dataset.biaya) {
                biayaDasar = parseFloat(kat.dataset.biaya) || 0;
            }

            var jenisEl = document.getElementById('jenis_kelas');
            var paketEl = formDaftar.querySelector('input[name="paket"]:checked');
            var jenis = jenisEl ? jenisEl.value : '';
            var paket = paketEl ? paketEl.value : '';
            var jumlahProgram = formDaftar.querySelectorAll('input[name="id_program[]"]:checked').length;
            var harga = tarifMap[jenis + '|' + paket] || 0;
            // Pilihan lebih dari satu program tidak menambah biaya paket.
            var biayaPaket = (paket === 'semester' && jumlahProgram > 0) ? harga : 0;
            var total = biayaDasar + biayaPaket;

            var elPaket = document.getElementById('biayaPaket');
            var elTotal = document.getElementById('totalAwal');
            var elLabel = document.getElementById('labelPaket');
            var elCatatan = document.getElementById('catatanPaket');
            var elDasar = document.getElementById('biayaDasarTampil');
            if (elDasar) { elDasar.textContent = formatRupiah(biayaDasar); }
            if (elPaket) { elPaket.textContent = formatRupiah(biayaPaket); }
            if (elTotal) { elTotal.textContent = formatRupiah(total); }
            if (elLabel) {
                elLabel.textContent = paket ? (paket.charAt(0).toUpperCase() + paket.slice(1)) : '';
            }
            if (elCatatan) {
                if (jumlahProgram === 0) {
                    elCatatan.textContent = 'Pilih minimal satu program belajar. Paket semester: biaya pendaftaran + biaya paket (tanpa biaya tambahan untuk program lain) dibayar sekaligus. Paket harian: hanya membayar biaya pendaftaran; biaya per pertemuan dibayar saat datang ke tempat les.';
                } else if (paket === 'semester') {
                    elCatatan.textContent = 'Paket semester: biaya pendaftaran + biaya paket' + (jumlahProgram > 1 ? ' (berlaku untuk ' + jumlahProgram + ' program tanpa biaya tambahan)' : '') + ' dibayar sekaligus saat pendaftaran.';
                } else if (paket === 'harian') {
                    elCatatan.textContent = 'Paket harian: hanya membayar biaya pendaftaran; biaya per pertemuan dibayar saat datang ke tempat les.';
                } else {
                    elCatatan.textContent = 'Paket semester: biaya pendaftaran + biaya paket (tanpa biaya tambahan untuk program lain) dibayar sekaligus. Paket harian: hanya membayar biaya pendaftaran; biaya per pertemuan dibayar saat datang ke tempat les.';
                }
            }

            var infoNominal = document.getElementById('infoNominal');
            if (infoNominal) { infoNominal.textContent = formatRupiah(total); }
        };

        var syncKategori = function () {
            var nilai = formDaftar.querySelector('input[name="kategori"]:checked');
            var kategori = nilai ? nilai.value : 'baru';
            if (blokBaru) { blokBaru.hidden = kategori !== 'baru'; }
            if (blokLama) { blokLama.hidden = kategori !== 'lama'; }

            // Field wajib menyesuaikan kategori.
            formDaftar.querySelectorAll('[data-required-baru]').forEach(function (input) {
                input.required = kategori === 'baru';
            });
            var kode = document.getElementById('kode_siswa');
            if (kode) { kode.required = kategori === 'lama'; }

            syncPaketBiaya();
        };

        radios.forEach(function (r) { r.addEventListener('change', syncKategori); });
        syncKategori();

        var jenisKelasEl = document.getElementById('jenis_kelas');
        if (jenisKelasEl) { jenisKelasEl.addEventListener('change', syncPaketBiaya); }
        formDaftar.querySelectorAll('input[name="paket"]').forEach(function (r) {
            r.addEventListener('change', syncPaketBiaya);
        });
        formDaftar.querySelectorAll('input[name="id_program[]"]').forEach(function (c) {
            c.addEventListener('change', syncPaketBiaya);
        });

        // Cek kode siswa (siswa lama) via AJAX.
        var btnCek = document.getElementById('btnCekKode');
        if (btnCek) {
            btnCek.addEventListener('click', function () {
                var kode = (document.getElementById('kode_siswa') || {}).value || '';
                var info = document.getElementById('infoKode');
                if (!info) { return; }
                info.className = 'form-text';
                info.textContent = 'Memeriksa kode...';

                fetch(btnCek.dataset.url + '?kode=' + encodeURIComponent(kode.trim()), {
                    headers: { 'Accept': 'application/json' }
                })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        if (data.ok) {
                            info.className = 'form-text text-success';
                            info.textContent = 'Ditemukan: ' + data.siswa.nama_lengkap + ' (' + data.siswa.jenjang + ')';
                            var petaLama = {
                                lama_nama: data.siswa.nama_lengkap,
                                lama_jk: data.siswa.jk_label,
                                lama_tempat: data.siswa.tempat_lahir,
                                lama_tgl: data.siswa.tanggal_lahir,
                                lama_alamat: data.siswa.alamat,
                                lama_jenjang: data.siswa.jenjang,
                                lama_sekolah: data.siswa.asal_sekolah,
                                lama_wali: data.siswa.nama_wali
                            };
                            Object.keys(petaLama).forEach(function (name) {
                                var input = formDaftar.querySelector('[name="' + name + '"]');
                                if (input) {
                                    input.value = petaLama[name] || '-';
                                }
                            });
                            var hpLama = document.getElementById('lama_no_hp_wali');
                            if (hpLama && !hpLama.value && data.siswa.no_hp_wali) {
                                hpLama.value = data.siswa.no_hp_wali;
                            }
                        } else {
                            info.className = 'form-text text-danger';
                            info.textContent = data.message || 'Kode siswa tidak ditemukan.';
                        }
                    })
                    .catch(function () {
                        info.className = 'form-text text-danger';
                        info.textContent = 'Gagal memeriksa kode. Coba lagi.';
                    });
            });
        }
    }

    // Form pembayaran program: tampilkan field tanggal pertemuan untuk paket harian.
    var paketSelect = document.getElementById('paketInfo');
    if (paketSelect) {
        var syncPaket = function () {
            var isHarian = paketSelect.dataset.paket === 'harian';
            document.querySelectorAll('[data-harian-only]').forEach(function (el) {
                el.hidden = !isHarian;
            });
        };
        syncPaket();
    }

    // Isi otomatis nominal pembayaran dari data-harga.
    document.querySelectorAll('[data-autofill-harga]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.querySelector(btn.dataset.autofillHarga);
            if (target) {
                target.value = btn.dataset.harga;
                target.focus();
            }
        });
    });

    // Pilih kelas sesuai periode + jenis kelas pada form program siswa.
    var kelasSelect = document.getElementById('id_kelas');
    if (kelasSelect) {
        var filterKelas = function () {
            var periode = (document.getElementById('id_periode') || {}).value || '';
            var jenis = (document.getElementById('jenis_kelas') || {}).value || '';
            Array.prototype.forEach.call(kelasSelect.options, function (opt) {
                if (!opt.value) { return; }
                var cocok = (!opt.dataset.periode || opt.dataset.periode === periode)
                    && (!opt.dataset.jenis || opt.dataset.jenis === jenis);
                opt.hidden = !cocok;
                if (!cocok && opt.selected) {
                    kelasSelect.value = '';
                }
            });
        };
        ['id_periode', 'jenis_kelas'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) { el.addEventListener('change', filterKelas); }
        });
        filterKelas();
    }

    // Info tarif pada form pilih program siswa.
    var jenisTarif = document.getElementById('jenis_kelas');
    var paketTarif = document.getElementById('paket');
    var infoTarif = document.getElementById('infoTarif');
    if (infoTarif && jenisTarif && paketTarif) {
        var syncTarif = function () {
            var kunci = 'data-' + (jenisTarif.value || '') + '-' + (paketTarif.value || '');
            var teks = infoTarif.getAttribute(kunci) || '';
            var label = infoTarif.querySelector('span');
            if (label) { label.textContent = teks; }
            infoTarif.hidden = teks === '';
        };
        jenisTarif.addEventListener('change', syncTarif);
        paketTarif.addEventListener('change', syncTarif);
        syncTarif();
    }

    // Pilihan metode pembayaran publik: QRIS vs No Rekening.
    document.querySelectorAll('[data-payment-choice]').forEach(function (box) {
        var radios = box.querySelectorAll('input[name="metode_bayar"]');
        var panels = box.querySelectorAll('[data-payment-panel]');
        var syncChoice = function () {
            var checked = box.querySelector('input[name="metode_bayar"]:checked');
            var nilai = checked ? checked.value : '';
            panels.forEach(function (panel) {
                panel.hidden = panel.getAttribute('data-payment-panel') !== nilai;
            });
        };
        radios.forEach(function (r) { r.addEventListener('change', syncChoice); });
        syncChoice();
    });

    // Info pembayaran admin mengikuti metode terpilih (QRIS / Transfer Bank).
    document.querySelectorAll('[data-payment-info]').forEach(function (box) {
        var select = document.querySelector(box.getAttribute('data-metode-select') || '#metode');
        if (!select) { return; }
        var panels = box.querySelectorAll('[data-payment-info-panel]');
        var label = box.querySelector('[data-payment-info-label]');
        var syncInfo = function () {
            var nilai = select.value;
            var tampil = false;
            panels.forEach(function (panel) {
                var cocok = panel.getAttribute('data-payment-info-panel') === nilai;
                panel.hidden = !cocok;
                if (cocok) { tampil = true; }
            });
            box.hidden = !tampil;
            if (label) {
                label.textContent = nilai === 'qris' ? ' — QRIS' : (nilai === 'transfer' ? ' — Transfer Bank' : '');
            }
        };
        select.addEventListener('change', syncInfo);
        syncInfo();
    });

    // Tombol salin nomor rekening.
    document.querySelectorAll('[data-copy-text]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var teks = btn.getAttribute('data-copy-text') || '';
            var selesai = function () {
                var awal = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-check2 me-1"></i> Tersalin';
                window.setTimeout(function () { btn.innerHTML = awal; }, 1800);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(teks).then(selesai).catch(function () {});
            } else {
                var ta = document.createElement('textarea');
                ta.value = teks;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try {
                    document.execCommand('copy');
                    selesai();
                } catch (e) { /* abaikan */ }
                document.body.removeChild(ta);
            }
        });
    });

    // Notifikasi realtime admin: lonceng pendaftaran menunggu verifikasi.
    var notifRoot = document.getElementById('notifPendaftaran');
    if (notifRoot) {
        var notifUrl = notifRoot.getAttribute('data-url');
        var notifDetailBase = notifRoot.getAttribute('data-detail-url') || '';
        var notifBell = document.getElementById('notifBell');
        var notifBadge = notifRoot.querySelector('[data-notif-badge]');
        var notifBadgeInline = notifRoot.querySelector('[data-notif-badge-inline]');
        var notifList = notifRoot.querySelector('[data-notif-list]');
        var notifKnown = null;
        var notifLastCount = null;
        var notifLastSignature = null;
        var notifLoading = false;
        var notifTimer = null;

        var setNotifBadge = function (count) {
            [notifBadge, notifBadgeInline].forEach(function (el) {
                if (!el) { return; }
                el.textContent = String(count);
                el.classList.toggle('d-none', count <= 0);
            });
            if (notifBell) {
                notifBell.setAttribute('aria-label', count > 0
                    ? 'Notifikasi: ' + count + ' pendaftaran menunggu verifikasi'
                    : 'Notifikasi pendaftaran');
            }
        };

        var renderNotifList = function (items) {
            if (!notifList) { return; }
            notifList.innerHTML = '';
            if (!items.length) {
                var empty = document.createElement('div');
                empty.className = 'px-3 py-4 text-center text-muted small';
                empty.textContent = 'Tidak ada pendaftaran yang menunggu verifikasi.';
                notifList.appendChild(empty);
                return;
            }
            items.forEach(function (item) {
                var link = document.createElement('a');
                link.className = 'notif-item';
                link.href = notifDetailBase + encodeURIComponent(item.id_pendaftaran);

                var top = document.createElement('div');
                top.className = 'd-flex justify-content-between gap-2 align-items-start';
                var name = document.createElement('span');
                name.className = 'notif-name';
                name.textContent = item.nama_calon || '-';
                var badge = document.createElement('span');
                badge.className = 'badge rounded-pill ' + (item.kategori === 'baru' ? 'text-bg-info' : 'text-bg-secondary');
                badge.textContent = item.kategori_label || '';
                top.appendChild(name);
                top.appendChild(badge);

                var meta = document.createElement('div');
                meta.className = 'notif-meta mt-1';
                meta.textContent = (item.no_pendaftaran || '') + ' · ' + (item.total_label || '') + ' · ' + (item.tanggal_daftar_label || '');

                link.appendChild(top);
                link.appendChild(meta);
                notifList.appendChild(link);
            });
        };

        var showNotifToast = function (item) {
            if (!window.bootstrap || !bootstrap.Toast) { return; }
            var container = document.getElementById('notifToastContainer');
            if (!container) {
                container = document.createElement('div');
                container.id = 'notifToastContainer';
                container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
                container.style.zIndex = '1090';
                document.body.appendChild(container);
            }

            var toastEl = document.createElement('div');
            toastEl.className = 'toast notif-toast border-0 shadow';
            toastEl.setAttribute('role', 'alert');
            toastEl.setAttribute('aria-live', 'assertive');
            toastEl.setAttribute('aria-atomic', 'true');

            var header = document.createElement('div');
            header.className = 'toast-header';
            header.innerHTML = '<i class="bi bi-bell-fill me-2"></i><strong class="me-auto">Pendaftaran Baru</strong>'
                + '<small>Baru saja</small>'
                + '<button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Tutup"></button>';

            var body = document.createElement('div');
            body.className = 'toast-body';
            var text = document.createElement('div');
            text.className = 'small mb-2';
            text.textContent = (item.nama_calon || '-') + ' (' + (item.no_pendaftaran || '') + ') menunggu verifikasi.';
            var link = document.createElement('a');
            link.href = notifDetailBase + encodeURIComponent(item.id_pendaftaran);
            link.className = 'btn btn-sm btn-brand w-100';
            link.textContent = 'Buka & Verifikasi';
            body.appendChild(text);
            body.appendChild(link);

            toastEl.appendChild(header);
            toastEl.appendChild(body);
            container.appendChild(toastEl);

            var toast = new bootstrap.Toast(toastEl, { autohide: true, delay: 9000 });
            toastEl.addEventListener('hidden.bs.toast', function () { toastEl.remove(); });
            toast.show();
        };

        var pollNotif = function () {
            if (notifLoading || !notifUrl) { return; }
            notifLoading = true;
            fetch(notifUrl, {
                headers: { 'Accept': 'application/json' },
                cache: 'no-store',
                credentials: 'same-origin'
            })
                .then(function (res) {
                    if (!res.ok) { throw new Error('HTTP ' + res.status); }
                    return res.json();
                })
                .then(function (data) {
                    if (!data || !data.ok) { return; }
                    var items = Array.isArray(data.items) ? data.items : [];
                    var count = Number(data.count || 0);
                    setNotifBadge(count);

                    var signature = count + '|' + items.map(function (item) { return item.id_pendaftaran; }).join(',');
                    if (signature !== notifLastSignature) {
                        renderNotifList(items);
                        notifLastSignature = signature;
                    }

                    var currentIds = {};
                    items.forEach(function (item) { currentIds[String(item.id_pendaftaran)] = true; });

                    if (notifKnown !== null) {
                        items.forEach(function (item) {
                            if (!notifKnown[String(item.id_pendaftaran)]) {
                                showNotifToast(item);
                            }
                        });
                        if (notifLastCount !== null && count > notifLastCount && notifBell) {
                            notifBell.classList.remove('notif-pulse');
                            void notifBell.offsetWidth;
                            notifBell.classList.add('notif-pulse');
                        }
                    }

                    notifKnown = currentIds;
                    notifLastCount = count;
                })
                .catch(function () { /* coba lagi pada polling berikutnya */ })
                .then(function () { notifLoading = false; });
        };

        pollNotif();
        notifTimer = window.setInterval(pollNotif, 5000);
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) { pollNotif(); }
        });
        window.addEventListener('focus', pollNotif);
    }

    // Login admin: fokus ke ringkasan error agar langsung terbaca pengguna.
    var authAlert = document.querySelector('[data-auth-alert]');
    if (authAlert) {
        authAlert.focus();
    }

    // Login admin: tombol tampilkan/sembunyikan password (paste tetap diizinkan).
    document.querySelectorAll('[data-password-toggle]').forEach(function (btn) {
        var input = document.querySelector(btn.getAttribute('data-password-toggle') || '');
        if (!input) {
            return;
        }
        btn.addEventListener('click', function () {
            var tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            btn.setAttribute('aria-pressed', tampil ? 'true' : 'false');
            btn.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
            var icon = btn.querySelector('i');
            if (icon) {
                icon.className = tampil ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
            input.focus();
        });
    });

    // Login admin: cegah klik ganda dan tampilkan status memeriksa.
    var resetAuthSubmit = function (form) {
        var btn = form.querySelector('[data-auth-submit]');
        if (!btn) {
            return;
        }
        btn.disabled = false;
        var label = btn.querySelector('.auth-submit-label');
        var loading = btn.querySelector('.auth-submit-loading');
        if (label) { label.classList.remove('d-none'); }
        if (loading) { loading.classList.add('d-none'); }
    };
    document.querySelectorAll('[data-auth-form]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var btn = form.querySelector('[data-auth-submit]');
            if (!btn) {
                return;
            }
            btn.disabled = true;
            var label = btn.querySelector('.auth-submit-label');
            var loading = btn.querySelector('.auth-submit-loading');
            if (label) { label.classList.add('d-none'); }
            if (loading) { loading.classList.remove('d-none'); }
        });
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                resetAuthSubmit(form);
            }
        });
    });
})();
