import { setupFeatureFlags } from '../../../support/setupFeatureFlags'

describe('Public trash after a first moderation refusal', () => {
  setupFeatureFlags({ project_trash: true })

  beforeEach(() => {
    cy.task('db:restore')
    cy.task('run:sql', "UPDATE step SET private = 0, is_enabled = 1 WHERE id = 'priorModerationStep'")
    cy.task(
      'run:sql',
      "UPDATE proposal SET proposal_form_id = 'priorModerationForm', author_id = 'userKiroule', participant_id = NULL, title = 'Proposition visible en corbeille', slug = 'cypress-premier-refus-visible', reference = 990001, published = 0, publishedAt = NULL, is_draft = 0, is_archived = 0, requires_prior_moderation = 1, moderated_at = '2026-01-02 10:00:00', trashed_status = 'visible', trashed_at = '2026-01-02 10:00:00', trashed_reason = 'Motif public du refus visible', deleted_at = NULL WHERE id = 'proposal1'",
    )
    cy.task(
      'run:sql',
      "UPDATE proposal SET proposal_form_id = 'priorModerationForm', author_id = 'userKiroule', participant_id = NULL, title = 'TITRE SECRET MASQUE CYPRESS', slug = 'cypress-premier-refus-secret', reference = 990002, published = 0, publishedAt = NULL, is_draft = 0, is_archived = 0, requires_prior_moderation = 1, moderated_at = '2026-01-02 10:00:00', trashed_status = 'invisible', trashed_at = '2026-01-02 10:00:00', trashed_reason = 'Motif public du refus masque', deleted_at = NULL WHERE id = 'proposal2'",
    )
    cy.clearCookies()
  })

  afterEach(() => cy.task('db:restore'))

  it('shows both cards while withholding the hidden title, link and identifier', () => {
    cy.interceptGraphQLOperation({ operationName: 'ProjectTrashQuery' })
    cy.visit('/projects/cypress-prior-moderation/trashed')
    cy.wait('@ProjectTrashQuery').then(({ response }) => {
      expect(response?.body.errors).not.to.exist
      expect(JSON.stringify(response?.body)).not.to.contain('TITRE SECRET MASQUE CYPRESS')
      expect(JSON.stringify(response?.body)).not.to.contain('cypress-premier-refus-secret')
      expect(JSON.stringify(response?.body)).not.to.contain('UHJvcG9zYWw6cHJvcG9zYWwy')
    })
    cy.get('#cookie-decline-button').should('be.visible').click()
    cy.get('#cookie-banner').should('not.be.visible')
    cy.get('a[href*="cypress-premier-refus-visible"]').should('be.visible').invoke('text').then(text => {
      expect(text.replace(/\s+/g, '')).to.contain('Propositionvisibleencorbeille')
    })
    cy.contains('Motif public du refus visible').should('be.visible')
    cy.contains('Motif public du refus masque')
      .closest('li')
      .within(() => {
        cy.contains('TITRE SECRET MASQUE CYPRESS').should('not.exist')
        cy.get('a').should('not.exist')
        cy.contains('ptondereau').should('be.visible')
        cy.get('.excerpt.small').first().should('contain', '20')
      })
    cy.screenshot('point-9-corbeille-visible-et-masquee', { capture: 'viewport' })
    cy.screenshot('point-9-corbeille-visible-et-masquee-complet', { capture: 'fullPage' })
    cy.get('a[href*="cypress-premier-refus-visible"]').click()
    cy.location('pathname').should('include', 'cypress-premier-refus-visible')
    cy.contains('Proposition visible en corbeille').should('be.visible')
    cy.get('#ProposalPageHeader').should('be.visible').scrollIntoView()
    cy.screenshot('point-9-premier-refus-visible', { capture: 'viewport' })
    cy.screenshot('point-9-premier-refus-visible-complet', { capture: 'fullPage' })
  })
})
