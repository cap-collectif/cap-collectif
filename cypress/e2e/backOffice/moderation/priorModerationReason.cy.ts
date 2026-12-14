import { AdminProposalPage } from '~e2e-pages/index'

describe('Mandatory moderation reason after publication', () => {
  beforeEach(() => {
    cy.task('db:restore')
    cy.task('run:sql', "UPDATE step SET is_proposal_moderation_enabled = 1 WHERE id = 'priorModerationStep'")
    cy.task(
      'run:sql',
      "UPDATE proposal SET proposal_form_id = 'priorModerationForm', reference = 999999, title = 'Proposition publiée — test motif obligatoire', published = 1, publishedAt = '2026-01-01 10:00:00', is_draft = 0, requires_prior_moderation = 1, moderated_at = '2026-01-01 10:00:00', is_archived = 0, trashed_status = NULL, trashed_at = NULL, deleted_at = NULL WHERE id = 'proposal1'",
    )
    cy.directLoginAs('admin')
  })

  afterEach(() => {
    cy.task('db:restore')
  })

  it('requires a reason to hide an already published proposal', () => {
    cy.interceptGraphQLOperation({ operationName: 'ProposalAdminPageQuery' })
    AdminProposalPage.visit('proposal1')
    cy.wait('@ProposalAdminPageQuery').its('response.body.errors').should('not.exist')
    AdminProposalPage.statusTab.click({ force: true })
    AdminProposalPage.statusTabPane.should('be.visible')
    AdminProposalPage.publicationStatusInput('PUBLISHED').should('be.checked')
    AdminProposalPage.selectPublicationStatus('TRASHED_NOT_VISIBLE')
    cy.get('#trashedReason').should('be.visible').focus().blur()
    cy.get('#proposal-change-state').should('be.disabled')
    cy.contains('admin.proposal.moderation.reason-required').should('be.visible')
    AdminProposalPage.statusTabPane.scrollIntoView()
    cy.screenshot('point-13-refus-masque-motif-obligatoire', { capture: 'viewport' })
  })
})
