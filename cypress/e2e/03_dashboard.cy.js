/**
 * Test Suite: Dashboard & Analitik Prestasi (Tailwind Redesign + Global Filter)
 * Modul: Dashboard - RuangLombaJTI
 * Test Cases: TC_DASH_001 s/d TC_DASH_012
 */

describe('Modul Dashboard & Analitik - RuangLombaJTI', () => {
  before(() => {
    cy.resetAppState();
  });

  beforeEach(() => {
    cy.clearRateLimit();
  });

  it('TC_DASH_001 - Memeriksa dashboard setelah login mahasiswa', () => {
    cy.loginAs('Mahasiswa', '244107060116', 'password123');

    cy.url().should('not.include', '/login');
    cy.contains('Dashboard Analitik').should('be.visible');
  });

  it('TC_DASH_002 - Memeriksa informasi akun pada topbar dashboard', () => {
    cy.loginAs('Mahasiswa', '244107060116', 'password123');

    cy.contains('Sastra Maheva Zaky').should('be.visible');
    cy.contains('Mahasiswa').should('be.visible');
  });

  it('TC_DASH_003 - Memeriksa statistik 5 kartu KPI pada dashboard', () => {
    cy.visit('/');

    cy.get('#kpiTotalPrestasi').should('be.visible');
    cy.get('#kpiTotalTim').should('be.visible');
    cy.get('#kpiLombaAktif').should('be.visible');
    cy.get('#kpiTotalLomba').should('be.visible');
    cy.get('#kpiTotalMahasiswa').should('be.visible');
    cy.get('#kpiTotalDosen').should('be.visible');

    cy.contains('Prestasi Juara').should('be.visible');
    cy.contains('Tim Kompetisi').should('be.visible');
    cy.contains('Lomba Terbuka').should('be.visible');
    cy.contains('Mahasiswa Aktif').should('be.visible');
    cy.contains('Dosen Pembimbing').should('be.visible');
  });

  it('TC_DASH_004 - Memeriksa elemen grafik/chart visual pada dashboard', () => {
    cy.visit('/');

    cy.get('canvas#chartProdi').should('exist');
    cy.get('canvas#chartTingkat').should('exist');
    cy.get('canvas#chartAngkatan').should('exist');
    cy.get('canvas#chartKategori').should('exist');
  });

  it('TC_DASH_005 - Memeriksa tabel rekapitulasi prestasi & juara terbaru', () => {
    cy.visit('/');

    cy.contains('Rekapitulasi Prestasi & Juara Terbaru').should('be.visible');
    cy.get('#rekapTable').should('be.visible');
    cy.get('#rekapTableBody tr.rekap-row').should('have.length.at.least', 1);
  });

  it('TC_DASH_006 - Memeriksa filter tahun pada global filter bar dashboard', () => {
    cy.visit('/');

    cy.get('#filterTahun').should('be.visible');
    cy.get('#filterTahun option').should('have.length.at.least', 2);
    const currentYear = new Date().getFullYear().toString();
    cy.get('#filterTahun').select(currentYear);
    cy.get('#activeFilterBadgesWrap').should('be.visible').and('contain', `Tahun: ${currentYear}`);
  });

  it('TC_DASH_007 - Memeriksa statistik berdasarkan program studi', () => {
    cy.visit('/');

    cy.contains('Partisipasi & Prestasi per Program Studi').should('be.visible');
    cy.contains('Perbandingan jumlah mahasiswa berkompetisi dan mahasiswa berprestasi antara D-IV SIB vs D-IV TI').should('be.visible');
  });

  it('TC_DASH_008 - Memeriksa navigasi menu navbar dashboard mahasiswa', () => {
    cy.loginAs('Mahasiswa', '244107060116', 'password123');

    cy.contains('.nav-link', 'Modul Bimbingan').click();
    cy.url().should('include', '/bimbingan');

    cy.contains('.nav-link', 'Dashboard Analitik').click();
    cy.url().should('include', '/');
    cy.contains('Dashboard Analitik & Rekapitulasi Lomba').should('be.visible');
  });

  it('TC_DASH_009 - Memeriksa logout dari dashboard mengakhiri sesi dengan aman', () => {
    cy.loginAs('Mahasiswa', '244107060116', 'password123');

    cy.logoutApp();

    cy.contains('a', 'Masuk').should('be.visible');
    cy.contains('a', 'Daftar').should('be.visible');
  });

  it('TC_DASH_010 - Memeriksa kelengkapan tampilan seluruh komponen Dashboard Analitik', () => {
    cy.visit('/');

    cy.contains('Dashboard Analitik & Rekapitulasi Lomba').should('be.visible');
    cy.contains('Sistem Informasi Manajemen Prestasi JTI').should('be.visible');

    cy.contains('Partisipasi & Prestasi per Program Studi').should('be.visible');
    cy.contains('Distribusi Tingkat Kompetisi').should('be.visible');
    cy.contains('Paling Sering Juara per Angkatan').should('be.visible');
    cy.contains('Kategori Kompetisi Paling Diminati').should('be.visible');

    cy.contains('Rekapitulasi Prestasi & Juara Terbaru').should('be.visible');
    cy.contains('Monitoring Progres Babak').should('be.visible');

    cy.get('footer').scrollIntoView().should('be.visible');
    cy.contains('footer', 'Jurusan Teknologi Informasi').should('be.visible');
  });

  it('TC_DASH_011 - Filter global Program Studi & Tingkat Kompetisi memperbarui data serta tombol Reset Filter bekerja', () => {
    cy.visit('/');

    cy.get('#filterProdi').select('D-IV Sistem Informasi Bisnis');
    cy.get('#activeFilterBadgesWrap').should('be.visible').and('contain', 'Prodi: D-IV Sistem Informasi Bisnis');

    cy.get('#filterTingkat').select('Nasional');
    cy.get('#activeFilterBadgesWrap').should('contain', 'Tingkat: Nasional');

    cy.get('#btnResetGlobalFilter').click();
    cy.get('#filterProdi').should('have.value', 'semua');
    cy.get('#filterTingkat').should('have.value', 'semua');
  });

  it('TC_DASH_012 - Klik baris rekapitulasi prestasi membuka modal detail prestasi & tim', () => {
    cy.visit('/');

    cy.get('#rekapTableBody tr.rekap-row').first().click();
    cy.get('#rekapDetailModal').should('be.visible');
    cy.get('#rekapModalTitle').invoke('text').should('not.eq', '-');

    cy.get('#btnCloseRekapModal').click();
    cy.get('#rekapDetailModal').should('not.be.visible');
  });
});
