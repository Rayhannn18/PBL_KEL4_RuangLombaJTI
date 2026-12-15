/**
 * Test Suite: Registrasi Akun Mahasiswa & Validasi Real-Time Password
 * Modul: Registrasi - RuangLombaJTI
 * Test Cases: TC_REG_001 s/d TC_REG_012
 */

describe('Modul Registrasi - RuangLombaJTI', () => {
  before(() => {
    cy.resetAppState();
  });

  beforeEach(() => {
    cy.clearRateLimit();
    cy.visit('/register');
  });

  it('TC_REG_001 - Registrasi mahasiswa dengan seluruh data valid', () => {
    const uniqueId = Date.now().toString().slice(-6);
    const validNIM = '264107' + uniqueId;
    const validEmail = `mhs${uniqueId}@student.polinema.ac.id`;

    cy.get('input[name="nim_nip"]').type(validNIM);
    cy.get('input[name="name"]').type('Mahasiswa Cypress Test');
    cy.get('input[name="email"]').type(validEmail);
    cy.get('select[name="prodi"]').select('D-IV Sistem Informasi Bisnis');
    cy.get('select[name="angkatan"]').select('2024');
    cy.get('input[name="password"]').type('CypressPass123!');
    cy.get('input[name="password_confirmation"]').type('CypressPass123!');
    cy.get('input[name="terms"]').check();

    cy.get('button[type="submit"]').contains('Daftarkan Akun Mahasiswa').click();

    cy.url().should('not.include', '/register');
    cy.contains('Dashboard Analitik').should('be.visible');
    cy.contains('Mahasiswa Cypress Test').should('be.visible');
  });

  it('TC_REG_002 - Registrasi akun mahasiswa dengan NIM kosong', () => {
    cy.get('input[name="name"]').type('Mahasiswa Test');
    cy.get('input[name="email"]').type('mhs.test@student.polinema.ac.id');
    cy.get('select[name="prodi"]').select('D-IV Sistem Informasi Bisnis');
    cy.get('select[name="angkatan"]').select('2024');
    cy.get('input[name="password"]').type('CypressPass123!');
    cy.get('input[name="password_confirmation"]').type('CypressPass123!');
    cy.get('input[name="terms"]').check();

    cy.get('button[type="submit"]').click();

    cy.get('input[name="nim_nip"]:invalid').should('exist');
    cy.url().should('include', '/register');
  });

  it('TC_REG_003 - Memeriksa registrasi dengan nama lengkap kosong', () => {
    cy.get('input[name="nim_nip"]').type('264107060099');
    cy.get('input[name="email"]').type('mhs.test@student.polinema.ac.id');
    cy.get('select[name="prodi"]').select('D-IV Sistem Informasi Bisnis');
    cy.get('select[name="angkatan"]').select('2024');
    cy.get('input[name="password"]').type('CypressPass123!');
    cy.get('input[name="password_confirmation"]').type('CypressPass123!');
    cy.get('input[name="terms"]').check();

    cy.get('button[type="submit"]').click();

    cy.get('input[name="name"]:invalid').should('exist');
    cy.url().should('include', '/register');
  });

  it('TC_REG_004 - Memeriksa registrasi dengan email kosong', () => {
    cy.get('input[name="nim_nip"]').type('264107060099');
    cy.get('input[name="name"]').type('Mahasiswa Test');
    cy.get('select[name="prodi"]').select('D-IV Sistem Informasi Bisnis');
    cy.get('select[name="angkatan"]').select('2024');
    cy.get('input[name="password"]').type('CypressPass123!');
    cy.get('input[name="password_confirmation"]').type('CypressPass123!');
    cy.get('input[name="terms"]').check();

    cy.get('button[type="submit"]').click();

    cy.get('input[name="email"]:invalid').should('exist');
    cy.url().should('include', '/register');
  });

  it('TC_REG_005 - Memeriksa registrasi dengan format email tidak valid', () => {
    cy.get('input[name="nim_nip"]').type('264107060099');
    cy.get('input[name="name"]').type('Mahasiswa Test');
    cy.get('input[name="email"]').type('sastrazaky23gmail.com');
    cy.get('select[name="prodi"]').select('D-IV Sistem Informasi Bisnis');
    cy.get('select[name="angkatan"]').select('2024');
    cy.get('input[name="password"]').type('CypressPass123!');
    cy.get('input[name="password_confirmation"]').type('CypressPass123!');
    cy.get('input[name="terms"]').check();

    cy.get('button[type="submit"]').click();

    cy.get('input[name="email"]:invalid').should('exist');
    cy.url().should('include', '/register');
  });

  it('TC_REG_006 - Memeriksa registrasi tanpa memilih program studi', () => {
    cy.get('input[name="nim_nip"]').type('264107060099');
    cy.get('input[name="name"]').type('Mahasiswa Test');
    cy.get('input[name="email"]').type('test.prodi@student.polinema.ac.id');
    cy.get('select[name="angkatan"]').select('2024');
    cy.get('input[name="password"]').type('CypressPass123!');
    cy.get('input[name="password_confirmation"]').type('CypressPass123!');
    cy.get('input[name="terms"]').check();

    cy.get('button[type="submit"]').click();

    cy.get('select[name="prodi"]:invalid').should('exist');
    cy.url().should('include', '/register');
  });

  it('TC_REG_007 - Validasi real-time & pre-submit guard menolak password < 6 karakter tanpa reload', () => {
    cy.get('input[name="nim_nip"]').type('264107060099');
    cy.get('input[name="name"]').type('Mahasiswa Test');
    cy.get('input[name="email"]').type('test.pwd@student.polinema.ac.id');
    cy.get('select[name="prodi"]').select('D-IV Sistem Informasi Bisnis');
    cy.get('select[name="angkatan"]').select('2024');
    cy.get('input[name="password"]').type('12345');
    cy.get('input[name="password_confirmation"]').type('12345');
    cy.get('input[name="terms"]').check();

    // Checklist real-time langsung menandai error sebelum submit
    cy.get('#rule-length').should('have.class', 'rule-invalid');
    cy.get('#rule-letter').should('have.class', 'rule-invalid');
    cy.get('#rule-special').should('have.class', 'rule-invalid');

    cy.get('button[type="submit"]').click();

    cy.get('#passwordRulesBox').should('have.class', 'pulse-warning');
    cy.url().should('include', '/register');
  });

  it('TC_REG_008 - Validasi real-time menolak konfirmasi password yang tidak sesuai', () => {
    cy.get('input[name="nim_nip"]').type('264107060099');
    cy.get('input[name="name"]').type('Mahasiswa Test');
    cy.get('input[name="email"]').type('test.mismatch@student.polinema.ac.id');
    cy.get('select[name="prodi"]').select('D-IV Sistem Informasi Bisnis');
    cy.get('select[name="angkatan"]').select('2024');
    cy.get('input[name="password"]').type('CypressPass123!');
    cy.get('input[name="password_confirmation"]').type('CypressPass999!');
    cy.get('input[name="terms"]').check();

    cy.get('#rule-match').should('have.class', 'rule-invalid');
    cy.get('#pwdStrengthLabel').should('contain', 'Kuat (Cek Ulang)');

    cy.get('button[type="submit"]').click();

    cy.get('#passwordRulesBox').should('have.class', 'pulse-warning');
    cy.url().should('include', '/register');
  });

  it('TC_REG_009 - Memeriksa registrasi menggunakan email yang sudah terdaftar', () => {
    const uniqueId = Date.now().toString().slice(-6);
    cy.get('input[name="nim_nip"]').type('264107' + uniqueId);
    cy.get('input[name="name"]').type('Mahasiswa Duplikat Email');
    cy.get('input[name="email"]').type('sastra.maheva@student.polinema.ac.id');
    cy.get('select[name="prodi"]').select('D-IV Sistem Informasi Bisnis');
    cy.get('select[name="angkatan"]').select('2024');
    cy.get('input[name="password"]').type('CypressPass123!');
    cy.get('input[name="password_confirmation"]').type('CypressPass123!');
    cy.get('input[name="terms"]').check();

    cy.get('button[type="submit"]').click();

    cy.get('.alert-danger').should('be.visible');
    cy.url().should('include', '/register');
  });

  it('TC_REG_010 - Memeriksa registrasi menggunakan NIM yang sudah terdaftar', () => {
    const uniqueId = Date.now().toString().slice(-6);
    cy.get('input[name="nim_nip"]').type('244107060116');
    cy.get('input[name="name"]').type('Mahasiswa Duplikat NIM');
    cy.get('input[name="email"]').type(`unik${uniqueId}@student.polinema.ac.id`);
    cy.get('select[name="prodi"]').select('D-IV Sistem Informasi Bisnis');
    cy.get('select[name="angkatan"]').select('2024');
    cy.get('input[name="password"]').type('CypressPass123!');
    cy.get('input[name="password_confirmation"]').type('CypressPass123!');
    cy.get('input[name="terms"]').check();

    cy.get('button[type="submit"]').click();

    cy.get('.alert-danger').should('be.visible');
    cy.url().should('include', '/register');
  });

  it('TC_REG_011 - Indikator ketentuan & kekuatan password real-time berubah hijau saat syarat terpenuhi', () => {
    cy.get('#passwordRulesBox').should('be.visible');
    cy.get('#pwdStrengthLabel').should('contain', 'Belum diisi');

    cy.get('input[name="password"]').type('abc');
    cy.get('#rule-length').should('have.class', 'rule-invalid');
    cy.get('#rule-letter').should('have.class', 'rule-valid');
    cy.get('#pwdStrengthLabel').should('contain', 'Lemah');

    cy.get('input[name="password"]').clear().type('Polinema@2026');
    cy.get('input[name="password_confirmation"]').type('Polinema@2026');

    cy.get('#rule-length').should('have.class', 'rule-valid');
    cy.get('#rule-letter').should('have.class', 'rule-valid');
    cy.get('#rule-special').should('have.class', 'rule-valid');
    cy.get('#rule-match').should('have.class', 'rule-valid');
    cy.get('#pwdStrengthLabel').should('contain', 'Kuat & Cocok');
  });

  it('TC_REG_012 - Registrasi dengan email non-Polinema ditolak dan nilai input lama tetap tersimpan', () => {
    cy.get('input[name="nim_nip"]').type('264107060888');
    cy.get('input[name="name"]').type('Mahasiswa Gmail');
    cy.get('input[name="email"]').type('bukan.polinema@gmail.com');
    cy.get('select[name="prodi"]').select('D-IV Teknik Informatika');
    cy.get('select[name="angkatan"]').select('2025');
    cy.get('input[name="password"]').type('CypressPass123!');
    cy.get('input[name="password_confirmation"]').type('CypressPass123!');
    cy.get('input[name="terms"]').check();

    cy.get('button[type="submit"]').click();

    cy.get('.alert-danger').should('be.visible').and('contain', 'polinema.ac.id');
    cy.get('input[name="nim_nip"]').should('have.value', '264107060888');
    cy.get('input[name="name"]').should('have.value', 'Mahasiswa Gmail');
    cy.get('input[name="email"]').should('have.value', 'bukan.polinema@gmail.com');
  });
});
