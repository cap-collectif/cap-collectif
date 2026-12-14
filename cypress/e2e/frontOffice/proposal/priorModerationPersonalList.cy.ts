import { ProposalPage } from '~e2e/pages'
import { setupFeatureFlags } from '../../../support/setupFeatureFlags'

/**
 * @cypress-status compliant
 * @cypress-reason Checks private and public lists immediately after submitting a proposal.
 */
describe('Personal proposals awaiting moderation', () => {
  setupFeatureFlags({ new_new_vote_step: true })

  beforeEach(() => {
    cy.task('db:restore')
    cy.directLoginAs('user')
  })

  for (const moderated of [true, false]) {
    it(`places a ${moderated ? 'moderated' : 'published'} proposal in the correct list`, () => {
      if (!moderated) {
        cy.task('run:sql', "UPDATE step SET is_proposal_moderation_enabled = 0 WHERE id = 'priorModerationStep'")
      }
      const title = moderated ? 'Proposition privée Cypress' : 'Proposition publique Cypress'
      ProposalPage.visitCollectStepPage({ project: 'cypress-prior-moderation', step: 'depot-modere-cypress' })
      cy.interceptGraphQLOperation({ operationName: 'CreateProposalMutation' })
      cy.get('#add-proposal').should('be.visible').click()
      cy.get('#proposal_title').should('be.visible').type(title)
      cy.get('#proposal_body [contenteditable="true"]').should('be.visible').type('Description de test')
      cy.get('#confirm-proposal-create').should('be.enabled').click()
      cy.wait('@CreateProposalMutation')
        .its('response.body.data.createProposal.proposal.publicationStatus')
        .should('eq', moderated ? 'MODERATED' : 'PUBLISHED')

      if (moderated) {
        cy.contains('front.contribution.your-awaiting-moderation').should('be.visible')
        cy.contains('global.draft.only_visible_by_you').should('be.visible')
        cy.contains(title)
          .closest('.cap-card')
          .within(() => {
            cy.contains('a', 'admin.proposal.moderation.publication.view-proposal').should('have.attr', 'href')
            cy.contains('front.contribution.proposal.keep-editing').should('not.exist')
          })
        cy.get('body').should($body => {
          assert.notInclude($body.find('#proposals-list').text(), title)
        })
      } else {
        cy.get('#proposals-list').contains(title).should('be.visible')
      }
    })
  }
  it('keeps the existing public list unchanged when a moderated proposal is submitted', () => {
    const publicTitle = 'Témoin public Cypress'
    const pendingTitle = 'Proposition privée avec témoin Cypress'
    cy.task('run:sql', "UPDATE step SET is_proposal_moderation_enabled = 0 WHERE id = 'priorModerationStep'")
    ProposalPage.visitCollectStepPage({ project: 'cypress-prior-moderation', step: 'depot-modere-cypress' })
    cy.interceptGraphQLOperation({ operationName: 'CreateProposalMutation' })

    cy.get('#add-proposal').should('be.visible').click()
    cy.get('#proposal_title').should('be.visible').type(publicTitle)
    cy.get('#proposal_body [contenteditable="true"]').should('be.visible').type('Description publique')
    cy.get('#confirm-proposal-create').should('be.enabled').click()
    cy.wait('@CreateProposalMutation')
      .its('response.body.data.createProposal.proposal.publicationStatus')
      .should('eq', 'PUBLISHED')
    cy.get('#proposals-list').contains(publicTitle).should('be.visible')

    cy.task('run:sql', "UPDATE step SET is_proposal_moderation_enabled = 1 WHERE id = 'priorModerationStep'")
    cy.get('#add-proposal').should('be.visible').click()
    cy.get('#proposal_title').should('be.visible').type(pendingTitle)
    cy.get('#proposal_body [contenteditable="true"]').should('be.visible').type('Description privée')
    cy.get('#confirm-proposal-create').should('be.enabled').click()
    cy.wait('@CreateProposalMutation')
      .its('response.body.data.createProposal.proposal.publicationStatus')
      .should('eq', 'MODERATED')
    cy.contains('front.contribution.your-awaiting-moderation').should('be.visible')
    cy.contains(pendingTitle).should('be.visible')
    cy.get('#proposals-list').should('be.visible').and('contain', publicTitle).and('not.contain', pendingTitle)
  })

  for (const otherParticipantCookie of [false, true]) {
    it(`opens an author's pending proposal with an email token ${
      otherParticipantCookie ? 'and another participant cookie' : 'without a participant cookie'
    }`, () => {
      cy.clearCookies()
      cy.task(
        'run:sql',
        "UPDATE proposal SET proposal_form_id = 'priorModerationForm', participant_id = 'participant1', author_id = NULL, title = 'Proposition privée lien courriel Cypress', slug = 'proposition-privee-lien-courriel-cypress', reference = 999999, published = 0, publishedAt = NULL, is_draft = 0, is_archived = 0, requires_prior_moderation = 1, moderated_at = NULL, deleted_at = NULL, trashed_at = NULL, trashed_status = NULL, completion_status = 'COMPLETED', email_token = 'cypress-point4-email-token' WHERE id = 'proposal1'",
      )
      if (otherParticipantCookie) cy.setCookie('CapcoParticipant', btoa('fakeToken2'))
      cy.interceptGraphQLOperation({ operationName: 'ProposalDraftsQuery' })
      cy.visit('/project/cypress-prior-moderation/collect/depot-modere-cypress?token=cypress-point4-email-token')
      cy.wait('@ProposalDraftsQuery').its('response.body.errors').should('not.exist')
      cy.contains('Proposition privée lien courriel Cypress')
        .closest('.cap-card')
        .contains('a', 'admin.proposal.moderation.publication.view-proposal')
        .should('have.attr', 'href')
        .and('contain', 'token=cypress-point4-email-token')
      cy.intercept('POST', '**/graphql/internal*', req => {
        if (req.body?.operationName === 'ProposalPageQuery') req.alias = 'PendingProposalPageQuery'
      })
      cy.contains('Proposition privée lien courriel Cypress')
        .closest('.cap-card')
        .contains('a', 'admin.proposal.moderation.publication.view-proposal')
        .click()
      cy.wait('@PendingProposalPageQuery')
        .its('response.body.data.proposal.title')
        .should('eq', 'Proposition privée lien courriel Cypress')
      cy.get('#ProposalPageHeader').contains('Proposition privée lien courriel Cypress').should('be.visible')
      cy.get('#ProposalPageHeader').scrollIntoView()
      cy.screenshot(otherParticipantCookie ? 'point-4-email-autre-cookie' : 'point-4-email-seul', { capture: 'viewport' })
    })
  }

  it('keeps a submitted draft out of the public list', () => {
    const title = 'Brouillon modéré Cypress'
    ProposalPage.visitCollectStepPage({
      project: 'cypress-moderation-email-confirmation',
      step: 'petitions-moderees-avec-email',
    })
    cy.interceptGraphQLOperation({ operationName: 'CreateProposalMutation' })
    cy.get('#add-proposal').should('be.visible').click()
    cy.get('#proposal_title').should('be.visible').type(title)
    cy.get('#confirm-proposal-create-as-draft').should('be.enabled').click()
    cy.wait('@CreateProposalMutation')
      .its('response.body.data.createProposal.proposal.publicationStatus')
      .should('eq', 'DRAFT')
    cy.contains('button', 'front.contribution.petition.keep-editing').should('be.visible').click()
    cy.interceptGraphQLOperation({ operationName: 'ChangeProposalContentMutation' })
    cy.get('#confirm-proposal-create').should('be.enabled').click()
    cy.wait('@ChangeProposalContentMutation')
      .its('response.body.data.changeProposalContent.proposal.publicationStatus')
      .should('eq', 'MODERATED')
    cy.contains('front.contribution.your-awaiting-moderation').should('be.visible')
    cy.contains(title)
      .closest('.cap-card')
      .contains('a', 'admin.proposal.moderation.publication.view-petition')
      .should('be.visible')
    cy.get('body').should($body => {
      assert.notInclude($body.find('#proposals-list').text(), title)
    })
  })
})
