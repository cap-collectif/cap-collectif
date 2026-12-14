/* eslint-env jest */
import '../../../_setupDB'
import '../../../_setupES'

const updateProject = /* GraphQL */ `
  mutation UpdateOrganizationProjectPriorModeration($input: UpdateAlphaProjectInput!) {
    updateAlphaProject(input: $input) {
      project {
        id
        title
      }
    }
  }
`

const moderationState = /* GraphQL */ `
  query OrganizationProjectPriorModerationState($stepId: ID!, $proposalId: ID!) {
    step: node(id: $stepId) {
      ... on CollectStep {
        id
        isProposalModerationEnabled
      }
    }
    proposal: node(id: $proposalId) {
      ... on Proposal {
        id
        published
        requiresPriorModeration
      }
    }
  }
`

/**
 * @jest-status compliant
 * @jest-reason Exercises the project mutation and checks persisted moderation state through the API.
 */
describe('updateAlphaProject prior moderation', () => {
  it('preserves the moderation setting and pending proposal when an organization member edits the project', async () => {
    const projectId = toGlobalId('Project', 'projectOrgaVisibilityAdminAndMe')
    const stepId = toGlobalId('CollectStep', 'collectstepOrga2')
    const proposalId = toGlobalId('Proposal', 'proposal1')

    await global.runSQL('UPDATE step SET is_proposal_moderation_enabled = 1 WHERE id = "collectstepOrga2"')
    await global.runSQL(
      'UPDATE proposal SET proposal_form_id = "proposalFormOrgaMember2", requires_prior_moderation = 1, published = 0, publishedAt = NULL, is_draft = 0, trashed_status = NULL, deleted_at = NULL WHERE id = "proposal1"',
    )

    const result = await graphql(
      updateProject,
      {
        input: {
          projectId,
          title: 'Updated organization project',
          authors: [toGlobalId('User', 'valerieMassonDelmotte')],
          themes: [],
          districts: [],
          isExternal: false,
          publishedAt: '2022-01-03 12:00:00',
          visibility: 'PUBLIC',
          opinionCanBeFollowed: false,
          archived: false,
          steps: [
            {
              id: stepId,
              type: 'COLLECT',
              title: 'Collecte',
              label: 'Collecte',
              bodyUsingJoditWysiwyg: false,
              isEnabled: true,
              requirements: [],
              statuses: [],
              proposalForm: 'proposalFormOrgaMember2',
              timeless: true,
              defaultSort: 'RANDOM',
              voteType: 'DISABLED',
              mainView: 'GRID',
              private: false,
              proposalArchivedTime: 0,
              proposalArchivedUnitTime: 'MONTHS',
            },
          ],
        },
      },
      'internal_christophe',
    )

    expect(result.updateAlphaProject.project).toMatchObject({ id: projectId, title: 'Updated organization project' })
    const state = await graphql(moderationState, { stepId, proposalId }, 'internal_admin')
    expect(state.step).toEqual({ id: stepId, isProposalModerationEnabled: true })
    expect(state.proposal).toEqual({ id: proposalId, published: false, requiresPriorModeration: true })
  })
})
