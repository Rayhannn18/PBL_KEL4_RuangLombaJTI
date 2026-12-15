Cypress.Commands.add('resetAppState', () => {
  cy.task('resetDb');
});

Cypress.Commands.add('clearRateLimit', () => {
  cy.task('clearRateLimit');
});

Cypress.Commands.add('loginAs', (roleLabel, identifier, password = 'password123') => {
  cy.task('clearRateLimit');
  cy.visit('/login');
  cy.contains('.role-tab-btn', roleLabel).click();
  cy.get('input[name="login"]').clear().type(identifier);
  cy.get('input[name="password"]').clear().type(password);
  cy.get('button[type="submit"]').contains('Masuk ke Sistem').click();
});

Cypress.Commands.add('logoutApp', () => {
  cy.get('nav .nav-actions button').contains('Keluar').click();
});
