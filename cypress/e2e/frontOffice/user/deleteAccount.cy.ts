import { Base } from '~e2e-pages/index'
import { setupFeatureFlags } from '../../../support/setupFeatureFlags'

/**
 * @cypress-status compliant
 * @cypress-reason Exercises the real account deletion form, CSRF body and browser redirect with restored data and GraphQL synchronization.
 */
describe('Account deletion', () => {
  setupFeatureFlags({ profiles: true })

  beforeEach(() => {
    // Each scenario deletes the shared account, so retries also need a fresh database.
    cy.task('db:restore')
    cy.directLoginAs('user')
  })

  after(() => {
    // Unload the homepage before restoring the database and search index.
    cy.visit('/404.html')
    cy.task('db:restore')
  })
  ;['SOFT', 'HARD'].forEach(mode => {
    it(`submits ${mode} account deletion by POST and navigates back as anonymous`, () => {
      Base.visit({ path: '/profile/edit-profile#account', operationName: 'NavBarMenuQuery' })
      cy.intercept('GET', '**/profile/delete-account/csrf-token').as('DeletionCsrfToken')
      cy.intercept('POST', `**/profile/deleteAccount/${mode}`).as('DeleteAccount')
      cy.interceptGraphQLOperation({ operationName: 'NavbarRightQuery' })

      cy.get('#delete-account-profile-button').should('be.visible').click()
      cy.get(`#delete-account-${mode.toLowerCase()}`).should('be.visible').click()
      cy.get('#confirm-delete-form-submit').should('be.visible').click()

      return cy
        .wait('@DeletionCsrfToken')
        .then(({ response }) => {
          cy.wrap(response?.statusCode).should('eq', 200)
          return cy.wrap(response?.body.csrfToken).should('be.a', 'string').and('not.be.empty').as('csrfToken')
        })
        .wait('@DeleteAccount')
        .then(({ request, response }) => {
          cy.wrap(new URL(request.url).search).should('eq', '')
          const bodyToken =
            typeof request.body === 'string'
              ? new URLSearchParams(request.body).get('csrfToken')
              : request.body.csrfToken
          cy.get('@csrfToken').should('eq', bodyToken)
          cy.wrap(response?.statusCode).should('eq', 302)
          return cy.wrap(response?.headers.location).should('include', `?deleteType=${mode}`)
        })
        .wait('@NavbarRightQuery')
        .then(() => {
          cy.location('pathname').should('eq', '/')
          cy.location('search').should('eq', '')
          const notice = mode === 'SOFT' ? 'account-and-contents-anonymized' : 'account-and-contents-deleted'
          cy.contains('#symfony-flash-messages [role="alert"]', notice).should('be.visible')
          return cy.get('#navbar-username').should('not.exist')
        })
    })
  })
})
