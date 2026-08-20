describe('case authorization', () => {
  it('keeps an agent from opening a case that is not assigned to them', () => {
    cy.visit('/login')
    cy.get('#email').type('agent@flowops.test')
    cy.get('#password').type('password')
    cy.get('form').submit()

    cy.location('pathname').should('eq', '/')
    cy.contains('a', 'Duplicate charge on subscription renewal').first().click()

    cy.contains('Could not load this case.').should('be.visible')
  })

  it('hides the export request button from an agent', () => {
    cy.visit('/login')
    cy.get('#email').type('agent@flowops.test')
    cy.get('#password').type('password')
    cy.get('form').submit()
    cy.location('pathname').should('eq', '/')

    cy.visit('/exports')
    cy.contains('h1', 'Exports').should('be.visible')
    cy.contains('button', 'Request export').should('not.exist')
  })
})
