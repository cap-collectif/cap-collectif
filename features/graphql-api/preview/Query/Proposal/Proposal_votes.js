/* eslint-env jest */
import '../../../_setupESOnce'

const ProposalVotesPreviewData = /* GraphQL */ `
  query ProposalVotesPreviewData($collectStepId: ID!) {
    node(id: $collectStepId) {
      ... on CollectStep {
        id
        proposals(first: 100) {
          edges {
            node {
              id
              votes(first: 100) {
                totalCount
                edges {
                  node {
                    id
                    createdAt
                    published
                    notPublishedReason
                    publishedAt
                  }
                }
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
describe('Preview.Proposal_votes', () => {
  /**
   * @jest-status compliant
   * @jest-reason Preview has no step argument and must exclude secret ballots from both counts and edges.
   */
  it('hides secret votes and keeps published votes across steps', async () => {
    const query = /* GraphQL */ `
      query PreviewSecretBallotVotes($proposalId: ID!) {
        node(id: $proposalId) {
          ... on Proposal {
            votes(first: 1) {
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
    const secret = { proposalId: toGlobalId('Proposal', 'proposalByFranceConnectUser') }
    await expect(graphql(query, secret, 'preview')).resolves.toEqual({
      node: { votes: { totalCount: 0, edges: [] } },
    })

    const visible = { proposalId: toGlobalId('Proposal', 'proposal17') }
    await expect(graphql(query, visible, 'preview')).resolves.toEqual({
      node: { votes: { totalCount: 3, edges: [{ node: { id: '1055' } }] } },
    })
  })

  it("fetches votes's related to a proposal", async () => {
    await expect(
      graphql(
        ProposalVotesPreviewData,
        {
          collectStepId: toGlobalId('CollectStep', 'collectstep5'),
        },
        'preview',
      ),
    ).resolves.toMatchSnapshot()
  })
})
