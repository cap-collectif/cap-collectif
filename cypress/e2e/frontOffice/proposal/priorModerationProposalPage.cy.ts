import { AdminProposalPage, ProposalPage } from '~e2e/pages'
import { setupFeatureFlags } from '../../../support/setupFeatureFlags'

/**
 * @cypress-status compliant
 * @cypress-reason Checks the pending proposal page from a real moderated submission.
 */
describe('Pending proposal page', () => {
  setupFeatureFlags({ new_new_vote_step: true })

  beforeEach(() => {
    cy.task('db:restore')
    cy.task('run:sql', "UPDATE step SET vote_type = 1 WHERE id = 'priorModerationStep'")
    cy.directLoginAs('user')
  })

  it('shows the moderation notice immediately before the description and no vote button', () => {
    ProposalPage.visitCollectStepPage({ project: 'cypress-prior-moderation', step: 'depot-modere-cypress' })
    cy.interceptGraphQLOperation({ operationName: 'CreateProposalMutation' })
    cy.get('#add-proposal').should('be.visible').click()
    cy.get('#proposal_title').should('be.visible').type('Proposition en attente Cypress')
    cy.get('#proposal_body [contenteditable="true"]').should('be.visible').type('Description de test Cypress')
    cy.get('#confirm-proposal-create').should('be.enabled').click()
    cy.wait('@CreateProposalMutation').its('response.body.errors').should('not.exist')
    cy.get('@CreateProposalMutation')
      .its('response.body.data.createProposal.proposal.publicationStatus')
      .should('eq', 'MODERATED')
    cy.get('@CreateProposalMutation').its('response.body.data.createProposal.proposal.url').as('proposalUrl')
    cy.interceptGraphQLOperation({ operationName: 'ProposalPageQuery' })
    // Cypress commands are queued; this is not a native promise.
    // eslint-disable-next-line jest/valid-expect-in-promise
    cy.get('@CreateProposalMutation')
      .its('response.body.data.createProposal.proposal.url')
      .then(url => {
        cy.visit(url)
      })
    cy.wait('@ProposalPageQuery').its('response.body.data.proposal.currentVotableStep.id').should('be.a', 'string')
    cy.get('#ProposalPageMainContent')
      .contains('front.contribution.proposal.awaiting-moderation.explain')
      .should('be.visible')
      .closest('#ProposalPageMainContent > *')
      .next()
      .should('contain', 'global.description')
    cy.get('#ProposalPageMainContent').contains('Description de test Cypress').should('be.visible')
    cy.get('#proposal-vote-btn').should('not.exist')

    // Publish the same proposal and verify that voting is available on this step.
    // eslint-disable-next-line jest/valid-expect-in-promise
    cy.get('@CreateProposalMutation')
      .its('response.body.data.createProposal.proposal.id')
      .then(id => {
        cy.directLoginAs('admin')
        cy.interceptGraphQLOperation({ operationName: 'ProposalAdminPageQuery' })
        AdminProposalPage.visit(atob(id).split(':')[1])
        cy.wait('@ProposalAdminPageQuery')
        cy.interceptGraphQLOperation({ operationName: 'ChangeProposalPublicationStatusMutation' })
        cy.get('#proposal_admin_content_publish').should('be.visible').and('be.enabled').click()
        return cy.wait('@ChangeProposalPublicationStatusMutation').its('response.body.errors').should('not.exist')
      })
    cy.directLoginAs('user')
    // eslint-disable-next-line jest/valid-expect-in-promise
    cy.get('@proposalUrl').then(url => cy.visit(url as string))
    cy.wait('@ProposalPageQuery').its('response.body.data.proposal.publicationStatus').should('eq', 'PUBLISHED')
    cy.get('#proposal-vote-btn').should('be.visible')
  })
})
