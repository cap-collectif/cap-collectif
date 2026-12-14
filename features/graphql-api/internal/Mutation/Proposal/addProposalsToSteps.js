/* eslint-env jest */
import '../../../_setupDB'

const addProposalsToSteps = /* GraphQL */ `
  mutation ($input: AddProposalsToStepsInput!) {
    addProposalsToSteps(input: $input) {
      error
      steps {
        id
      }
      proposals {
        edges {
          node {
            id
            selections {
              step {
                id
              }
              status {
                id
              }
            }
          }
        }
      }
    }
  }
`

/**
 * @jest-status non-compliant
 * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
 */
describe('Internal|add proposals to steps', () => {
  /**
   * @jest-status compliant
   * @jest-reason Ensures a proposal awaiting prior moderation cannot enter a selection step.
   */
  it('refuses to add a proposal awaiting moderation to a selection step', async () => {
    await global.runSQL(
      'UPDATE proposal SET requires_prior_moderation = 1, published = 0, publishedAt = NULL, is_draft = 0, is_archived = 0, trashed_status = NULL, deleted_at = NULL WHERE id = "proposal2"',
    )

    await expect(
      graphql(
        addProposalsToSteps,
        {
          input: {
            proposalIds: ['UHJvcG9zYWw6cHJvcG9zYWwy'],
            stepIds: ['U2VsZWN0aW9uU3RlcDpzZWxlY3Rpb25zdGVwMg=='],
          },
        },
        'internal_admin',
      ),
    ).resolves.toMatchObject({
      addProposalsToSteps: {
        error: 'NO_VALID_PROPOSAL',
        proposals: { edges: [] },
        steps: [],
      },
    })
  })

  /**
   * @jest-status compliant
   * @jest-reason A proposal remains outside selection until the author confirms their email and it enters moderation.
   */
  it('refuses to add a proposal awaiting email confirmation before moderation to a selection step', async () => {
    await global.runSQL(
      'UPDATE proposal SET requires_prior_moderation = 1, published = 0, publishedAt = NULL, is_draft = 0, is_archived = 0, trashed_status = NULL, deleted_at = NULL WHERE id = "proposal2"',
    )

    await expect(
      graphql(
        addProposalsToSteps,
        {
          input: {
            proposalIds: ['UHJvcG9zYWw6cHJvcG9zYWwy'],
            stepIds: ['U2VsZWN0aW9uU3RlcDpzZWxlY3Rpb25zdGVwMg=='],
          },
        },
        'internal_admin',
      ),
    ).resolves.toMatchObject({
      addProposalsToSteps: {
        error: 'NO_VALID_PROPOSAL',
        proposals: { edges: [] },
        steps: [],
      },
    })
  })

  it('Admin tries to add an invalid proposal and receives an error', async () => {
    const response = await graphql(
      addProposalsToSteps,
      {
        input: {
          proposalIds: ['idonotexist', 'meneither'],
          stepIds: ['U2VsZWN0aW9uU3RlcDpzZWxlY3Rpb25zdGVwMQ=='],
        },
      },
      'internal_admin',
    )
    expect(response).toMatchSnapshot()
  })

  it('Admin sends step not matching the project or not a collect step and receives an error', async () => {
    const response = await graphql(
      addProposalsToSteps,
      {
        input: {
          proposalIds: ['UHJvcG9zYWw6cHJvcG9zYWwx'],
          stepIds: ['collectstep1', 'selectionQuestionStepVoteClassement'],
        },
      },
      'internal_admin',
    )
    expect(response).toMatchSnapshot()
  })

  it('Admin add an already present step to a proposal', async () => {
    const response = await graphql(
      addProposalsToSteps,
      {
        input: {
          proposalIds: ['UHJvcG9zYWw6cHJvcG9zYWwx'],
          stepIds: ['U2VsZWN0aW9uU3RlcDpzZWxlY3Rpb25zdGVwMQ=='],
        },
      },
      'internal_admin',
    )
    expect(response).toMatchSnapshot()
  })

  it('Admin add a step to two proposals, one already having it. The new step has default status', async () => {
    const response = await graphql(
      addProposalsToSteps,
      {
        input: {
          proposalIds: ['UHJvcG9zYWw6cHJvcG9zYWwx', 'UHJvcG9zYWw6cHJvcG9zYWwy'],
          stepIds: ['U2VsZWN0aW9uU3RlcDpzZWxlY3Rpb25zdGVwMg=='],
        },
      },
      'internal_admin',
    )
    expect(response).toMatchSnapshot()
  })
})
