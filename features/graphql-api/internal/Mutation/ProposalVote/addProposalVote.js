/* eslint-env jest */
import '../../../_setupDB'

const AddProposalVoteMutation = /* GraphQL*/ `
  mutation ($input: AddProposalVoteInput!) {
    addProposalVote(input: $input) {
      errorCode
      vote {
        id
        isAccounted
        published
        proposal {
          id
        }
        author {
          _id
        }
      }
    }
  }
`

const AddProposalVoteWithRankingMutation = /* GraphQL */ `
  mutation ($input: AddProposalVoteInput!) {
    addProposalVote(input: $input) {
      vote {
        id
        ranking
        completionStatus
        isAccounted
        proposal {
          id
        }
      }
    }
  }
`

describe('mutations.addProposalVote', () => {
  /**
   * @jest-status compliant
   * @jest-reason Ensures a direct authenticated API call cannot vote on a proposal awaiting prior moderation.
   */
  it('refuses a vote for a proposal awaiting moderation', async () => {
    await global.runSQL(
      'UPDATE proposal SET requires_prior_moderation = 1, published = 0, publishedAt = NULL, is_draft = 0, is_archived = 0, trashed_status = NULL, deleted_at = NULL WHERE id = "proposal2"',
    )

    await expect(
      graphql(
        AddProposalVoteMutation,
        {
          input: {
            stepId: 'U2VsZWN0aW9uU3RlcDpzZWxlY3Rpb25zdGVwMQ==',
            proposalId: 'UHJvcG9zYWw6cHJvcG9zYWwy',
          },
        },
        'internal_user',
      ),
    ).rejects.toThrowError('proposal.vote.not-published')
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it('Logged in API client wants to vote for a proposal anonymously', async () => {
    await expect(
      graphql(
        AddProposalVoteMutation,
        {
          input: {
            anonymously: true,
            stepId: 'U2VsZWN0aW9uU3RlcDpzZWxlY3Rpb25zdGVwMQ==',
            proposalId: 'UHJvcG9zYWw6cHJvcG9zYWwy',
          },
        },
        'internal_user',
      ),
    ).resolves.toMatchSnapshot({
      addProposalVote: {
        vote: {
          id: expect.any(String),
        },
      },
    })
  })

  /**
   * @jest-status compliant
   * @jest-reason Checks an awaited explicit refusal from the real GraphQL API with controlled request inputs
   * and identity.
   */
  it('Logged in API client wants to vote for a proposal in a step with vote limited but has already reached vote limit', async () => {
    await expect(
      graphql(
        AddProposalVoteMutation,
        {
          input: {
            stepId: 'U2VsZWN0aW9uU3RlcDpzZWxlY3Rpb25zdGVwOA==',
            proposalId: 'UHJvcG9zYWw6cHJvcG9zYWwxNw==',
          },
        },
        'internal_user',
      ),
    ).resolves.toMatchObject({
      addProposalVote: {
        errorCode: 'VOTE_LIMIT_REACHED',
        vote: null,
      },
    })
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it('Logged in API client wants to vote for a question in a step with requirements', async () => {
    await expect(
      graphql(
        AddProposalVoteMutation,
        {
          input: {
            stepId: 'U2VsZWN0aW9uU3RlcDpzZWxlY3Rpb25RdWVzdGlvblN0ZXBWb3RlQ2xhc3NlbWVudA==',
            proposalId: 'UHJvcG9zYWw6cXVlc3Rpb24x',
          },
        },
        'internal_user',
      ),
    ).resolves.toMatchSnapshot({
      addProposalVote: {
        vote: {
          id: expect.any(String),
        },
      },
    })
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it('Logged in API client wants to vote for a proposal', async () => {
    await expect(
      graphql(
        AddProposalVoteMutation,
        {
          input: {
            stepId: 'U2VsZWN0aW9uU3RlcDpzZWxlY3Rpb25zdGVwMQ==',
            proposalId: 'UHJvcG9zYWw6cHJvcG9zYWwy',
          },
        },
        'internal_user',
      ),
    ).resolves.toMatchSnapshot({
      addProposalVote: {
        vote: {
          id: expect.any(String),
        },
      },
    })
  })

  /**
   * @jest-status compliant
   * @jest-reason Checks an awaited explicit refusal from the real GraphQL API with controlled request inputs
   * and identity.
   */
  it('Logged in API client wants to vote several times for a proposal in a step', async () => {
    await expect(
      graphql(
        AddProposalVoteMutation,
        {
          input: {
            stepId: 'U2VsZWN0aW9uU3RlcDpzZWxlY3Rpb25zdGVwMQ==',
            proposalId: 'UHJvcG9zYWw6cHJvcG9zYWwy',
          },
        },
        'internal_admin',
      ),
    ).rejects.toThrowError('proposal.vote.already_voted')
  })

  /**
   * @jest-status compliant
   * @jest-reason Checks an awaited explicit refusal from the real GraphQL API with controlled request inputs
   * and identity.
   */
  it('Logged in API client wants to vote for a proposal in a wrong selection step', async () => {
    await expect(
      graphql(
        AddProposalVoteMutation,
        {
          input: {
            stepId: 'U2VsZWN0aW9uU3RlcDpzZWxlY3Rpb25zdGVwMQ==',
            proposalId: 'UHJvcG9zYWw6cHJvcG9zYWwxMw==',
          },
        },
        'internal_user',
      ),
    ).rejects.toThrowError('This proposal is not associated to this selection step.')
  })

  /**
   * @jest-status compliant
   * @jest-reason Checks an awaited explicit refusal from the real GraphQL API with controlled request inputs
   * and identity.
   */
  it('Logged in API client wants to vote for a proposal in a not votable selection step', async () => {
    await expect(
      graphql(
        AddProposalVoteMutation,
        {
          input: {
            stepId: 'U2VsZWN0aW9uU3RlcDpzZWxlY3Rpb25zdGVwMg==',
            proposalId: 'UHJvcG9zYWw6cHJvcG9zYWwy',
          },
        },
        'internal_user',
      ),
    ).rejects.toThrowError('This step is not votable.')
  })

  /**
   * @jest-status compliant
   * @jest-reason Checks an awaited explicit refusal from the real GraphQL API with controlled request inputs
   * and identity.
   */
  it('Logged in API client wants to vote for an archived proposal', async () => {
    await expect(
      graphql(
        AddProposalVoteMutation,
        {
          input: {
            stepId: 'Q29sbGVjdFN0ZXA6Y29sbGVjdFN0ZXBQcm9wb3NhbEFyY2hpdmluZw==',
            proposalId: 'UHJvcG9zYWw6cHJvcG9zYWxBcmNoaXZpbmdTdGVwQXJjaGl2ZWQ=',
          },
        },
        'internal_user',
      ),
    ).rejects.toThrowError('This proposal no longer accepts votes.')
  })

  /**
   * @jest-status compliant
   * @jest-reason Checks an awaited explicit refusal from the real GraphQL API with controlled request inputs
   * and identity.
   */
  it('Logged in API client wants to vote for a proposal whose archiving deadline has passed', async () => {
    await expect(
      graphql(
        AddProposalVoteMutation,
        {
          input: {
            stepId: 'Q29sbGVjdFN0ZXA6Y29sbGVjdFN0ZXBQcm9wb3NhbEFyY2hpdmluZw==',
            proposalId: 'UHJvcG9zYWw6cHJvcG9zYWxBcmNoaXZpbmdTdGVwTm90QXJjaGl2ZWQ=',
          },
        },
        'internal_user',
      ),
    ).rejects.toThrowError('This proposal no longer accepts votes.')
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it('Logged in API client wants to vote for a proposal in a not contribuable selection step', async () => {
    await expect(
      graphql(
        AddProposalVoteMutation,
        {
          input: {
            stepId: 'U2VsZWN0aW9uU3RlcDpzZWxlY3Rpb25zdGVwMw==',
            proposalId: 'UHJvcG9zYWw6cHJvcG9zYWwxMQ==',
          },
        },
        'internal_user',
      ),
    ).resolves.toMatchSnapshot()
  })

  /**
   * @jest-status compliant
   * @jest-reason Checks an awaited explicit error code from the real GraphQL API with controlled request inputs
   * and identity.
   */
  it('returns NOT_ENOUGH_CREDITS when the proposal exceeds the remaining budget', async () => {
    await expect(
      graphql(
        AddProposalVoteMutation,
        {
          input: {
            stepId: 'U2VsZWN0aW9uU3RlcDpzZWxlY3Rpb25zdGVwNA==',
            proposalId: 'UHJvcG9zYWw6cHJvcG9zYWw4',
          },
        },
        'internal_admin',
      ),
    ).resolves.toMatchObject({
      addProposalVote: {
        errorCode: 'NOT_ENOUGH_CREDITS',
        vote: null,
      },
    })
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it('Logged in API client wants to vote for proposals until his votes are taken into account', async () => {
    // First vote - not yet accounted (minimum not reached)
    await expect(
      graphql(
        AddProposalVoteMutation,
        {
          input: {
            stepId: 'Q29sbGVjdFN0ZXA6Y29sbGVjdFN0ZXBFeHBvcnQ=',
            proposalId: 'UHJvcG9zYWw6cHJvcG9zYWwxMzI=',
          },
        },
        'internal_admin',
      ),
    ).resolves.toMatchSnapshot({
      addProposalVote: {
        vote: {
          id: expect.any(String),
          isAccounted: false,
        },
      },
    })

    // Second vote - now accounted (minimum reached)
    await expect(
      graphql(
        AddProposalVoteMutation,
        {
          input: {
            stepId: 'Q29sbGVjdFN0ZXA6Y29sbGVjdFN0ZXBFeHBvcnQ=',
            proposalId: 'UHJvcG9zYWw6cHJvcG9zYWwxMzE=',
          },
        },
        'internal_admin',
      ),
    ).resolves.toMatchSnapshot({
      addProposalVote: {
        vote: {
          id: expect.any(String),
          isAccounted: true,
        },
      },
    })
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks mutation output without a failure-safe final restoration of the changed backend data;
   * the database helper runs only before each test.
   */
  it('assigns the next ranking position when adding a vote without reordering votes', async () => {
    await global.runSQL(
      'DELETE FROM votes WHERE voter_id = "userMaxime" AND proposal_id = "proposal24" AND collect_step_id = "collectstepVoteClassement"',
    )

    await expect(
      graphql(
        AddProposalVoteWithRankingMutation,
        {
          input: {
            stepId: toGlobalId('CollectStep', 'collectstepVoteClassement'),
            proposalId: toGlobalId('Proposal', 'proposal24'),
          },
        },
        'internal_maxidev',
      ),
    ).resolves.toMatchObject({
      addProposalVote: {
        vote: {
          ranking: 2,
          completionStatus: 'MISSING_REQUIREMENTS',
          isAccounted: false,
          proposal: {
            id: toGlobalId('Proposal', 'proposal24'),
          },
        },
      },
    })
  })
})
