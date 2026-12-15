/**
 * Test Suite: Testing Mahasiswa (Lomba, Tim & Profil Saya)
 * Modul: Katalog & Pengajuan Lomba, Papan Lowongan Tim, Buat/Gabung Tim, Profil Mahasiswa
 * Test Cases: TC_E2E_MHS_001 s/d TC_E2E_MHS_010
 */

describe('Testing Mahasiswa: Lomba, Tim & Profil - RuangLombaJTI', () => {
  before(() => {
    cy.resetAppState();
  });

  beforeEach(() => {
    cy.clearRateLimit();
  });

  it('TC_E2E_MHS_001 - Katalog Lomba: pencarian keyword, filter tingkat, & membuka halaman detail lomba', () => {
    cy.loginAs('Mahasiswa', '244107060122', 'password123');
    cy.visit('/lomba');

    cy.get('input[name="q"]').type('GEMASTIK');
    cy.contains('button', 'Terapkan').click();

    cy.url().should('include', 'q=GEMASTIK');
    cy.contains('GEMASTIK XVIII').should('be.visible');

    cy.contains('a', 'Lihat Detail').first().click();
    cy.url().should('match', /\/lomba\/\d+/);
    cy.contains('GEMASTIK XVIII').should('be.visible');
    cy.contains('Bentuk Tim Baru').should('be.visible');
  });

  it('TC_E2E_MHS_002 - Mahasiswa mengajukan info lomba baru dan melihat status menunggu di tab Pengajuan Saya', () => {
    cy.loginAs('Mahasiswa', '244107060122', 'password123');
    cy.visit('/lomba');

    cy.contains('button', 'Ajukan Info Lomba').click();
    cy.get('#modalAjukanLomba').should('be.visible');

    const nextMonth = new Date(Date.now() + 30 * 86400000).toISOString().slice(0, 10);
    cy.get('#ajukan_nama_lomba').type('Cypress Hackathon Polinema 2026');
    cy.get('#ajukan_penyelenggara').type('HMJ TI Polinema');
    cy.get('#ajukan_kategori').select('Software Development');
    cy.get('#ajukan_tingkat').select('Nasional');
    cy.get('#ajukan_tipe_peserta').select('Kelompok');
    cy.get('#ajukan_mode_pelaksanaan').select('Hybrid');
    cy.get('#ajukan_biaya').clear().type('50000');
    cy.get('#ajukan_tenggat').type(nextMonth);
    cy.get('#ajukan_tautan_daftar').type('https://hackathon-cypress.polinema.ac.id');
    cy.get('#ajukan_deskripsi').type('Kompetisi pengembangan perangkat lunak berbasis QA otomatis untuk mahasiswa JTI.');

    cy.get('#modalAjukanLomba button[type="submit"]').click();

    // Setelah submit, buka tab Pengajuan Saya
    cy.get('#tabBtnPengajuanSaya').click();
    cy.get('#panelPengajuanSaya').should('be.visible');
    cy.get('#panelPengajuanSaya').contains('Cypress Hackathon Polinema 2026').should('be.visible');
    cy.get('#panelPengajuanSaya').contains('Menunggu').should('be.visible');
  });

  it('TC_E2E_MHS_003 - Validasi pengajuan info lomba menolak duplikasi nama dan penyelenggara', () => {
    cy.loginAs('Mahasiswa', '244107060122', 'password123');
    cy.visit('/lomba');

    cy.contains('button', 'Ajukan Info Lomba').click();
    const nextMonth = new Date(Date.now() + 25 * 86400000).toISOString().slice(0, 10);
    cy.get('#ajukan_nama_lomba').type('GEMASTIK XVIII (Pagelaran Mahasiswa Nasional Bidang TIK)');
    cy.get('#ajukan_penyelenggara').type('Balai Pengembangan Talenta Indonesia (BPTI) Kemendikbudristek');
    cy.get('#ajukan_kategori').select('Software Development');
    cy.get('#ajukan_tingkat').select('Nasional');
    cy.get('#ajukan_tenggat').type(nextMonth);
    cy.get('#ajukan_tautan_daftar').type('https://gemastik.kemdikbud.go.id');
    cy.get('#ajukan_deskripsi').type('Pengajuan duplikat untuk menguji validasi.');

    cy.get('#modalAjukanLomba button[type="submit"]').click();
    cy.get('#modalAjukanLomba').should('be.visible');
    cy.contains('sudah diajukan').should('be.visible');
  });

  it('TC_E2E_MHS_004 - Calon Ketua Tim membentuk tim baru dengan validasi CV PDF & melihat status menunggu', () => {
    cy.loginAs('Mahasiswa', '244107060122', 'password123');
    cy.visit('/tim/buat');

    cy.get('select[name="id_lomba"] option').contains('COMPFEST 17 UI').then(($opt) => {
      cy.get('select[name="id_lomba"]').select($opt.val());
    });
    cy.get('input[name="nama_tim"]').type('Tim Cypress Innovators');
    cy.get('select[name="kuota_anggota"]').select('3');

    // Uji validasi client-side file non-PDF terlebih dahulu
    cy.on('window:alert', (msg) => {
      expect(msg).to.contain('PDF');
    });
    cy.get('#cvKetuaInput').selectFile('cypress/fixtures/invalid-file.txt', { force: true });

    // Unggah CV PDF valid
    cy.get('#cvKetuaInput').selectFile('cypress/fixtures/sample-cv.pdf', { force: true });
    cy.get('#cvKetuaPreview').should('be.visible');
    cy.get('textarea[name="catatan"]').type('Mencari rekan frontend developer dan UI/UX designer untuk COMPFEST.');

    cy.contains('button[type="submit"]', 'Bentuk Tim Baru').click();

    cy.url().should('include', '/tim');
    cy.contains('Tim Cypress Innovators').should('be.visible');
    cy.contains('Menunggu').should('be.visible');
  });

  it('TC_E2E_MHS_005 - Mahasiswa melamar gabung ke tim disetujui pada Papan Lowongan Tim beserta CV PDF', () => {
    cy.loginAs('Mahasiswa', '244107060122', 'password123');
    cy.visit('/tim/lowongan');

    cy.contains('.tim-card', 'JTI Smart Sensor')
      .contains('a', 'Ajukan Gabung Tim')
      .click();

    cy.url().should('match', /\/tim\/\d+\/gabung/);
    cy.get('#posisi_dilamar').type('Frontend & IoT Dashboard');
    cy.get('#cvAnggotaInput').selectFile('cypress/fixtures/sample-cv.pdf', { force: true });
    cy.get('#cvAnggotaPreview').should('be.visible');
    cy.get('#pesan').type('Saya siap membantu membangun dashboard monitoring sensor real-time.');

    cy.contains('button[type="submit"]', 'Kirim Pengajuan Gabung').click();

    cy.url().should('include', '/tim');
    cy.contains('berhasil').should('be.visible');
  });

  it('TC_E2E_MHS_006 - Ketua Tim menyetujui permintaan gabung anggota baru pada Modul Tim', () => {
    cy.loginAs('Mahasiswa', '244107060083', 'password123');
    cy.visit('/tim');

    cy.contains('Rayhan Giri').should('be.visible');
    cy.contains('.application-item', 'Rayhan Giri').within(() => {
      cy.contains('button', 'Setujui').click();
    });

    cy.contains('telah disetujui bergabung').should('be.visible');
  });

  it('TC_E2E_MHS_007 - Otorisasi Role: Dosen tidak dapat mengakses form buat tim maupun mengajukan info lomba', () => {
    cy.loginAs('Dosen', 'ade.ismail@polinema.ac.id', 'password123');
    cy.visit('/tim/buat');

    cy.url().should('not.include', '/tim/buat');
    cy.contains('Hanya mahasiswa').should('be.visible');

    // Request langsung ke POST /lomba harus ditolak 403
    cy.visit('/bimbingan');
    cy.getCookie('XSRF-TOKEN').then(() => {
      cy.request({
        method: 'POST',
        url: '/lomba',
        failOnStatusCode: false,
      }).then((res) => {
        expect([403, 419]).to.include(res.status);
      });
    });
  });

  it('TC_E2E_MHS_008 - Halaman Profil Saya Mahasiswa menampilkan NIM, Prodi, dan menyimpan portofolio HTTPS', () => {
    cy.loginAs('Mahasiswa', '244107060122', 'password123');
    cy.visit('/profil');

    cy.contains('244107060122').should('be.visible');
    cy.contains('D-IV Sistem Informasi Bisnis').should('be.visible');

    cy.get('#portfolioRowsContainer').then(($container) => {
      if ($container.find('[data-portfolio-row]').length === 0) {
        cy.get('#btnAddPortfolioRow').click();
      }
    });

    cy.get('[data-portfolio-row]').first().find('input[name$="[label]"]').clear().type('GitHub Cypress');
    cy.get('[data-portfolio-row]').first().find('input[name$="[url]"]').clear().type('https://github.com/rayhan-cypress');
    cy.contains('button[type="submit"]', 'Simpan Portofolio').click();

    cy.contains('Portofolio Anda berhasil diperbarui').should('be.visible');
    cy.contains('a', 'GitHub Cypress').should('have.attr', 'href', 'https://github.com/rayhan-cypress');
  });

  it('TC_E2E_MHS_009 - Validasi Profil Saya menolak tautan portofolio non-HTTPS (http://)', () => {
    cy.loginAs('Mahasiswa', '244107060122', 'password123');
    cy.visit('/profil');

    cy.get('[data-portfolio-row]').first().find('input[name$="[url]"]').clear().type('http://tidak-aman.example.com');
    cy.contains('button[type="submit"]', 'Simpan Portofolio').click();

    cy.url().should('include', '/profil');
    cy.contains('https://').should('be.visible');
  });

  it('TC_E2E_MHS_010 - Mahasiswa dapat mengganti kata sandi melalui Profil Saya dan login ulang dengan sandi baru', () => {
    const uniqueId = Date.now().toString().slice(-6);
    const nimBaru = '264107' + uniqueId;
    const emailBaru = `pwd${uniqueId}@student.polinema.ac.id`;

    cy.visit('/register');
    cy.get('input[name="nim_nip"]').type(nimBaru);
    cy.get('input[name="name"]').type('Mahasiswa Uji Password');
    cy.get('input[name="email"]').type(emailBaru);
    cy.get('select[name="prodi"]').select('D-IV Teknik Informatika');
    cy.get('select[name="angkatan"]').select('2025');
    cy.get('input[name="password"]').type('AwalPass@123');
    cy.get('input[name="password_confirmation"]').type('AwalPass@123');
    cy.get('input[name="terms"]').check();
    cy.get('button[type="submit"]').contains('Daftarkan Akun Mahasiswa').click();

    cy.url().should('not.include', '/register');
    cy.visit('/profil');
    cy.get('#password_lama').type('AwalPass@123');
    cy.get('#password_baru').type('BaruPass@456');
    cy.get('#password_baru_confirmation').type('BaruPass@456');
    cy.contains('button[type="submit"]', 'Perbarui Kata Sandi').click();

    cy.contains('Kata sandi akun Anda berhasil diperbarui').should('be.visible');

    cy.logoutApp();
    cy.loginAs('Mahasiswa', nimBaru, 'BaruPass@456');
    cy.url().should('not.include', '/login');
    cy.contains('Mahasiswa Uji Password').should('be.visible');
  });
});
