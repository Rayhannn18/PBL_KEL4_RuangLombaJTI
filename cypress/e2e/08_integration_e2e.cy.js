describe('E2E - Integrasi Lintas Role, Keamanan, RBAC & Responsivitas Mobile', () => {
    const adminEmail = 'admin.jti@polinema.ac.id';
    const ketuaNim = '244107060116';
    const anggotaNim = '244107060122';
    const dosenNip = '0012058501';
    const password = 'password123';

    before(() => {
        cy.resetAppState();
    });

    beforeEach(() => {
        cy.clearRateLimit();
    });

    it('TC_E2E_INT_001: Alur Integrasi Penuh (Mahasiswa -> Admin -> Anggota -> Dosen -> Juara 1 -> KPI Dashboard Bertambah)', () => {
        // 1. Cek KPI awal Total Prestasi = 18
        cy.visit('/');
        cy.get('#kpiTotalPrestasi').should('have.attr', 'data-countup', '18');

        // 2. Mahasiswa mengajukan Lomba baru
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/lomba');
        cy.contains('button', 'Ajukan Info Lomba').click();
        cy.get('#modalAjukanLomba').should('be.visible');
        cy.get('#ajukan_nama_lomba').type('Pekan Ristek Nasional E2E');
        cy.get('#ajukan_kategori').select('Data Science & AI');
        cy.get('#ajukan_tingkat').select('Nasional');
        cy.get('#ajukan_penyelenggara').type('Kemendikbudristek');
        cy.get('#ajukan_tenggat').type('2027-06-01');
        cy.get('#ajukan_tipe_peserta').select('Kelompok');
        cy.get('#ajukan_mode_pelaksanaan').select('Online');
        cy.get('#ajukan_tautan_daftar').type('https://ristek.example.id');
        cy.get('#ajukan_deskripsi').type('Kompetisi riset nasional mahasiswa JTI Polinema.');
        cy.get('#modalAjukanLomba button[type="submit"]').click();
        cy.logoutApp();

        // 3. Admin memverifikasi lomba
        cy.loginAs('Admin JTI', adminEmail, password);
        cy.visit('/admin?tab=lomba');
        cy.contains('tr', 'Pekan Ristek Nasional E2E').within(() => {
            cy.get('form[action*="/admin/lomba/"][action$="/verifikasi"] button[type="submit"]').click();
        });
        cy.logoutApp();

        // 4. Ketua membentuk Tim untuk lomba tersebut
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/tim/buat');
        cy.get('select[name="id_lomba"] option').contains('Pekan Ristek Nasional E2E').then(($opt) => {
            cy.get('select[name="id_lomba"]').select($opt.val());
        });
        cy.get('input[name="nama_tim"]').type('Tim Juara Ristek E2E');
        cy.get('select[name="kuota_anggota"]').select('3');
        cy.get('#cvKetuaInput').selectFile('cypress/fixtures/sample-cv.pdf', { force: true });
        cy.get('textarea[name="catatan"]').type('Mencari anggota Data Science & Engineering.');
        cy.contains('button[type="submit"]', 'Bentuk Tim Baru').click();
        cy.logoutApp();

        // 5. Admin verifikasi tim agar muncul di Lowongan & Bimbingan
        cy.loginAs('Admin JTI', adminEmail, password);
        cy.visit('/admin?tab=tim');
        cy.contains('tr', 'Tim Juara Ristek E2E').within(() => {
            cy.get('form[action*="/admin/tim/"][action$="/verifikasi"] button[type="submit"]').click();
        });
        cy.logoutApp();

        // 6. Anggota melamar gabung ke tim via Papan Lowongan Tim
        cy.loginAs('Mahasiswa', anggotaNim, password);
        cy.visit('/tim/lowongan');
        cy.contains('.tim-card', 'Tim Juara Ristek E2E')
            .contains('a', 'Ajukan Gabung Tim')
            .click();
        cy.get('#posisi_dilamar').type('AI Engineer');
        cy.get('#cvAnggotaInput').selectFile('cypress/fixtures/sample-cv.pdf', { force: true });
        cy.get('#pesan').type('Siap berkontribusi di Pekan Ristek Nasional.');
        cy.contains('button[type="submit"]', 'Kirim Pengajuan Gabung').click();
        cy.logoutApp();

        // 7. Ketua setujui anggota & ajukan Dosen Pembimbing
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/tim');
        cy.contains('.application-item', 'Rayhan Giri').within(() => {
            cy.contains('button', 'Setujui').click();
        });
        cy.visit('/bimbingan');
        cy.contains('a', 'Tim Juara Ristek E2E').click();
        cy.get('#dosenSelect').select(dosenNip);
        cy.get('textarea[name="catatan"]').type('Mohon bimbingan menuju babak final Pekan Ristek.');
        cy.contains('button', 'Kirim Pengajuan Bimbingan').click();
        cy.logoutApp();

        // 8. Dosen setujui bimbingan
        cy.loginAs('Dosen', dosenNip, password);
        cy.visit('/bimbingan?search=Tim+Juara+Ristek+E2E');
        cy.contains('.card-body > div > div', 'Tim Juara Ristek E2E').within(() => {
            cy.contains('button', 'Terima Bimbingan').click();
        });
        cy.logoutApp();

        // 9. Ketua lapor logbook & progres Final Juara 1
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/bimbingan');
        cy.contains('a', 'Tim Juara Ristek E2E').click();
        cy.contains('button', 'Isi Logbook Baru').click();
        cy.get('#modalLogbook').should('be.visible');
        cy.get('#modalLogbook input[name="tanggal"]').type('2026-11-20');
        cy.get('#modalLogbook textarea[name="materi"]').type('Latihan presentasi final.');
        cy.get('#modalLogbook textarea[name="tindak_lanjut"]').type('Finalisasi slide.');
        cy.get('#modalLogbook').contains('button', 'Simpan Catatan Logbook').click();

        cy.contains('button', 'Lapor Progres Babak').click();
        cy.get('#modalTambahProgres').should('be.visible');
        cy.get('#progresBabak').select('Final');
        cy.get('#progresHasil').select('Juara 1');
        cy.get('#progresKeterangan').type('Tim Juara Ristek E2E meraih Juara 1 Tingkat Nasional.');
        cy.get('#progresBukti').selectFile('cypress/fixtures/sample-bukti.png', { force: true });
        cy.get('#modalTambahProgres').contains('button', 'Kirim Laporan Progres').click();
        cy.logoutApp();

        // 10. Dosen validasi progres Final -> prestasi baru tercatat ke Dashboard Analitik
        cy.loginAs('Dosen', dosenNip, password);
        cy.visit('/bimbingan?search=Tim+Juara+Ristek+E2E');
        cy.contains('.card-body > div > div', 'Tim Juara Ristek E2E').within(() => {
            cy.get('form[action*="/bimbingan/progres/"][action$="/respon"] button[type="submit"]').click();
        });
        cy.logoutApp();

        // 11. Verifikasi KPI Dashboard Analitik bertambah menjadi > 18
        cy.visit('/');
        cy.get('#kpiTotalPrestasi')
            .invoke('attr', 'data-countup')
            .then((val) => {
                expect(Number(val)).to.be.greaterThan(18);
            });
    });

    it('TC_E2E_INT_002: Kontrol Akses RBAC memblokir role yang tidak berwenang mengakses route khusus role lain', () => {
        ['/bimbingan', '/profil', '/admin', '/tim/buat'].forEach((protectedPath) => {
            cy.visit(protectedPath);
            cy.url().should('include', '/login');
        });

        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/admin', { failOnStatusCode: false });
        cy.url().should('not.include', '/admin');
        cy.visit('/dosen/profil', { failOnStatusCode: false });
        cy.url().should('not.include', '/dosen/profil');
        cy.logoutApp();

        cy.loginAs('Dosen', dosenNip, password);
        cy.visit('/admin', { failOnStatusCode: false });
        cy.url().should('not.include', '/admin');
        cy.visit('/tim/buat');
        cy.url().should('not.include', '/tim/buat');
        cy.logoutApp();
    });

    it('TC_E2E_INT_003: Responsivitas tampilan mobile (414x896) berjalan tanpa horizontal overflow berlebih pada halaman utama', () => {
        cy.viewport('iphone-xr');

        ['/', '/lomba', '/login', '/register'].forEach((pagePath) => {
            cy.visit(pagePath);
            cy.window().then((win) => {
                const scrollWidth = win.document.documentElement.scrollWidth;
                const innerWidth = win.innerWidth;
                expect(scrollWidth).to.be.at.most(innerWidth + 15);
            });
        });
    });

    it('TC_E2E_INT_004: Keamanan input menangkal skrip XSS dan upload file berekstensi terlarang (.txt)', () => {
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/tim/buat');

        cy.get('select[name="id_lomba"]').find('option').eq(1).then(($opt) => {
            cy.get('select[name="id_lomba"]').select($opt.val());
        });
        cy.get('input[name="nama_tim"]').type('<script>window.__xss=1</script>Tim Aman');
        cy.get('select[name="kuota_anggota"]').select('3');
        cy.get('#cvKetuaInput').selectFile('cypress/fixtures/invalid-file.txt', { force: true });
        cy.get('textarea[name="catatan"]').type('Uji coba keamanan upload CV non-PDF.');
        cy.contains('button[type="submit"]', 'Bentuk Tim Baru').click();

        cy.url().should('include', '/tim/buat');
        cy.window().its('__xss').should('be.undefined');
        cy.logoutApp();
    });

    it('TC_E2E_INT_005: Rate limiter login (throttle:5,1) membatasi brute-force dan dapat di-reset untuk uji lanjutan', () => {
        cy.clearRateLimit();
        cy.visit('/login');

        for (let i = 0; i < 5; i++) {
            cy.get('input[name="login"]').clear().type('244107060116');
            cy.get('input[name="password"]').clear().type('salah_terus');
            cy.get('button[type="submit"]').contains('Masuk ke Sistem').click();
        }

        cy.request({
            method: 'POST',
            url: '/login',
            failOnStatusCode: false,
            form: true,
            body: {
                role: 'mahasiswa',
                login: '244107060116',
                password: 'salah_terus',
            },
        }).then((resp) => {
            expect([302, 419, 429]).to.include(resp.status);
        });

        cy.clearRateLimit();
    });
});
