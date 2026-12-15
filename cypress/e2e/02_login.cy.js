/**
 * Test Suite: Login Multi-Aktor, Keamanan Sesi & SSO Polinema
 * Modul: Login - RuangLombaJTI
 * Test Cases: TC_LOGIN_001 s/d TC_LOGIN_013
 */

describe('Modul Login & SSO - RuangLombaJTI', () => {
  before(() => {
    cy.resetAppState();
  });

  beforeEach(() => {
    cy.clearRateLimit();
    cy.visit('/login');
  });

  it('TC_LOGIN_001 - Memeriksa login mahasiswa dengan NIM & password valid', () => {
    cy.contains('.role-tab-btn', 'Mahasiswa').click();
    cy.get('input[name="login"]').type('244107060116');
    cy.get('input[name="password"]').type('password123');
    cy.get('button[type="submit"]').click();

    cy.url().should('not.include', '/login');
    cy.contains('Dashboard Analitik').should('be.visible');
    cy.contains('Sastra Maheva Zaky').should('be.visible');
    cy.contains('Mahasiswa').should('be.visible');
  });

  it('TC_LOGIN_002 - Memeriksa login dengan username valid dan password salah', () => {
    cy.contains('.role-tab-btn', 'Mahasiswa').click();
    cy.get('input[name="login"]').type('244107060116');
    cy.get('input[name="password"]').type('passwordsalah');
    cy.get('button[type="submit"]').click();

    cy.get('.alert-danger').should('be.visible');
    cy.contains('Kata sandi salah').should('be.visible');
    cy.url().should('include', '/login');
  });

  it('TC_LOGIN_003 - Memeriksa login dengan username tidak terdaftar dan password valid', () => {
    cy.contains('.role-tab-btn', 'Mahasiswa').click();
    cy.get('input[name="login"]').type('999999999999');
    cy.get('input[name="password"]').type('password123');
    cy.get('button[type="submit"]').click();

    cy.get('.alert-danger').should('be.visible');
    cy.url().should('include', '/login');
  });

  it('TC_LOGIN_004 - Memeriksa login dengan username dan password tidak valid', () => {
    cy.contains('.role-tab-btn', 'Mahasiswa').click();
    cy.get('input[name="login"]').type('nim_salah_total');
    cy.get('input[name="password"]').type('pwd_salah_total');
    cy.get('button[type="submit"]').click();

    cy.get('.alert-danger').should('be.visible');
    cy.url().should('include', '/login');
  });

  it('TC_LOGIN_005 - Memeriksa login dosen dengan email kampus & password valid', () => {
    cy.contains('.role-tab-btn', 'Dosen').click();
    cy.get('input[name="login"]').type('ade.ismail@polinema.ac.id');
    cy.get('input[name="password"]').type('password123');
    cy.get('button[type="submit"]').click();

    cy.url().should('not.include', '/login');
    cy.contains('Ade Ismail').should('be.visible');
    cy.contains('Dosen').should('be.visible');
  });

  it('TC_LOGIN_006 - Memeriksa login admin dengan email & password valid', () => {
    cy.contains('.role-tab-btn', 'Admin JTI').click();
    cy.get('input[name="login"]').type('admin.jti@polinema.ac.id');
    cy.get('input[name="password"]').type('password123');
    cy.get('button[type="submit"]').click();

    cy.url().should('include', '/admin');
    cy.contains('Panel Administrator').should('be.visible');
  });

  it('TC_LOGIN_007 - Memeriksa login default tanpa mengganti tab role', () => {
    cy.get('input#roleInput').should('have.value', 'mahasiswa');
    cy.get('input[name="login"]').type('244107060116');
    cy.get('input[name="password"]').type('password123');
    cy.get('button[type="submit"]').click();

    cy.url().should('not.include', '/login');
    cy.contains('Dashboard Analitik').should('be.visible');
  });

  it('TC_LOGIN_008 - Memeriksa login dengan input akun yang berbeda role', () => {
    cy.contains('.role-tab-btn', 'Dosen').click();
    cy.get('input[name="login"]').type('244107060116');
    cy.get('input[name="password"]').type('password123');
    cy.get('button[type="submit"]').click();

    cy.get('.alert-danger').should('be.visible');
    cy.url().should('include', '/login');
  });

  it('TC_LOGIN_009 - Memeriksa login dengan NIM/email kosong', () => {
    cy.get('input[name="password"]').type('password123');
    cy.get('button[type="submit"]').click();

    cy.get('input[name="login"]:invalid').should('exist');
    cy.url().should('include', '/login');
  });

  it('TC_LOGIN_010 - Memeriksa login dengan password kosong', () => {
    cy.get('input[name="login"]').type('244107060116');
    cy.get('button[type="submit"]').click();

    cy.get('input[name="password"]:invalid').should('exist');
    cy.url().should('include', '/login');
  });

  it('TC_LOGIN_011 - Memeriksa fitur tampil/sembunyikan password', () => {
    cy.get('#passwordInput').type('passwordRahasia123');
    cy.get('#passwordInput').should('have.attr', 'type', 'password');

    cy.get('.password-toggle').click();
    cy.get('#passwordInput').should('have.attr', 'type', 'text');

    cy.get('.password-toggle').click();
    cy.get('#passwordInput').should('have.attr', 'type', 'password');
  });

  it('TC_LOGIN_012 - Memeriksa akses dashboard analitik publik tanpa login', () => {
    cy.visit('/');
    cy.contains('Dashboard Analitik').should('be.visible');
  });

  it('TC_LOGIN_013 - Memeriksa login mahasiswa melalui Portal SSO Polinema (SIAKAD)', () => {
    cy.contains('a', 'Polinema').click();
    cy.url().should('include', '/auth/sso/polinema');
    cy.contains('POLITEKNIK NEGERI MALANG').should('be.visible');

    cy.get('input[name="nim"]').type('244107060116');
    cy.get('input[name="password"]').type('password123');
    cy.get('button.btn-sso-submit').click();

    cy.url().should('not.include', '/auth/sso/polinema');
    cy.contains('Dashboard Analitik').should('be.visible');
    cy.contains('Sastra Maheva Zaky').should('be.visible');
  });
});
