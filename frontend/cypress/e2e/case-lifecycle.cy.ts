describe('case lifecycle', () => {
  it('takes a case from creation through resolution', () => {
    cy.visit('/')
    cy.location('pathname').should('eq', '/login')

    cy.get('#email').type('manager@flowops.test')
    cy.get('#password').type('password')
    cy.get('form').submit()

    cy.location('pathname').should('eq', '/')
    cy.contains('h1', 'Cases').should('be.visible')

    cy.contains('button', 'New case').click()
    cy.get('#case-title').type('Duplicate refund issued to customer wallet')
    cy.get('#case-description').type('Customer received two refunds for the same return.')
    cy.get('#case-priority').select('high')
    cy.contains('button', 'Create case').click()

    cy.location('pathname').should('match', /\/cases\/[0-9a-f-]{36}$/)
    cy.contains('h1', 'Duplicate refund issued to customer wallet').should('be.visible')

    cy.contains('button', 'Assign').click()
    cy.get('#assign-agent').select('Sofia Torres')
    cy.contains('form button', 'Assign').click()
    cy.contains('Assigned').should('be.visible')

    cy.contains('button', 'Start').click()
    cy.contains('In progress').should('be.visible')

    cy.contains('button', 'Resolve').click()
    cy.get('#action-value').type('Refund reversed and customer notified.')
    cy.contains('form button', 'Resolve').click()
    cy.contains('Resolved').should('be.visible')

    cy.contains('Activity').parent().within(() => {
      cy.contains('Case created.').should('be.visible')
      cy.contains('Case assigned.').should('be.visible')
      cy.contains('Work started on the case.').should('be.visible')
      cy.contains('Case resolved.').should('be.visible')
    })
  })
})
