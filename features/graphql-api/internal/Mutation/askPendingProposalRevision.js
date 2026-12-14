/* eslint-env jest */
import '../../_setupDB'
import '../../_setupES'

const ProposalQuery = /* GraphQL */ `
  query PendingProposalForRevision($id: ID!) {
    node(id: $id) {
      ... on Proposal {
        id
        publicationStatus
        requiresPriorModeration
        moderatedAt
        revisions(first: 100, state: PENDING) {
          totalCount
          edges {
            node {
              reason
              state
            }
          }
        }
      }
    }
  }
`

const AskRevision = /* GraphQL */ `
  mutation AskPendingProposalRevision($input: AskProposalRevisionInput!) {
    askProposalRevision(input: $input) {
      errorCode
      proposal {
        id
        publicationStatus
      }
    }
  }
`

const proposalId = toGlobalId('Proposal', 'proposalIdf1')
const reason = 'Préciser le contenu de la proposition'
const input = {
  proposalId,
  reason,
  body: '<p>Merci de préciser votre proposition.</p>',
  expiresAt: '2130-11-14 11:59:30',
}

const readProposal = () => graphql(ProposalQuery, { id: proposalId }, 'internal_admin')

describe('asking for revision of a proposal awaiting prior moderation', () => {
  beforeEach(async () => {
    await global.runSQL(
      'UPDATE proposal SET published = 0, publishedAt = NULL, is_draft = 0, requires_prior_moderation = 1, moderated_at = NULL WHERE id = "proposalIdf1"',
    )
  })

  it.each(['internal_admin', 'internal_super_admin'])(
    'allows %s to ask for a revision without publishing or moderating the proposal',
    async actor => {
      const before = (await readProposal()).node
      expect(before).toMatchObject({
        id: proposalId,
        publicationStatus: 'MODERATED',
        requiresPriorModeration: true,
        moderatedAt: null,
      })
      expect(before.revisions.edges.map(edge => edge.node.reason)).not.toContain(reason)

      const result = await graphql(AskRevision, { input }, actor)
      expect(result.askProposalRevision).toEqual({
        errorCode: null,
        proposal: { id: proposalId, publicationStatus: 'MODERATED' },
      })

      const after = (await readProposal()).node
      expect(after).toMatchObject({
        id: proposalId,
        publicationStatus: 'MODERATED',
        requiresPriorModeration: true,
        moderatedAt: null,
      })
      expect(after.revisions.totalCount).toBe(before.revisions.totalCount + 1)
      expect(after.revisions.edges).toEqual(
        expect.arrayContaining([expect.objectContaining({ node: { reason, state: 'PENDING' } })]),
      )

      const persisted = await global.runSQL(
        'SELECT JSON_OBJECT("published", published, "draft", is_draft, "priorModeration", requires_prior_moderation, "moderated", moderated_at IS NOT NULL) AS proposal_state FROM proposal WHERE id = "proposalIdf1"',
      )
      expect(persisted).toMatch(/"published":\s*(?:false|0)\b/)
      expect(persisted).toMatch(/"draft":\s*(?:false|0)\b/)
      expect(persisted).toMatch(/"priorModeration":\s*(?:true|1)\b/)
      expect(persisted).toMatch(/"moderated":\s*(?:false|0)\b/)
    },
  )

  it('allows an administrator to request revision from a participant without an account', async () => {
    await global.runSQL(
      'UPDATE proposal SET author_id = NULL, participant_id = "participant3" WHERE id = "proposalIdf1"',
    )
    const before = (await readProposal()).node
    expect(before).toMatchObject({
      id: proposalId,
      publicationStatus: 'MODERATED',
      requiresPriorModeration: true,
      moderatedAt: null,
    })
    expect(before.revisions.edges.map(edge => edge.node.reason)).not.toContain(reason)

    const result = await graphql(AskRevision, { input }, 'internal_admin')
    expect(result.askProposalRevision).toEqual({
      errorCode: null,
      proposal: { id: proposalId, publicationStatus: 'MODERATED' },
    })

    const after = (await readProposal()).node
    expect(after).toMatchObject({
      id: proposalId,
      publicationStatus: 'MODERATED',
      requiresPriorModeration: true,
      moderatedAt: null,
    })
    expect(after.revisions.totalCount).toBe(before.revisions.totalCount + 1)
    expect(after.revisions.edges).toEqual(
      expect.arrayContaining([expect.objectContaining({ node: { reason, state: 'PENDING' } })]),
    )
    const persisted = await global.runSQL(
      'SELECT JSON_OBJECT("published", published, "draft", is_draft, "priorModeration", requires_prior_moderation, "moderated", moderated_at IS NOT NULL, "participant", participant_id, "author", author_id) AS proposal_state FROM proposal WHERE id = "proposalIdf1"',
    )
    expect(persisted).toMatch(/"published":\s*(?:false|0)\b/)
    expect(persisted).toMatch(/"draft":\s*(?:false|0)\b/)
    expect(persisted).toMatch(/"priorModeration":\s*(?:true|1)\b/)
    expect(persisted).toMatch(/"moderated":\s*(?:false|0)\b/)
    expect(persisted).toMatch(/"participant":\s*"participant3"/)
    expect(persisted).toMatch(/"author":\s*null/)
  })

  it.each(['internal_user', 'internal'])('denies %s and leaves the proposal and revisions unchanged', async actor => {
    const before = (await readProposal()).node
    expect(before.publicationStatus).toBe('MODERATED')
    await expect(graphql(AskRevision, { input }, actor)).rejects.toThrow('Access denied to this field.')
    expect((await readProposal()).node).toEqual(before)
  })
})
