/* eslint-env jest */
import '../../../_setupDB'

const TrashQuery = /* GraphQL */ `
  query PublicProposalTrash($id: ID!, $first: Int, $after: String) {
    project: node(id: $id) {
      ... on Project {
        publicProposalTrash(first: $first, after: $after) {
          totalCount
          pageInfo {
            hasNextPage
            endCursor
          }
          edges {
            cursor
            node {
              hidden
              authorName
              date
              reason
              visibleProposal {
                id
                title
                url
              }
            }
          }
        }
      }
    }
  }
`
const id = toGlobalId('Project', 'priorModerationProject')
const query = (first, after) => graphql(TrashQuery, { id, first, after }, 'internal')

describe('project public proposal trash', () => {
  beforeEach(async () => {
    await global.runSQL('UPDATE step SET private = 0, is_enabled = 1 WHERE id = "priorModerationStep"')
    const states = [
      ['proposal1', 990001, 'visible', 'VISIBLE FIRST REFUSAL', '2026-01-03 10:00:00'],
      ['proposal2', 990002, 'invisible', 'SECRET HIDDEN TITLE', '2026-01-02 10:00:00'],
      ['proposal3', 990003, 'visible', 'HISTORICAL REFUSAL', '2026-01-01 10:00:00'],
    ]
    for (const [proposal, reference, status, title, createdAt] of states) {
      await global.runSQL(
        `UPDATE proposal SET proposal_form_id = "priorModerationForm", author_id = "userKiroule", participant_id = NULL, reference = ${reference}, title = "${title}", created_at = "${createdAt}", published = ${
          proposal === 'proposal3' ? 1 : 0
        }, publishedAt = ${
          proposal === 'proposal3' ? `"${createdAt}"` : 'NULL'
        }, is_draft = 0, is_archived = 0, requires_prior_moderation = ${
          proposal === 'proposal3' ? 0 : 1
        }, moderated_at = "2026-01-05 10:00:00", trashed_status = "${status}", trashed_at = "2026-01-05 10:00:00", trashed_reason = "Public refusal reason", deleted_at = NULL WHERE id = "${proposal}"`,
      )
    }
  })

  it('paginates a single ordered list without exposing the hidden proposal', async () => {
    const first = (await query(1)).project.publicProposalTrash
    expect(first.totalCount).toBe(3)
    expect(first.edges[0].node.visibleProposal.title).toBe('VISIBLE FIRST REFUSAL')
    expect(first.pageInfo.hasNextPage).toBe(true)
    const second = (await query(1, first.pageInfo.endCursor)).project.publicProposalTrash
    expect(second.edges[0].node).toMatchObject({ hidden: true, reason: 'Public refusal reason', visibleProposal: null })
    expect(JSON.stringify(second)).not.toContain('SECRET HIDDEN TITLE')
    expect(JSON.stringify(second)).not.toContain(toGlobalId('Proposal', 'proposal2'))
    expect(Buffer.from(second.edges[0].cursor, 'base64').toString()).not.toContain('proposal2')
    const third = (await query(1, second.pageInfo.endCursor)).project.publicProposalTrash
    expect(third.edges[0].node.visibleProposal.title).toBe('HISTORICAL REFUSAL')
    expect(third.pageInfo.hasNextPage).toBe(false)
  })

  it('keeps a deterministic order for equal and null publication dates', async () => {
    await global.runSQL('UPDATE proposal SET created_at = "2026-01-03 10:00:00" WHERE id = "proposal2"')
    const empty = (await query(0)).project.publicProposalTrash
    expect(empty.totalCount).toBe(3)
    expect(empty.edges).toHaveLength(0)
    const first = (await query(1)).project.publicProposalTrash
    const second = (await query(1, first.pageInfo.endCursor)).project.publicProposalTrash
    expect(first.edges[0].node.visibleProposal.title).toBe('VISIBLE FIRST REFUSAL')
    expect(second.edges[0].node.hidden).toBe(true)
    expect(second.edges[0].node.visibleProposal).toBeNull()
    expect(first.edges[0].cursor).not.toBe(second.edges[0].cursor)
  })

  it('filters private and disabled collect steps before counting', async () => {
    await global.runSQL('UPDATE step SET private = 1 WHERE id = "priorModerationStep"')
    expect((await query(20)).project.publicProposalTrash.totalCount).toBe(0)
    await global.runSQL('UPDATE step SET private = 0, is_enabled = 0 WHERE id = "priorModerationStep"')
    expect((await query(20)).project.publicProposalTrash.totalCount).toBe(0)
  })

  it('only includes published proposals selected in an enabled step of the same visible project', async () => {
    await global.runSQL('UPDATE step SET private = 1 WHERE id = "priorModerationStep"')
    await global.runSQL('UPDATE project_abstractstep SET project_id = "priorModerationProject" WHERE id = "pasIdf2"')
    await global.runSQL('UPDATE step SET is_enabled = 1 WHERE id = "selectionStepIdfAnalyse"')
    await global.runSQL(
      'INSERT INTO selection (proposal_id, selection_step_id, created_at) VALUES ("proposal1", "selectionStepIdfAnalyse", "2026-01-01 10:00:00"), ("proposal3", "selectionStepIdfAnalyse", "2026-01-01 10:00:00") ON DUPLICATE KEY UPDATE created_at = VALUES(created_at)',
    )
    const visibleSelection = (await query(20)).project.publicProposalTrash
    expect(visibleSelection.totalCount).toBe(1)
    expect(visibleSelection.edges[0].node.visibleProposal.title).toBe('HISTORICAL REFUSAL')
    expect(JSON.stringify(visibleSelection)).not.toContain('VISIBLE FIRST REFUSAL')

    await global.runSQL('UPDATE step SET is_enabled = 0 WHERE id = "selectionStepIdfAnalyse"')
    expect((await query(20)).project.publicProposalTrash.totalCount).toBe(0)
  })

  it('preserves private-collect trash for the project owner and platform administrator', async () => {
    await global.runSQL('UPDATE step SET private = 1 WHERE id = "priorModerationStep"')
    await global.runSQL('UPDATE project SET owner_id = "userTheo", organizationOwner_id = NULL WHERE id = "priorModerationProject"')
    const as = actor => graphql(TrashQuery, { id, first: 20 }, actor)
    expect((await as('internal')).project.publicProposalTrash.totalCount).toBe(0)
    expect((await as('internal_theo')).project.publicProposalTrash.totalCount).toBe(3)
    expect((await as('internal_admin')).project.publicProposalTrash.totalCount).toBe(3)
  })

  it('only extends private-collect trash to members of the owning organisation', async () => {
    await global.runSQL('UPDATE step SET private = 1 WHERE id = "priorModerationStep"')
    await global.runSQL('UPDATE project SET owner_id = NULL, organizationOwner_id = "organization2" WHERE id = "priorModerationProject"')
    const as = actor => graphql(TrashQuery, { id, first: 20 }, actor)
    expect((await as('internal_valerie')).project.publicProposalTrash.totalCount).toBe(3)
    expect((await as('internal_christophe')).project.publicProposalTrash.totalCount).toBe(3)
    expect((await as('internal_theo')).project.publicProposalTrash.totalCount).toBe(0)
  })

  it('excludes unconfirmed authors from prior moderation cards', async () => {
    await global.runSQL('UPDATE fos_user SET confirmation_token = "unconfirmed-test" WHERE id = "userKiroule"')
    const result = (await query(20)).project.publicProposalTrash
    expect(result.totalCount).toBe(1)
    expect(result.edges[0].node.visibleProposal.title).toBe('HISTORICAL REFUSAL')
  })
})
