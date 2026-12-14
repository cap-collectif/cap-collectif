import { ProposalPage } from '~e2e/pages'
import { setupFeatureFlags } from '../../../support/setupFeatureFlags'

/**
 * @cypress-status compliant
 * @cypress-reason Checks the author's deletion action against a real moderated proposal.
 */
describe('Author deletion of a pending proposal', () => {
  setupFeatureFlags({ new_new_vote_step: true })

  beforeEach(() => {
    cy.task('db:restore')
    cy.directLoginAs('user')
  })

  for (const preventDelete of [true, false]) {
    it(`${preventDelete ? 'hides' : 'shows'} deletion when the step ${
      preventDelete ? 'prevents' : 'allows'
    } it`, () => {
      cy.task(
        'run:sql',
        `UPDATE step SET prevent_proposal_delete = ${preventDelete ? 1 : 0} WHERE id = 'priorModerationStep'`,
      )
      ProposalPage.visitCollectStepPage({ project: 'cypress-prior-moderation', step: 'depot-modere-cypress' })
      cy.interceptGraphQLOperation({ operationName: 'CreateProposalMutation' })
      cy.get('#add-proposal').should('be.visible').click()
      cy.get('#proposal_title').should('be.visible').type('Proposition à modérer - suppression Cypress')
      cy.get('#proposal_body [contenteditable="true"]').should('be.visible').type('Description de test')
      cy.get('#confirm-proposal-create').should('be.enabled').click()
      cy.wait('@CreateProposalMutation')
        .its('response.body.data.createProposal.proposal.publicationStatus')
        .should('eq', 'MODERATED')
      cy.interceptGraphQLOperation({ operationName: 'ProposalPageQuery' })
      // Cypress queues commands rather than returning native promises.
      // eslint-disable-next-line jest/valid-expect-in-promise
      cy.get('@CreateProposalMutation')
        .its('response.body.data.createProposal.proposal.url')
        .then(url => cy.visit(url))
      cy.wait('@ProposalPageQuery').its('response.body.data.proposal.publicationStatus').should('eq', 'MODERATED')
      cy.get('#proposal-edit-button').should('be.visible')
      cy.get('#proposal-delete-button').should(preventDelete ? 'not.exist' : 'be.visible')
      cy.get('#proposal-edit-button').scrollIntoView()
      cy.screenshot(preventDelete ? 'point-5-suppression-interdite' : 'point-5-suppression-autorisee', { capture: 'viewport' })
    })
  }
})
