/* eslint-env jest */
import '../../../_setupESOnce'

const ProposalVoteMiniumQuery = /* GraphQL */ `
  query ProposalVoteMiniumQuery($id: ID!, $includeNotAccounted: Boolean!, $includeUnpublished: Boolean!) {
    proposal: node(id: $id) {
      ... on Proposal {
        allVotes: votes(first: 0, includeNotAccounted: false, includeUnpublished: false) {
          totalCount
          edges {
            node {
              id
              ... on ProposalVote {
                isAccounted
                published
              }
            }
          }
        }
        votes(first: 100, includeNotAccounted: $includeNotAccounted, includeUnpublished: $includeUnpublished) {
          totalCount
          edges {
            node {
              id
              ... on ProposalVote {
                isAccounted
                published
              }
            }
          }
        }
      }
    }
  }
`

const SecretBallotVotesQuery = /* GraphQL */ `
  query SecretBallotVotesQuery($proposalId: ID!, $stepId: ID, $includeSecretBallot: Boolean) {
    proposal: node(id: $proposalId) {
      ... on Proposal {
        votes(first: 3, stepId: $stepId, includeSecretBallot: $includeSecretBallot) {
          totalCount
          edges {
            node {
              id
            }
          }
        }
      }
    }
  }
`

const secretBallotVariables = {
  proposalId: toGlobalId('Proposal', 'proposalByFranceConnectUser'),
  stepId: toGlobalId('SelectionStep', 'selectionStepIdf3Vote'),
  includeSecretBallot: true,
}

/**
 * @jest-status non-compliant
 * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
 */
describe('Internal.Proposal_votes', () => {
  it("fetches a proposal's accounted votes.", async () => {
    await expect(
      graphql(
        ProposalVoteMiniumQuery,
        {
          id: toGlobalId('Proposal', 'proposal132'),
          includeNotAccounted: false,
          includeUnpublished: false,
        },
        'internal',
      ),
    ).resolves.toMatchSnapshot()
  })

  it("fetches a proposal's votes including not accounted.", async () => {
    await expect(
      graphql(
        ProposalVoteMiniumQuery,
        {
          id: toGlobalId('Proposal', 'proposal132'),
          includeNotAccounted: true,
          includeUnpublished: false,
        },
        'internal_super_admin',
      ),
    ).resolves.toMatchSnapshot()
  })

  it("fetches a proposal's votes including not accounted and unpublished.", async () => {
    await expect(
      graphql(
        ProposalVoteMiniumQuery,
        {
          id: toGlobalId('Proposal', 'proposal132'),
          includeNotAccounted: true,
          includeUnpublished: true,
        },
        'internal_super_admin',
      ),
    ).resolves.toMatchSnapshot()
  })

  /**
   * @jest-status compliant
   * @jest-reason Exercises the GraphQL authorization boundary for restricted proposal votes.
   */
  it.each(['internal', 'internal_user', 'internal_admin'])('hides unaccounted votes for %s', async client => {
    await expect(
      graphql(
        ProposalVoteMiniumQuery,
        {
          id: toGlobalId('Proposal', 'proposal132'),
          includeNotAccounted: true,
          includeUnpublished: true,
        },
        client,
      ),
    ).resolves.toEqual({
      proposal: {
        allVotes: { totalCount: 0, edges: [] },
        votes: { totalCount: 0, edges: [] },
      },
    })
  })

  /**
   * @jest-status compliant
   * @jest-reason Exercises the secret-ballot visibility boundary through the internal GraphQL API.
   */
  it.each(['internal', 'internal_user'])('does not let %s request secret-ballot votes', async client => {
    await expect(graphql(SecretBallotVotesQuery, secretBallotVariables, client)).resolves.toEqual({
      proposal: {
        votes: { totalCount: 0, edges: [] },
      },
    })
  })

  /**
   * @jest-status compliant
   * @jest-reason The proposal has two published votes in a ballot whose results are still secret.
   */
  it.each(['internal', 'internal_user'])('hides secret votes across all steps for %s', async client => {
    const variables = { proposalId: secretBallotVariables.proposalId }
    await expect(graphql(SecretBallotVotesQuery, variables, client)).resolves.toEqual({
      proposal: { votes: { totalCount: 0, edges: [] } },
    })
  })

  /**
   * @jest-status compliant
   * @jest-reason A missing step must not fall back to all three public votes on this proposal.
   */
  it('returns an empty connection for an unknown step', async () => {
    const variables = {
      proposalId: toGlobalId('Proposal', 'proposal17'),
      stepId: toGlobalId('SelectionStep', 'missing'),
    }
    await expect(graphql(SecretBallotVotesQuery, variables, 'internal')).resolves.toEqual({
      proposal: { votes: { totalCount: 0, edges: [] } },
    })
  })

  /**
   * @jest-status compliant
   * @jest-reason Administrators keep their existing step access without requesting a privileged option.
   */
  it.each([
    ['internal_admin', { proposalId: secretBallotVariables.proposalId }],
    ['internal_super_admin', secretBallotVariables],
  ])('keeps secret-ballot votes visible to %s', async (client, variables) => {
    const { proposal } = await graphql(SecretBallotVotesQuery, variables, client)
    expect(proposal.votes.totalCount).toBe(2)
    expect(proposal.votes.edges.map(({ node }) => node.id).sort()).toEqual(['1063', '1065'])
  })
})
