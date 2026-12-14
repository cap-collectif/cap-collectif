import { setupFeatureFlags } from '../../../support/setupFeatureFlags'

/**
 * @cypress-status compliant
 * @cypress-reason Requests a revision on a fixture proposal and checks the resulting mutation.
 */
describe('Revision of a proposal awaiting prior moderation', () => {
  setupFeatureFlags({ proposal_revisions: true })

  beforeEach(() => {
    cy.task('db:restore')
    cy.task('run:sql', "UPDATE participant SET email = 'revision-cypress@example.test' WHERE id = 'participant3'")
    cy.task(
      'run:sql',
      "UPDATE proposal SET author_id = NULL, participant_id = 'participant3', published = 0, publishedAt = NULL, is_draft = 0, is_archived = 0, requires_prior_moderation = 1, moderated_at = NULL, trashed_status = NULL, deleted_at = NULL WHERE id = 'proposalIdf1'",
    )
    cy.task('run:sql', "UPDATE proposal_revision SET revision_state = 'revised' WHERE proposal_id = 'proposalIdf1'")
    cy.directLoginAs('admin')
  })

  afterEach(() => {
    cy.task('db:restore')
  })

  it('lets an administrator request a revision while keeping the proposal in moderation', () => {
    cy.visit('/admin/capco/app/proposal/proposalIdf1/edit')
    cy.get('#proposal_admin_content_revision').should('be.visible').and('be.enabled').click()
    cy.get('#proposal_revision_reason').should('be.visible').type('Préciser le contenu de la proposition')
    cy.get('#proposal_revision_body [contenteditable="true"]').should('be.visible').type('Merci de préciser votre proposition.')
    cy.get('.modal .rdt input').click()
    cy.get('.modal .rdtPicker .rdtNext').first().click()
    cy.get('.modal .rdtPicker td.rdtDay:not(.rdtOld):not(.rdtNew)').contains(/^15$/).click()
    cy.get('#send-proposal-revision').should('be.enabled')
    cy.screenshot('point-11-demande-revision', { capture: 'viewport' })
    cy.interceptGraphQLOperation({ operationName: 'AskProposalRevisionMutation' })
    cy.get('#send-proposal-revision').click()
    cy.wait('@AskProposalRevisionMutation').then(({ response }) => {
      expect(response?.body.errors).not.to.exist
      expect(response?.body.data.askProposalRevision.errorCode).to.be.null
    })
    cy.get('#send-proposal-revision').should('not.exist')
    cy.screenshot('point-11-revision-envoyee', { capture: 'viewport' })
    cy.interceptGraphQLOperation({ operationName: 'ProposalAdminPageQuery' })
    cy.reload()
    cy.wait('@ProposalAdminPageQuery').its('response.body.data.proposal.publicationStatus').should('eq', 'MODERATED')

  })
})
