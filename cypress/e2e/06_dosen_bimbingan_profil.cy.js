describe('E2E - Modul Bimbingan, Validasi & Profil (Dosen Pembimbing)', () => {
    const ketuaNim = '244107060116';
    const dosenNip = '0012058501'; // Ade Ismail
    const dosen2Nip = '0015088202'; // Rudy Ariyanto
    const password = 'password123';

    before(() => {
        cy.resetAppState();

        // Gunakan 2 kompetisi berbeda agar tidak terkena aturan 1 mahasiswa 1 tim per lomba
        cy.loginAs('Mahasiswa', ketuaNim, password);
        [
            { namaTim: 'Tim Dsn Tolak', optIdx: 2 },
            { namaTim: 'Tim Dsn Aktif', optIdx: 3 },
        ].forEach(({ namaTim, optIdx }) => {
            cy.visit('/tim/buat');
            cy.get('select[name="id_lomba"]').find('option').eq(optIdx).then(($opt) => {
                cy.get('select[name="id_lomba"]').select($opt.val());
            });
            cy.get('input[name="nama_tim"]').type(namaTim);
            cy.get('select[name="kuota_anggota"]').select('3');
            cy.get('#cvKetuaInput').selectFile('cypress/fixtures/sample-cv.pdf', { force: true });
            cy.get('textarea[name="catatan"]').type(`Catatan untuk ${namaTim}`);
            cy.contains('button[type="submit"]', 'Bentuk Tim Baru').click();
            cy.url().should('not.include', '/tim/buat');
        });
        cy.logoutApp();

        // Admin setujui kedua tim
        cy.loginAs('Admin JTI', 'admin.jti@polinema.ac.id', password);
        ['Tim Dsn Tolak', 'Tim Dsn Aktif'].forEach((namaTim) => {
            cy.visit('/admin?tab=tim');
            cy.contains('tr', namaTim).within(() => {
                cy.get('form[action*="/verifikasi"] button[type="submit"]').click();
            });
        });
        cy.logoutApp();

        // Mahasiswa ajukan pembimbing untuk kedua tim
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/bimbingan');
        cy.contains('a', 'Tim Dsn Tolak').click();
        cy.get('#dosenSelect').select(dosenNip);
        cy.get('textarea[name="catatan"]').type('Pengajuan uji coba penolakan dosen.');
        cy.contains('button', 'Kirim Pengajuan Bimbingan').click();

        cy.visit('/bimbingan');
        cy.contains('a', 'Tim Dsn Aktif').click();
        cy.get('#dosenSelect').select(dosenNip);
        cy.get('textarea[name="catatan"]').type('Pengajuan uji coba penerimaan dosen dan bimbingan lengkap.');
        cy.contains('button', 'Kirim Pengajuan Bimbingan').click();
        cy.logoutApp();
    });

    beforeEach(() => {
        cy.clearRateLimit();
    });

    it('TC_E2E_DSN_001: Dosen dapat memfilter daftar tim bimbingan berdasarkan kata kunci pencarian dan reset filter', () => {
        cy.loginAs('Dosen', dosenNip, password);
        cy.visit('/bimbingan');

        cy.get('input[name="search"]').type('Tim Dsn Aktif');
        cy.contains('button', 'Filter').click();
        cy.contains('Tim Dsn Aktif').should('be.visible');
        cy.contains('Tim Dsn Tolak').should('not.exist');

        cy.contains('a', 'Reset').click();
        cy.contains('Tim Dsn Aktif').should('be.visible');
        cy.contains('Tim Dsn Tolak').should('be.visible');
    });

    it('TC_E2E_DSN_002: Dosen dapat menolak pengajuan bimbingan dengan alasan wajib tertulis', () => {
        cy.loginAs('Dosen', dosenNip, password);
        cy.visit('/bimbingan?search=Tim+Dsn+Tolak');

        cy.contains('.card-body > div > div', 'Tim Dsn Tolak').within(() => {
            cy.contains('button', 'Tolak Bimbingan').click();
        });

        cy.get('#modalTolakPengajuan').should('be.visible');
        cy.get('#catatanTolak').type('Kuota bimbingan untuk topik ini sudah penuh pada periode semester berjalan.');
        cy.get('#modalTolakPengajuan').contains('button', 'Konfirmasi Penolakan').click();

        cy.visit('/bimbingan?search=Tim+Dsn+Tolak');
        cy.contains('Ditolak').should('be.visible');
    });

    it('TC_E2E_DSN_003: Dosen menyetujui pengajuan bimbingan tim dan status pengajuan berubah menjadi Aktif', () => {
        cy.loginAs('Dosen', dosenNip, password);
        cy.visit('/bimbingan?search=Tim+Dsn+Aktif');

        cy.contains('.card-body > div > div', 'Tim Dsn Aktif').within(() => {
            cy.contains('button', 'Terima Bimbingan').click();
        });

        cy.contains('.badge', 'Disetujui').should('be.visible');
    });

    it('TC_E2E_DSN_004: Dosen dapat meminta revisi catatan logbook mahasiswa beserta feedback tertulis', () => {
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/bimbingan');
        cy.contains('a', 'Tim Dsn Aktif').click();
        cy.contains('button', 'Isi Logbook Baru').click();
        cy.get('#modalLogbook').should('be.visible');
        cy.get('#modalLogbook input[name="tanggal"]').type('2026-11-16');
        cy.get('#modalLogbook textarea[name="materi"]').type('Diskusi awal topik lomba.');
        cy.get('#modalLogbook textarea[name="tindak_lanjut"]').type('Revisi abstrak.');
        cy.get('#modalLogbook').contains('button', 'Simpan Catatan Logbook').click();
        cy.logoutApp();

        cy.loginAs('Dosen', dosenNip, password);
        cy.visit('/bimbingan?search=Tim+Dsn+Aktif');
        cy.contains('.card-body > div > div', 'Tim Dsn Aktif').within(() => {
            cy.contains('button', 'Perlu Revisi').click();
        });

        cy.get('#modalRevisiLogbook').should('be.visible');
        cy.get('#catatanDosenRevisi').type('Mohon lengkapi detail metrik evaluasi dan jadwal target minggu depan.');
        cy.get('#modalRevisiLogbook').contains('button', 'Kirim Catatan Revisi').click();

        cy.visit('/bimbingan?search=Tim+Dsn+Aktif');
        cy.contains('Perlu Revisi').should('be.visible');
        cy.contains('Mohon lengkapi detail metrik evaluasi').should('be.visible');
    });

    it('TC_E2E_DSN_005: Dosen memvalidasi (Setujui) catatan logbook hingga status menjadi Terverifikasi', () => {
        cy.loginAs('Dosen', dosenNip, password);
        cy.visit('/bimbingan?search=Tim+Dsn+Aktif');

        cy.contains('.card-body > div > div', 'Tim Dsn Aktif').within(() => {
            cy.get('form[action*="/bimbingan/logbook/"][action$="/validasi"] button[type="submit"]').click();
        });

        cy.visit('/bimbingan?search=Tim+Dsn+Aktif');
        cy.contains('Terverifikasi').should('be.visible');
    });

    it('TC_E2E_DSN_006: Dosen menolak progres babak yang belum lengkap, lalu menyetujui laporan progres Semifinal', () => {
        // Mahasiswa kirim progres Penyisihan (akan ditolak)
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/bimbingan');
        cy.contains('a', 'Tim Dsn Aktif').click();
        cy.contains('button', 'Lapor Progres Babak').click();
        cy.get('#modalTambahProgres').should('be.visible');
        cy.get('#progresBabak').select('Penyisihan');
        cy.get('#progresHasil').select('Lolos ke babak berikutnya');
        cy.get('#modalTambahProgres').contains('button', 'Kirim Laporan Progres').click();
        cy.logoutApp();

        // Dosen tolak progres Penyisihan
        cy.loginAs('Dosen', dosenNip, password);
        cy.visit('/bimbingan?search=Tim+Dsn+Aktif');
        cy.contains('.card-body > div > div', 'Tim Dsn Aktif').within(() => {
            cy.contains('button', 'Tolak Babak').click();
        });
        cy.get('#modalTolakProgres').should('be.visible');
        cy.get('#catatanDosenProgres').type('Lampiran bukti lolos resmi dari panitia belum dilampirkan.');
        cy.get('#modalTolakProgres').contains('button', 'Kirim Penolakan').click();
        cy.logoutApp();

        // Mahasiswa lapor Semifinal
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/bimbingan');
        cy.contains('a', 'Tim Dsn Aktif').click();
        cy.contains('button', 'Lapor Progres Babak').click();
        cy.get('#progresBabak').select('Semifinal');
        cy.get('#progresHasil').select('Lolos ke babak berikutnya');
        cy.get('#modalTambahProgres').contains('button', 'Kirim Laporan Progres').click();
        cy.logoutApp();

        // Dosen setujui progres Semifinal
        cy.loginAs('Dosen', dosenNip, password);
        cy.visit('/bimbingan?search=Tim+Dsn+Aktif');
        cy.contains('.card-body > div > div', 'Tim Dsn Aktif').within(() => {
            cy.get('form[action*="/bimbingan/progres/"][action$="/respon"] button[type="submit"]').first().click();
        });
        cy.contains('Disetujui Dosen').should('be.visible');
    });

    it('TC_E2E_DSN_007: Dosen meminta revisi pengajuan RAB mahasiswa dengan catatan perbaikan', () => {
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/bimbingan');
        cy.contains('a', 'Tim Dsn Aktif').click();
        cy.contains('button', 'Ajukan RAB').click();
        cy.get('#modalRab').should('be.visible');
        cy.get('#rabSelectBabak').select('semi_final');
        cy.get('#rabTanggalMulai').clear().type('2026-12-05');
        cy.get('#rabTanggalSelesai').clear().type('2026-12-06');
        cy.get('#rabKotaTujuan').clear().type('Malang');
        cy.get('#rabProvinsiTujuan').select('Jawa Timur');
        cy.get('#rabItemsContainer .rab-item-row').first().within(() => {
            cy.get('.rab-input-kategori').select('transport_lokal');
            cy.get('.rab-input-uraian').clear().type('Transportasi lokal');
            cy.get('.rab-input-orang').clear().type('1');
            cy.get('.rab-input-frekuensi').clear().type('1');
            cy.get('.rab-input-tarif').clear().type('100000');
        });
        cy.get('#modalRab').contains('button', 'Kirim ke Dosen').click();
        cy.logoutApp();

        cy.loginAs('Dosen', dosenNip, password);
        cy.visit('/bimbingan?search=Tim+Dsn+Aktif');
        cy.contains('.card-body > div > div', 'Tim Dsn Aktif').within(() => {
            cy.contains('button', 'Minta Revisi').click();
        });
        cy.get('#modalRevisiRab').should('be.visible');
        cy.get('#catatanDosenRab').type('Mohon sesuaikan jumlah hari kegiatan dan sertakan tautan rincian akomodasi.');
        cy.get('#modalRevisiRab').contains('button', 'Kirim Catatan Revisi RAB').click();

        cy.visit('/bimbingan?search=Tim+Dsn+Aktif');
        cy.contains('Perlu Revisi').should('be.visible');
    });

    it('TC_E2E_DSN_008: Setelah mahasiswa mengirim ulang RAB, dosen dapat memvalidasi / menyetujui RAB tersebut', () => {
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/bimbingan');
        cy.contains('a', 'Tim Dsn Aktif').click();
        cy.contains('button', 'Perbaiki & Kirim Ulang RAB').click();
        cy.get('#modalRab').should('be.visible');
        cy.get('#rabLinkDokumen').clear().type('https://drive.google.com/file/d/rab-revisi-ok/view');
        cy.get('#modalRab').contains('button', 'Kirim ke Dosen').click();
        cy.logoutApp();

        cy.loginAs('Dosen', dosenNip, password);
        cy.visit('/bimbingan?search=Tim+Dsn+Aktif');
        cy.contains('.card-body > div > div', 'Tim Dsn Aktif').within(() => {
            cy.get('form[action*="/bimbingan/rab/"][action$="/respon"] button[type="submit"]').click();
        });

        cy.visit('/bimbingan?search=Tim+Dsn+Aktif');
        cy.contains('.card-body .badge', 'Disetujui').should('be.visible');
    });

    it('TC_E2E_DSN_009: Dosen mengelola bidang keahlian dan batas kuota bimbingan di halaman Profil Dosen', () => {
        cy.loginAs('Dosen', dosen2Nip, password);
        cy.visit('/dosen/profil');

        cy.get('textarea[name="bidang_keahlian"]').clear().type('Cloud Computing, DevOps, Microservices, Cybersecurity');
        cy.get('input[name="kuota_bimbingan"]').clear().type('12');
        cy.contains('button', 'Simpan Pembaruan Profil').click();

        cy.reload();
        cy.get('textarea[name="bidang_keahlian"]').should('contain.value', 'Cloud Computing, DevOps');
        cy.get('input[name="kuota_bimbingan"]').should('have.value', '12');
        cy.get('input[name="kuota_bimbingan"]').should('have.attr', 'min', '1');
    });
});
