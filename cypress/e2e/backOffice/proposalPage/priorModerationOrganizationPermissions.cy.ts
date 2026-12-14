/**
 * @cypress-status compliant
 * @cypress-reason Verifies moderation actions for authorized and unauthorized roles on the same fixture.
 */
describe('Prior moderation actions for organization members', () => {
  beforeEach(() => {
    cy.task('db:restore')
    cy.task('run:sql', "UPDATE step SET is_proposal_moderation_enabled = 1 WHERE id = 'collectstepOrga2'")
    cy.task(
      'run:sql',
      "UPDATE proposal SET published = 0, publishedAt = NULL, is_draft = 0, is_archived = 0, requires_prior_moderation = 1, moderated_at = NULL, trashed_status = NULL, deleted_at = NULL WHERE id = 'proposalOnlyVisibleByAdminAndMe'",
    )
  })

  for (const { role, allowed } of [
    { role: 'admin', allowed: true },
    { role: 'valerie', allowed: false },
  ] as const) {
    it(`${allowed ? 'shows' : 'hides'} the actions for ${role}`, () => {
      cy.directLoginAs(role)
      cy.interceptGraphQLOperation({ operationName: 'ProposalAdminPageQuery' })
      cy.visit('/admin/capco/app/proposal/proposalOnlyVisibleByAdminAndMe/edit')
      cy.wait('@ProposalAdminPageQuery').its('response.body.data.proposal.viewerCanChangeStatus').should('eq', allowed)

      cy.get('#proposal_admin_content_save').should('be.visible').scrollIntoView()
      cy.get('#proposal_admin_content_publish').should(allowed ? 'be.visible' : 'not.exist')
      cy.get('#proposal_admin_content_trash').should(allowed ? 'be.visible' : 'not.exist')
      cy.screenshot(allowed ? 'point-12-admin-page' : 'point-12-membre-page', { capture: 'fullPage' })
      cy.get('#proposal_admin_content_save')
        .closest('.box-content__toolbar')
        .scrollIntoView()
        .screenshot(allowed ? 'point-12-admin-actions' : 'point-12-membre-organisation', { padding: 20 })
    })
  }
})
