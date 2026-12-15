describe('E2E - Modul Bimbingan & RAB SBM 2026 (Mahasiswa)', () => {
    const ketuaNim = '244107060116';
    const anggotaNim = '244107060122';
    const password = 'password123';
    const dosenNip = '0012058501'; // Ade Ismail

    before(() => {
        cy.resetAppState();
    });

    beforeEach(() => {
        cy.clearRateLimit();
    });

    it('TC_E2E_BIM_001: Mahasiswa tanpa tim melihat empty state dan panduan 3 langkah bimbingan', () => {
        const uniqueId = Date.now().toString().slice(-6);
        const freshNim = '264108' + uniqueId;
        cy.visit('/register');
        cy.get('input[name="nim_nip"]').type(freshNim);
        cy.get('input[name="name"]').type('Mahasiswa Tanpa Tim Cypress');
        cy.get('input[name="email"]').type(`notim${uniqueId}@student.polinema.ac.id`);
        cy.get('select[name="prodi"]').select('D-IV Teknik Informatika');
        cy.get('select[name="angkatan"]').select('2025');
        cy.get('input[name="password"]').type('Aman@2026!');
        cy.get('input[name="password_confirmation"]').type('Aman@2026!');
        cy.get('input[name="terms"]').check();
        cy.get('button[type="submit"]').contains('Daftarkan Akun Mahasiswa').click();

        cy.url().should('not.include', '/register');
        cy.visit('/bimbingan');
        cy.contains('Modul Bimbingan Belum Aktif').should('be.visible');
        cy.contains('01. Temukan Lomba').should('be.visible');
        cy.contains('02. Gabung Tim').should('be.visible');
        cy.contains('03. Buat Tim Baru').should('be.visible');
        cy.contains('Lomba Terbuka yang Siap Diikuti').should('be.visible');
    });

    it('TC_E2E_BIM_002: Ketua tim membentuk tim baru, diverifikasi admin, dan muncul di multi-team switcher bimbingan', () => {
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/lomba');
        // Pilih COMPFEST agar tidak bentrok dengan tim1 Sastra di GEMASTIK
        cy.contains('.lomba-box', 'COMPFEST').first().within(() => {
            cy.contains('a', 'Lihat Detail').click();
        });
        cy.contains('a', 'Bentuk Tim Baru').click();

        cy.get('input[name="nama_tim"]').type('Tim Cypress Bimbingan E2E');
        cy.get('select[name="kuota_anggota"]').select('3');
        cy.get('#cvKetuaInput').selectFile('cypress/fixtures/sample-cv.pdf', { force: true });
        cy.get('textarea[name="catatan"]').type('Tim penelitian AI & IoT JTI Polinema untuk COMPFEST.');
        cy.contains('button[type="submit"]', 'Bentuk Tim Baru').click();
        cy.url().should('not.include', '/tim/buat');

        // Verifikasi oleh Admin agar tim muncul di modul bimbingan
        cy.logoutApp();
        cy.loginAs('Admin JTI', 'admin.jti@polinema.ac.id', password);
        cy.visit('/admin?tab=tim');
        cy.contains('tr', 'Tim Cypress Bimbingan E2E').within(() => {
            cy.get('form[action*="/verifikasi"] button[type="submit"]').click();
        });
        cy.contains('Tim Cypress Bimbingan E2E').should('be.visible');

        cy.logoutApp();
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/bimbingan');
        cy.contains('Tim yang Anda Ikuti:').should('be.visible');
        cy.contains('a', 'Tim Cypress Bimbingan E2E').click();
        cy.contains('Tim Cypress Bimbingan E2E').should('be.visible');
    });

    it('TC_E2E_BIM_003: Ketua tim memilih dosen pembimbing lewat rekomendasi AI & mengirim pengajuan', () => {
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/bimbingan');
        cy.contains('a', 'Tim Cypress Bimbingan E2E').click();

        cy.contains('Fitur Logbook Terkunci').should('be.visible');

        cy.get('.ai-rec-btn').first().click();
        cy.get('#dosenSelect').invoke('val').should('not.be.empty');

        // Pilih Ade Ismail untuk alur lanjutan
        cy.get('#dosenSelect').select(dosenNip);
        cy.get('textarea[name="catatan"]').clear().type('Mohon bimbingan untuk persiapan proposal GEMASTIK tim kami.');
        cy.contains('button', 'Kirim Pengajuan Bimbingan').click();

        cy.contains('Menunggu Persetujuan Dosen').should('be.visible');
    });

    it('TC_E2E_BIM_004: Fitur Logbook dan Kartu RAB belum aktif selama status bimbingan masih menunggu', () => {
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/bimbingan');
        cy.contains('a', 'Tim Cypress Bimbingan E2E').click();

        cy.contains('Fitur Logbook Terkunci').should('be.visible');
        cy.contains('button', 'Isi Logbook Baru').should('not.exist');
        cy.contains('button', 'Ajukan RAB').should('not.exist');
    });

    it('TC_E2E_BIM_005: Setelah dosen menyetujui, ketua tim dapat mengisi catatan logbook bimbingan', () => {
        cy.loginAs('Dosen', dosenNip, password);
        cy.visit('/bimbingan?search=Tim+Cypress+Bimbingan+E2E');
        cy.contains('.card-body > div > div', 'Tim Cypress Bimbingan E2E').within(() => {
            cy.contains('button', 'Terima Bimbingan').click();
        });
        cy.logoutApp();

        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/bimbingan');
        cy.contains('a', 'Tim Cypress Bimbingan E2E').click();

        cy.contains('button', 'Isi Logbook Baru').should('be.visible').click();
        cy.get('#modalLogbook').should('be.visible');
        cy.get('#modalLogbook input[name="tanggal"]').type('2026-11-15');
        cy.get('#modalLogbook textarea[name="materi"]').type('Review arsitektur sistem dan penyusunan outline proposal GEMASTIK.');
        cy.get('#modalLogbook textarea[name="tindak_lanjut"]').type('Menyelesaikan BAB 1-3 sebelum pertemuan berikutnya.');
        cy.get('#modalLogbook input[name="link_dokumentasi"]').type('https://drive.google.com/file/d/cypress-logbook/view');
        cy.get('#modalLogbook').contains('button', 'Simpan Catatan Logbook').click();

        cy.contains('Review arsitektur sistem').should('be.visible');
        cy.contains('Menunggu Validasi').should('be.visible');
    });

    it('TC_E2E_BIM_006: Ketua tim melaporkan progres babak Semifinal dan menunggu verifikasi dosen', () => {
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/bimbingan');
        cy.contains('a', 'Tim Cypress Bimbingan E2E').click();

        cy.contains('button', 'Lapor Progres Babak').click();
        cy.get('#modalTambahProgres').should('be.visible');
        cy.get('#progresBabak').select('Semifinal');
        cy.get('#progresHasil').select('Lolos ke babak berikutnya');
        cy.get('#modalTambahProgres').contains('button', 'Kirim Laporan Progres').click();

        cy.contains('Semifinal').should('be.visible');
        cy.contains('Lolos ke babak berikutnya').should('be.visible');
    });

    it('TC_E2E_BIM_007: Setelah progres Semifinal disetujui dosen, mahasiswa dapat menyusun & menyimpan Draft RAB SBM 2026', () => {
        cy.loginAs('Dosen', dosenNip, password);
        cy.visit('/bimbingan?search=Tim+Cypress+Bimbingan+E2E');
        cy.contains('.card-body > div > div', 'Tim Cypress Bimbingan E2E').within(() => {
            cy.get('form[action*="/bimbingan/progres/"][action$="/respon"] button[type="submit"]').click();
        });
        cy.logoutApp();

        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/bimbingan');
        cy.contains('a', 'Tim Cypress Bimbingan E2E').click();

        cy.contains('button', 'Ajukan RAB').should('not.be.disabled').click();
        cy.get('#modalRab').should('be.visible');
        cy.get('#rabSelectBabak').select('semi_final');
        cy.get('#rabTanggalMulai').clear().type('2026-12-01');
        cy.get('#rabTanggalSelesai').clear().type('2026-12-03');
        cy.get('#rabKotaTujuan').clear().type('Surabaya');
        cy.get('#rabProvinsiTujuan').select('Jawa Timur');

        cy.get('#rabItemsContainer .rab-item-row').first().within(() => {
            cy.get('.rab-input-kategori').select('transport_lokal');
            cy.get('.rab-input-uraian').clear().type('Transportasi lokal menuju venue lomba');
            cy.get('.rab-input-orang').clear().type('1');
            cy.get('.rab-input-frekuensi').clear().type('1');
            cy.get('.rab-input-tarif').clear().type('150000');
        });

        cy.get('#modalRab').contains('button', 'Simpan Draft').click();
        cy.contains('Draft').should('be.visible');
        cy.contains('Rp 150.000').should('be.visible');
    });

    it('TC_E2E_BIM_008: Validasi pagu SBM 2026 mewajibkan alasan melebihi batas atas dan mengirim RAB ke dosen', () => {
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/bimbingan');
        cy.contains('a', 'Tim Cypress Bimbingan E2E').click();

        cy.contains('button', 'Edit / Kirim RAB').click();
        cy.get('#modalRab').should('be.visible');

        // Transport lokal batas standar SBM = 170.000 -> ubah ke 250.000 sehingga kolom alasan wajib tampil
        cy.get('#rabItemsContainer .rab-item-row').first().within(() => {
            cy.get('.rab-input-tarif').clear().type('250000').trigger('input');
            cy.get('.rab-input-alasan').should('be.visible').clear().type('Sewa kendaraan operasional khusus membawa prototype hardware.');
        });

        cy.get('#modalRab').contains('button', 'Kirim ke Dosen').click();
        cy.contains('Menunggu Validasi Dosen').should('be.visible');
        cy.contains('Rp 250.000').should('be.visible');
    });

    it('TC_E2E_BIM_009: Anggota non-ketua tidak dapat mengisi logbook atau mengajukan dosen, tetapi tetap dapat melihat tim', () => {
        // Anggota (244107060122) melamar ke Tim Cypress Bimbingan E2E lewat Papan Lowongan Tim
        cy.loginAs('Mahasiswa', anggotaNim, password);
        cy.visit('/tim/lowongan');
        cy.contains('.tim-card', 'Tim Cypress Bimbingan E2E')
            .contains('a', 'Ajukan Gabung Tim')
            .click();

        cy.get('#posisi_dilamar').type('Frontend Developer');
        cy.get('#cvAnggotaInput').selectFile('cypress/fixtures/sample-cv.pdf', { force: true });
        cy.get('#pesan').type('Siap bergabung ke Tim Cypress Bimbingan E2E.');
        cy.contains('button[type="submit"]', 'Kirim Pengajuan Gabung').click();
        cy.logoutApp();

        // Ketua menyetujui pelamar
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/tim');
        cy.contains('.application-item', 'Rayhan Giri').within(() => {
            cy.contains('button', 'Setujui').click();
        });
        cy.logoutApp();

        // Anggota buka /bimbingan untuk tim tersebut
        cy.loginAs('Mahasiswa', anggotaNim, password);
        cy.visit('/bimbingan');
        cy.contains('a', 'Tim Cypress Bimbingan E2E').click();
        cy.contains('Tim Cypress Bimbingan E2E').should('be.visible');
        cy.contains('button', 'Isi Logbook Baru').should('not.exist');
        cy.contains('button', 'Lapor Progres Babak').should('not.exist');
    });

    it('TC_E2E_BIM_010: Tim yang sudah menyelesaikan babak Final Disetujui menampilkan kunci Kompetisi Selesai', () => {
        cy.loginAs('Mahasiswa', ketuaNim, password);
        cy.visit('/bimbingan?tim_id=1');
        cy.contains('Kompetisi Selesai').should('be.visible');
        cy.contains('button', 'Isi Logbook Baru').should('not.exist');
        cy.contains('button', 'Lapor Progres Babak').should('not.exist');
    });
});
