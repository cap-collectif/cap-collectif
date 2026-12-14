import { AdminProposalPage, ProposalPage } from '~e2e-pages/index'
import { setupFeatureFlags } from '../../../support/setupFeatureFlags'

const project = 'cypress-prior-moderation'
const step = 'depot-modere-cypress'
const title = 'Proposition Cypress à modérer'

const submitProposal = () => {
  cy.interceptGraphQLOperation({ operationName: 'CreateProposalMutation' })
  ProposalPage.visitCollectStepPage({ project, step, waitForVoteStep: false })
  cy.get('#add-proposal').should('be.visible').click()
  cy.get('#proposal_title').should('be.visible').type(title)
  cy.get('#proposal_body .jodit-wysiwyg').type('Description de la proposition à modérer')
  cy.get('#confirm-proposal-create').should('be.enabled').click()
  cy.wait('@CreateProposalMutation').its('response.body.errors').should('not.exist')
  return cy.get('@CreateProposalMutation').its('response.body.data.createProposal.proposal.id').should('be.a', 'string')
}

const openAdminProposal = (id: string) => {
  cy.directLoginAs('admin')
  cy.interceptGraphQLOperation({ operationName: 'ProposalAdminPageQuery' })
  AdminProposalPage.visit(atob(id).split(':')[1])
  cy.wait('@ProposalAdminPageQuery')
}

/**
 * @cypress-status compliant
 * @cypress-reason Exercises the author and administrator moderation workflow on a dedicated project.
 */
describe('Prior moderation of proposals', () => {
  setupFeatureFlags({ new_vote_step: false })

  beforeEach(() => {
    cy.task('db:restore')
    cy.directLoginAs('user')
  })

  it('shows one mandatory deposit notification without changing its saved preference', () => {
    cy.directLoginAs('admin')
    cy.interceptGraphQLOperation({ operationName: 'ProposalFormAdminPageQuery' })
    cy.visit('/admin/capco/app/proposalform/priorModerationForm/edit')
    cy.wait('@ProposalFormAdminPageQuery')
    cy.get('#link-tab-notification').should('be.visible').click()
    cy.get('#proposal_form_notification_on_create').should('have.length', 1).and('be.checked').and('be.disabled')
    cy.get('label').filter(':contains("proposal_form.notifications.on_create")').should('have.length', 1)

    cy.interceptGraphQLOperation({ operationName: 'UpdateProposalFormNotificationsConfigurationMutation' })
    cy.get('#label-checkbox-proposal_form_notification_comment_on_create').should('be.visible').click()
    cy.get('#notification-submit').should('be.enabled').click()
    cy.wait('@UpdateProposalFormNotificationsConfigurationMutation')
      .its(
        'response.body.data.updateProposalFormNotificationsConfiguration.proposalForm.notificationsConfiguration.onCreate',
      )
      .should('eq', false)
    cy.get('#proposal_form_notification_on_create').should('be.checked').and('be.disabled')
  })

  it('keeps a submitted proposal private until an administrator publishes it', () => {
    return submitProposal().then(id => {
      cy.contains('front.contribution.proposal.create.awaiting-moderation').should('be.visible')
      ProposalPage.visitCollectStepPage({ project, step, waitForVoteStep: false })
      cy.contains('Proposition Cypress').should('be.visible')
      cy.contains('front.proposal.awaiting-moderation').should('be.visible')

      cy.clearCookies()
      ProposalPage.visitCollectStepPage({ project, step, waitForVoteStep: false })
      cy.contains('Proposition Cypress').should('not.exist')

      openAdminProposal(id as string)
      cy.interceptGraphQLOperation({ operationName: 'ChangeProposalPublicationStatusMutation' })
      cy.get('#proposal_admin_content_publish').should('be.visible').and('be.enabled').click()
      cy.wait('@ChangeProposalPublicationStatusMutation').its('response.body.errors').should('not.exist')
      cy.get('#proposal_admin_content_published_success').should('be.visible')

      cy.task('swarrot:consume', 'elasticsearch_indexation')
      cy.clearCookies()
      ProposalPage.visitCollectStepPage({ project, step, waitForVoteStep: false })
      cy.contains('Proposition Cypress').should('be.visible')
    })
  })

  it('requires a reason when an administrator refuses a pending proposal', () => {
    return submitProposal().then(id => {
      openAdminProposal(id as string)
      AdminProposalPage.statusTab.should('be.visible').click()
      AdminProposalPage.selectPublicationStatus('TRASHED')
      cy.contains('admin.proposal.moderation.reason-label').should('be.visible')
      cy.get('#proposal-change-state').should('be.disabled')
      cy.get('#trashedReason').should('be.visible').type('   ')
      cy.get('#proposal-change-state').should('be.disabled')
      cy.get('#trashedReason').clear().type('Cette proposition ne respecte pas les règles.')
      cy.interceptGraphQLOperation({ operationName: 'ChangeProposalPublicationStatusMutation' })
      cy.get('#proposal-change-state').should('be.enabled').click()
      cy.wait('@ChangeProposalPublicationStatusMutation').its('response.body.errors').should('not.exist')
      cy.task('swarrot:consume', 'elasticsearch_indexation')
      cy.clearCookies()
      ProposalPage.visitCollectStepPage({ project, step, waitForVoteStep: false })
      cy.contains('Proposition Cypress').should('not.exist')
    })
  })
})
