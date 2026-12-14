import { setupFeatureFlags } from '../../../support/setupFeatureFlags'

// Global ids of the ContactForm1 and ContactForm2 fixtures ("ContactForm:contactForm1", "ContactForm:contactForm2")
const CONTACT_FORM_1_ID = 'Q29udGFjdEZvcm06Y29udGFjdEZvcm0x'
const CONTACT_FORM_2_ID = 'Q29udGFjdEZvcm06Y29udGFjdEZvcm0y'

/**
 * @cypress-status compliant
 * @cypress-reason Saves the contact page and manages its contact forms, following the global settings spec.
 */
describe('Contact settings back office', () => {
  setupFeatureFlags({ unstable__sonata_migration_to_admin_next: true })

  const visitContactSettingsPage = () => {
    cy.interceptGraphQLOperation({ operationName: 'ContactSettingsFormQuery' })
    cy.visit('/admin-next/contact-settings', { failOnStatusCode: false })
    cy.wait('@ContactSettingsFormQuery').its('response.statusCode').should('not.eq', 500)
  }

  const saveContactFormModal = () => cy.get('[role="dialog"]').contains('button', 'global.save').click()

  beforeEach(() => {
    cy.task('db:restore')
    cy.directLoginAs('admin')
  })

  it('saves the contact page title', () => {
    const title = `Contact ${Date.now()}`
    visitContactSettingsPage()

    cy.get('#contact-page-title-fr-FR').clear().type(title)
    cy.interceptGraphQLOperation({ operationName: 'UpdateContactPageMutation' })
    cy.contains('button', 'global.save').click()
    cy.wait('@UpdateContactPageMutation').its('response.body.errors').should('be.undefined')

    visitContactSettingsPage()
    cy.get('#contact-page-title-fr-FR').should('have.value', title)
  })

  it('creates a contact form', () => {
    const title = `Formulaire ${Date.now()}`
    visitContactSettingsPage()

    cy.get('#create-contact-form').click()
    cy.get('#contact-form-title').type(title)
    cy.get('#contact-form-email').type('admin@test.com')
    cy.interceptGraphQLOperation({ operationName: 'AddContactFormMutation' })
    saveContactFormModal()
    cy.wait('@AddContactFormMutation').its('response.body.errors').should('be.undefined')

    cy.get('[role="dialog"]').should('not.exist')
    cy.contains(title).should('exist')
  })

  it('updates a contact form', () => {
    const title = `Formulaire modifié ${Date.now()}`
    visitContactSettingsPage()

    cy.get(`#edit-contact-form-${CONTACT_FORM_1_ID}`).click()
    cy.get('#contact-form-title').clear().type(title)
    cy.interceptGraphQLOperation({ operationName: 'UpdateContactFormMutation' })
    saveContactFormModal()
    cy.wait('@UpdateContactFormMutation').its('response.body.errors').should('be.undefined')

    cy.get('[role="dialog"]').should('not.exist')
    cy.contains(title).should('exist')
  })

  it('deletes a contact form', () => {
    visitContactSettingsPage()
    cy.contains('Contact form 2').should('exist')

    cy.get(`#delete-contact-form-${CONTACT_FORM_2_ID}`).click()
    cy.interceptGraphQLOperation({ operationName: 'RemoveContactFormMutation' })
    cy.get('[role="dialog"]').contains('button', 'global.delete').click()
    cy.wait('@RemoveContactFormMutation').its('response.body.errors').should('be.undefined')

    cy.contains('Contact form 2').should('not.exist')
  })
})
