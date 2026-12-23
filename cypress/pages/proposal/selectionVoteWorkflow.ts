import ParticipationWorkflowPage from '../admin/participationWorkflow'

export const selectionVoteStep = { project: 'bp-vote-parcours', step: 'vote-parcours-min-3-max-5' }

export const setupSelectionVoteWorkflow = () => {
  beforeEach(() => {
    cy.viewport(1600, 1000)
    cy.task('db:restore')
    ParticipationWorkflowPage.useMockedGooglePlaces()
    ParticipationWorkflowPage.useMockedTurnstile()
  })

  after(() => {
    cy.task('db:restore')
  })
}
