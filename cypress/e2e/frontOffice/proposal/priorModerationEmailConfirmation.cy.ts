import { ParticipationWorkflowPage, ProposalPage } from '~e2e/pages'
import { setupFeatureFlags } from '../../../support/setupFeatureFlags'

/**
 * @cypress-status compliant
 * @cypress-reason Verifies the first moderated petition after email confirmation on dedicated fixtures.
 */
describe('Moderated petition confirmation after email verification', () => {
  setupFeatureFlags({ new_new_vote_step: true, turnstile_captcha: true })

  beforeEach(() => {
    cy.task('db:restore')
    ParticipationWorkflowPage.useMockedTurnstile()
  })

  for (const moderated of [true, false]) {
    it(`shows the correct confirmation when publishing a ${moderated ? 'moderated' : 'regular'} draft`, () => {
      if (!moderated) {
        cy.task('run:sql', "UPDATE step SET is_proposal_moderation_enabled = 0 WHERE id = 'priorModerationEmailStep'")
      }
      cy.directLoginAs('user')
      ProposalPage.visitCollectStepPage({
        project: 'cypress-moderation-email-confirmation',
        step: 'petitions-moderees-avec-email',
      })
      cy.interceptGraphQLOperation({ operationName: 'CreateProposalMutation' })
      cy.get('#add-proposal').should('be.visible').click()
      cy.get('#proposal_title').should('be.visible').type('Brouillon de pétition Cypress')
      cy.get('#confirm-proposal-create-as-draft').should('be.enabled').click()
      cy.wait('@CreateProposalMutation')
        .its('response.body.data.createProposal.proposal.publicationStatus')
        .should('eq', 'DRAFT')
      cy.contains('front.contribution.petition.draft-saved').should('be.visible')

      cy.contains('button', 'front.contribution.petition.keep-editing').should('be.visible').click()
      cy.interceptGraphQLOperation({ operationName: 'ChangeProposalContentMutation' })
      cy.get('#confirm-proposal-create-as-draft').should('be.enabled').click()
      cy.wait('@ChangeProposalContentMutation')
        .its('response.body.data.changeProposalContent.proposal.publicationStatus')
        .should('eq', 'DRAFT')
      cy.contains('front.contribution.petition.draft-saved').should('be.visible')

      cy.contains('button', 'front.contribution.petition.keep-editing').should('be.visible').click()
      cy.get('#confirm-proposal-create').should('be.enabled').click()
      cy.wait('@ChangeProposalContentMutation')
        .its('response.body.data.changeProposalContent.proposal.publicationStatus')
        .should('eq', moderated ? 'MODERATED' : 'PUBLISHED')
      cy.contains(
        moderated
          ? 'front.contribution.petition.create.awaiting-moderation'
          : 'front.contribution.petition.published-successfully',
      ).should('be.visible')
    })
  }

  it('announces moderation for the first petition after confirming an account', () => {
    cy.visit('/account/email_confirmation/azertyuiopqsdfghjklmwxcvbn1234567890ABCDEFG')
    cy.get('#navbar-username').should('be.visible').and('contain', 'user_not_confirmed')
    ProposalPage.visitCollectStepPage({
      project: 'cypress-moderation-email-confirmation',
      step: 'petitions-moderees-avec-email',
    })
    cy.interceptGraphQLOperation({ operationName: 'CreateProposalMutation' })
    cy.get('#add-proposal').should('be.visible').click()
    cy.get('#proposal_title').should('be.visible').type('Première pétition du compte confirmé')
    cy.get('#confirm-proposal-create').should('be.enabled').click()
    cy.wait('@CreateProposalMutation')
      .its('response.body.data.createProposal.proposal.publicationStatus')
      .should('eq', 'MODERATED')
    cy.contains('participation-workflow.media').should('be.visible')
    ParticipationWorkflowPage.submitStep()
    cy.contains('front.contribution.petition.create.awaiting-moderation').should('be.visible')
  })

  it('announces moderation after the first participant confirms their email', () => {
    const step = { project: 'cypress-moderation-email-confirmation', step: 'petitions-moderees-avec-email' }
    ProposalPage.visitCollectStepPage(step)
    cy.isLoggedOut()
    cy.interceptGraphQLOperation({ operationName: 'CreateProposalMutation' })
    cy.interceptGraphQLOperation({ operationName: 'ParticipationWorkflowModalQuery' })
    cy.get('#add-proposal').should('be.visible').click()
    cy.get('#proposal_title').should('be.visible').type('Pétition Cypress après confirmation email')
    cy.get('#confirm-proposal-create').should('be.enabled').click()
    cy.wait('@CreateProposalMutation').its('response.body.errors').should('not.exist')
    cy.get('@CreateProposalMutation').its('response.body.data.createProposal.shouldTriggerWorkflow').should('eq', true)
    cy.wait('@ParticipationWorkflowModalQuery')
    cy.interceptGraphQLOperation({ operationName: 'SendParticipantEmailWorkflowMutation' })
    cy.get('#email').should('be.visible').type('cypress-petition-20796@cap-collectif.com')
    ParticipationWorkflowPage.submitStep()
    ParticipationWorkflowPage.confirmMockedTurnstile()
    cy.wait('@SendParticipantEmailWorkflowMutation').its('response.body.errors').should('not.exist')
    cy.get('@SendParticipantEmailWorkflowMutation')
      .its('request.body.variables.input.emailType')
      .should('eq', 'PARTICIPANT_CONFIRMATION_EMAIL')
    cy.get('@SendParticipantEmailWorkflowMutation')
      .its('response.body.data.sendParticipantEmailWorkflow.redirectUrl')
      .should('be.a', 'string')
      .and('not.be.empty')
    cy.get('#username').should('be.visible')
    ParticipationWorkflowPage.submitStep()
    cy.contains('participation-workflow.media').should('be.visible')
    ParticipationWorkflowPage.submitStep()
    ParticipationWorkflowPage.confirmMockedTurnstile()
    cy.contains('front.contribution.petition.create.awaiting-moderation').should('be.visible')
    cy.contains('a', 'back-to-platform').should('be.visible').click()
    cy.contains('front.contribution.petition.create.awaiting-moderation').should('be.visible')
    ProposalPage.visitCollectStepPage(step)
    cy.contains('Pétition Cypress après confirmation email')
      .closest('.cap-card')
      .contains('a', 'admin.proposal.moderation.publication.view-petition')
      .should('be.visible')
      .click()
    cy.contains('Pétition Cypress après confirmation email').should('be.visible')
  })
})
