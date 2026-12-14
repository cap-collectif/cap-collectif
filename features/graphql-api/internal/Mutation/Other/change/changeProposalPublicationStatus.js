/* eslint-env jest */
import '../../../../_setupDB'
import '../../../../_setupES'
import { restoreProposalTestState } from '../../../../_proposalAuthorRestrictions'

afterAll(restoreProposalTestState)

const ChangeProposalPublicationStatus = /* GraphQL */ `
  mutation ChangeProposalPublicationStatusMutation($input: ChangeProposalPublicationStatusInput!) {
    changeProposalPublicationStatus(input: $input) {
      proposal {
        publicationStatus
        trashedReason
      }
    }
  }
`

const ChangeModeratedProposalPublicationStatus = /* GraphQL */ `
  mutation ChangeModeratedProposalPublicationStatusMutation($input: ChangeProposalPublicationStatusInput!) {
    changeProposalPublicationStatus(input: $input) {
      proposal {
        id
        publicationStatus
        published
        trashed
        trashedStatus
        trashedReason
        moderatedBy {
          id
          username
        }
        moderatedAt
      }
    }
  }
`

const ModeratedProposal = /* GraphQL */ `
  query ModeratedProposalQuery($id: ID!) {
    node(id: $id) {
      ... on Proposal {
        id
        publicationStatus
        published
        trashed
        trashedStatus
        trashedReason
        moderatedBy {
          id
          username
        }
        moderatedAt
      }
    }
  }
`

const setStepModeration = (proposalId, enabled) =>
  global.runSQL(
    `UPDATE step s INNER JOIN proposal_form pf ON pf.step_id = s.id INNER JOIN proposal p ON p.proposal_form_id = pf.id SET s.is_proposal_moderation_enabled = ${enabled ? 1 : 0} WHERE p.id = "${proposalId}"`,
  )

const prepareProposalForModeration = async proposalId => {
  await setStepModeration(proposalId, true)
  await global.runSQL(
    `UPDATE proposal SET requires_prior_moderation = 1, moderated_by_id = NULL, moderated_at = NULL, published = 0, publishedAt = NULL, is_draft = 0, is_archived = 0, trashed_status = NULL, trashed_reason = NULL, deleted_at = NULL, updated_at = NULL WHERE id = "${proposalId}"`,
  )
}

const moderationDecision = publicationStatus => ({
  publicationStatus,
  expectedModeratedAt: null,
  expectedUpdatedAt: null,
  ...(publicationStatus === 'TRASHED'
    ? { trashedReason: 'The contribution does not meet the publication rules.' }
    : {}),
})

/**
 * @jest-status non-compliant
 * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
 */
describe('mutations.changeProposalPublicationStatus', () => {
  /**
   * @jest-status compliant
   * @jest-reason Exercises the existing publication mutation and verifies the persisted moderation audit trail.
   */
  it('publishes a proposal awaiting moderation and persists the global administrator decision', async () => {
    const proposalId = 'UHJvcG9zYWw6cHJvcG9zYWwx'
    const adminId = toGlobalId('User', 'userAdmin')
    await prepareProposalForModeration('proposal1')

    const response = await graphql(
      ChangeModeratedProposalPublicationStatus,
      { input: { proposalId, ...moderationDecision('PUBLISHED') } },
      'internal_admin',
    )

    expect(response.changeProposalPublicationStatus.proposal).toMatchObject({
      id: proposalId,
      publicationStatus: 'PUBLISHED',
      published: true,
      moderatedBy: { id: adminId, username: 'admin' },
      moderatedAt: expect.any(String),
    })

    const persisted = await graphql(ModeratedProposal, { id: proposalId }, 'internal_admin')
    expect(persisted.node).toMatchObject({
      id: proposalId,
      publicationStatus: 'PUBLISHED',
      published: true,
      moderatedBy: { id: adminId, username: 'admin' },
      moderatedAt: response.changeProposalPublicationStatus.proposal.moderatedAt,
    })
  })

  it('does not record a moderation decision when the proposal does not require prior moderation', async () => {
    const proposalId = 'UHJvcG9zYWw6cHJvcG9zYWwx'
    await global.runSQL(
      'UPDATE proposal SET requires_prior_moderation = 0, moderated_by_id = NULL, moderated_at = NULL, publishedAt = NULL, is_draft = 0, trashed_status = NULL, deleted_at = NULL WHERE id = "proposal1"',
    )

    const response = await graphql(
      ChangeModeratedProposalPublicationStatus,
      { input: { proposalId, publicationStatus: 'PUBLISHED' } },
      'internal_admin',
    )

    expect(response.changeProposalPublicationStatus.proposal).toMatchObject({
      id: proposalId,
      publicationStatus: 'PUBLISHED',
      published: true,
      moderatedBy: null,
      moderatedAt: null,
    })

    const persisted = await graphql(ModeratedProposal, { id: proposalId }, 'internal_admin')
    expect(persisted.node).toMatchObject({
      id: proposalId,
      moderatedBy: null,
      moderatedAt: null,
    })
  })

  /**
   * @jest-status compliant
   * @jest-reason A proposal cannot be exposed before its author confirms the email address.
   */
  it('refuses to publish a proposal awaiting email confirmation before moderation', async () => {
    const proposalId = 'UHJvcG9zYWw6cHJvcG9zYWwx'
    await prepareProposalForModeration('proposal1')
    await global.runSQL(
      'UPDATE proposal SET author_id = "userNotConfirmedWithContributions", participant_id = NULL WHERE id = "proposal1"',
    )

    await expect(
      graphql(
        ChangeModeratedProposalPublicationStatus,
        { input: { proposalId, ...moderationDecision('PUBLISHED') } },
        'internal_admin',
      ),
    ).rejects.toThrow('Access denied')
  })

  it.each(['DRAFT', 'ARCHIVED'])('rejects %s as an initial moderation decision', async publicationStatus => {
    await prepareProposalForModeration('proposal1')

    await expect(
      graphql(
        ChangeModeratedProposalPublicationStatus,
        { input: { proposalId: toGlobalId('Proposal', 'proposal1'), publicationStatus } },
        'internal_admin',
      ),
    ).rejects.toThrow('admin.proposal.moderation.invalid-initial-decision')
  })

  /**
   * @jest-status compliant
   * @jest-reason Exercises the public optimistic-concurrency contract for moderation decisions.
   */
  describe('prior moderation decision concurrency', () => {
    const proposalId = 'UHJvcG9zYWw6cHJvcG9zYWwx'

    it('accepts the null moderation timestamp for a proposal awaiting its first decision', async () => {
      await prepareProposalForModeration('proposal1')

      const response = await graphql(
        ChangeModeratedProposalPublicationStatus,
        { input: { proposalId, ...moderationDecision('PUBLISHED') } },
        'internal_admin',
      )

      expect(response.changeProposalPublicationStatus.proposal.moderatedAt).toEqual(expect.any(String))
    })

    it('rejects a stale first-decision timestamp with the moderator identity and decision date', async () => {
      await prepareProposalForModeration('proposal1')

      await graphql(
        ChangeModeratedProposalPublicationStatus,
        { input: { proposalId, ...moderationDecision('PUBLISHED') } },
        'internal_admin',
      )

      await expect(
        graphql(
          ChangeModeratedProposalPublicationStatus,
          {
            input: {
              proposalId,
              publicationStatus: 'TRASHED',
              trashedReason: 'A stale decision must be refused.',
              expectedModeratedAt: null,
            },
          },
          'internal_admin',
        ),
      ).rejects.toMatchObject({
        response: {
          errors: [
            expect.objectContaining({
              message: 'admin.proposal.moderation.already-moderated',
              extensions: expect.objectContaining({ moderatedBy: 'admin', moderatedAt: expect.any(String) }),
            }),
          ],
        },
      })
    })

    it('accepts a correction when it provides the current moderation timestamp', async () => {
      await prepareProposalForModeration('proposal1')

      const firstDecision = await graphql(
        ChangeModeratedProposalPublicationStatus,
        {
          input: {
            proposalId,
            publicationStatus: 'TRASHED',
            trashedReason: 'First decision.',
            expectedModeratedAt: null,
            expectedUpdatedAt: null,
          },
        },
        'internal_admin',
      )

      const response = await graphql(
        ChangeModeratedProposalPublicationStatus,
        {
          input: {
            proposalId,
            publicationStatus: 'PUBLISHED',
            expectedModeratedAt: firstDecision.changeProposalPublicationStatus.proposal.moderatedAt,
          },
        },
        'internal_admin',
      )

      expect(response.changeProposalPublicationStatus.proposal.publicationStatus).toBe('PUBLISHED')
    })

    it('rejects a stale correction even when decisions occur in the same second', async () => {
      await prepareProposalForModeration('proposal1')

      const firstDecision = await graphql(
        ChangeModeratedProposalPublicationStatus,
        { input: { proposalId, ...moderationDecision('PUBLISHED') } },
        'internal_admin',
      )
      const firstModeratedAt = firstDecision.changeProposalPublicationStatus.proposal.moderatedAt
      const correction = await graphql(
        ChangeModeratedProposalPublicationStatus,
        {
          input: {
            proposalId,
            publicationStatus: 'TRASHED',
            trashedReason: 'A corrected decision.',
            expectedModeratedAt: firstModeratedAt,
          },
        },
        'internal_admin',
      )

      expect(correction.changeProposalPublicationStatus.proposal.moderatedAt).not.toBe(firstModeratedAt)

      await expect(
        graphql(
          ChangeModeratedProposalPublicationStatus,
          { input: { proposalId, publicationStatus: 'PUBLISHED', expectedModeratedAt: firstModeratedAt } },
          'internal_admin',
        ),
      ).rejects.toThrow('admin.proposal.moderation.already-moderated')
    })

    it('keeps the existing non-moderated status change behavior', async () => {
      await global.runSQL(
        'UPDATE proposal SET requires_prior_moderation = 0, moderated_by_id = NULL, moderated_at = NULL, publishedAt = NULL, is_draft = 0, trashed_status = NULL, deleted_at = NULL WHERE id = "proposal1"',
      )

      const response = await graphql(
        ChangeModeratedProposalPublicationStatus,
        { input: { proposalId, publicationStatus: 'PUBLISHED', expectedModeratedAt: null } },
        'internal_admin',
      )

      expect(response.changeProposalPublicationStatus.proposal.publicationStatus).toBe('PUBLISHED')
    })
  })

  /**
   * @jest-status compliant
   * @jest-reason Exercises the real publication-status mutation and distinguishes moderated refusals from existing refusals.
   */
  it.each([
    ['without a reason', {}],
    ['with a whitespace-only reason', { trashedReason: '   ' }],
  ])('rejects a refusal %s for a proposal awaiting moderation', async (_scenario, refusalInput) => {
    await prepareProposalForModeration('proposal1')

    await expect(
      graphql(
        ChangeModeratedProposalPublicationStatus,
        {
          input: {
            proposalId: 'UHJvcG9zYWw6cHJvcG9zYWwx',
            publicationStatus: 'TRASHED',
            expectedModeratedAt: null,
            expectedUpdatedAt: null,
            ...refusalInput,
          },
        },
        'internal_admin',
      ),
    ).rejects.toThrow('admin.proposal.moderation.reason-required')
  })

  it('trashes a proposal awaiting moderation with its reason and the global administrator decision', async () => {
    const proposalId = 'UHJvcG9zYWw6cHJvcG9zYWwx'
    const adminId = toGlobalId('User', 'userAdmin')
    const reason = 'The contribution does not meet the publication rules.'
    await prepareProposalForModeration('proposal1')

    const response = await graphql(
      ChangeModeratedProposalPublicationStatus,
      { input: { proposalId, ...moderationDecision('TRASHED'), trashedReason: reason } },
      'internal_admin',
    )

    expect(response.changeProposalPublicationStatus.proposal).toMatchObject({
      id: proposalId,
      publicationStatus: 'TRASHED',
      trashed: true,
      trashedReason: reason,
      moderatedBy: { id: adminId, username: 'admin' },
      moderatedAt: expect.any(String),
    })

    const persisted = await graphql(ModeratedProposal, { id: proposalId }, 'internal_admin')
    expect(persisted.node).toMatchObject({
      id: proposalId,
      publicationStatus: 'TRASHED',
      trashed: true,
      trashedReason: reason,
      moderatedBy: { id: adminId, username: 'admin' },
      moderatedAt: response.changeProposalPublicationStatus.proposal.moderatedAt,
    })
  })

  it('requires a reason when moving an already moderated proposal to the visible trash', async () => {
    const proposalId = 'UHJvcG9zYWw6cHJvcG9zYWwx'
    await prepareProposalForModeration('proposal1')

    const moderation = await graphql(
      ChangeModeratedProposalPublicationStatus,
      { input: { proposalId, ...moderationDecision('PUBLISHED') } },
      'internal_admin',
    )

    await expect(
      graphql(
        ChangeModeratedProposalPublicationStatus,
        {
          input: {
            proposalId,
            publicationStatus: 'TRASHED',
            expectedModeratedAt: moderation.changeProposalPublicationStatus.proposal.moderatedAt,
          },
        },
        'internal_admin',
      ),
    ).rejects.toThrow('admin.proposal.moderation.reason-required')
  })

  it.each(['TRASHED', 'PUBLISHED'])('preserves the audit and cannot requeue a %s decision', async publicationStatus => {
    const proposalId = 'UHJvcG9zYWw6cHJvcG9zYWwx'
    await prepareProposalForModeration('proposal1')

    const decision = await graphql(
      ChangeModeratedProposalPublicationStatus,
      {
        input: {
          proposalId,
          ...moderationDecision(publicationStatus),
        },
      },
      'internal_admin',
    )

    await expect(
      graphql(
        ChangeModeratedProposalPublicationStatus,
        { input: { proposalId, publicationStatus: 'MODERATED' } },
        'internal_admin',
      ),
    ).rejects.toThrow('admin.proposal.moderation.invalid-initial-decision')

    const persisted = await graphql(ModeratedProposal, { id: proposalId }, 'internal_admin')
    expect(persisted.node).toMatchObject({
      id: proposalId,
      publicationStatus,
      moderatedBy: decision.changeProposalPublicationStatus.proposal.moderatedBy,
      moderatedAt: decision.changeProposalPublicationStatus.proposal.moderatedAt,
    })
  })

  it('requires a reason for a hidden refusal after publication on a moderated step', async () => {
    const proposalId = 'UHJvcG9zYWw6cHJvcG9zYWwx'
    await prepareProposalForModeration('proposal1')
    const published = await graphql(
      ChangeModeratedProposalPublicationStatus,
      { input: { proposalId, ...moderationDecision('PUBLISHED') } },
      'internal_admin',
    )
    const expectedModeratedAt = published.changeProposalPublicationStatus.proposal.moderatedAt

    await expect(
      graphql(
        ChangeModeratedProposalPublicationStatus,
        { input: { proposalId, publicationStatus: 'TRASHED_NOT_VISIBLE', trashedReason: '   ', expectedModeratedAt } },
        'internal_admin',
      ),
    ).rejects.toThrow('admin.proposal.moderation.reason-required')
    expect((await graphql(ModeratedProposal, { id: proposalId }, 'internal_admin')).node.publicationStatus).toBe(
      'PUBLISHED',
    )

    const result = await graphql(
      ChangeModeratedProposalPublicationStatus,
      {
        input: {
          proposalId,
          publicationStatus: 'TRASHED_NOT_VISIBLE',
          trashedReason: 'Off-topic',
          expectedModeratedAt,
        },
      },
      'internal_admin',
    )
    expect(result.changeProposalPublicationStatus.proposal.publicationStatus).toBe('TRASHED_NOT_VISIBLE')
  })

  it('requires a reason for an initial hidden moderation refusal', async () => {
    const proposalId = 'UHJvcG9zYWw6cHJvcG9zYWwx'
    await prepareProposalForModeration('proposal1')

    await expect(
      graphql(
        ChangeModeratedProposalPublicationStatus,
        {
          input: {
            proposalId,
            publicationStatus: 'TRASHED_NOT_VISIBLE',
            expectedModeratedAt: null,
            expectedUpdatedAt: null,
          },
        },
        'internal_admin',
      ),
    ).rejects.toThrow('admin.proposal.moderation.reason-required')
  })

  it('keeps an initial hidden moderation refusal hidden and persists its audit', async () => {
    const proposalId = 'UHJvcG9zYWw6cHJvcG9zYWwx'
    const adminId = toGlobalId('User', 'userAdmin')
    const reason = 'The contribution requires a hidden refusal.'
    await prepareProposalForModeration('proposal1')

    const response = await graphql(
      ChangeModeratedProposalPublicationStatus,
      {
        input: {
          proposalId,
          publicationStatus: 'TRASHED_NOT_VISIBLE',
          trashedReason: reason,
          expectedModeratedAt: null,
          expectedUpdatedAt: null,
        },
      },
      'internal_admin',
    )

    expect(response.changeProposalPublicationStatus.proposal).toMatchObject({
      id: proposalId,
      publicationStatus: 'TRASHED_NOT_VISIBLE',
      trashed: true,
      trashedStatus: 'INVISIBLE',
      trashedReason: reason,
      moderatedBy: { id: adminId, username: 'admin' },
      moderatedAt: expect.any(String),
    })

    const persisted = await graphql(ModeratedProposal, { id: proposalId }, 'internal_admin')
    expect(persisted.node).toMatchObject({
      id: proposalId,
      publicationStatus: 'TRASHED_NOT_VISIBLE',
      trashed: true,
      trashedStatus: 'INVISIBLE',
      trashedReason: reason,
      moderatedBy: { id: adminId, username: 'admin' },
      moderatedAt: response.changeProposalPublicationStatus.proposal.moderatedAt,
    })
  })

  it.each(['TRASHED', 'TRASHED_NOT_VISIBLE'])(
    'requires a reason for the first %s decision after moderation is disabled',
    async publicationStatus => {
      const proposalId = 'UHJvcG9zYWw6cHJvcG9zYWwx'
      await prepareProposalForModeration('proposal1')
      await setStepModeration('proposal1', false)
      await expect(
        graphql(
          ChangeModeratedProposalPublicationStatus,
          { input: { proposalId, publicationStatus, trashedReason: '  ', expectedModeratedAt: null, expectedUpdatedAt: null } },
          'internal_admin',
        ),
      ).rejects.toThrow('admin.proposal.moderation.reason-required')
    },
  )

  it.each(['TRASHED', 'TRASHED_NOT_VISIBLE'])(
    'requires a reason for %s when moderation was enabled after the deposit',
    async publicationStatus => {
      const proposalId = 'UHJvcG9zYWw6cHJvcG9zYWwx'
      await setStepModeration('proposal1', true)
      await global.runSQL(
        'UPDATE proposal SET requires_prior_moderation = 0, published = 1, moderated_at = NULL, is_draft = 0, trashed_status = NULL, deleted_at = NULL WHERE id = "proposal1"',
      )

      await expect(
        graphql(ChangeModeratedProposalPublicationStatus, { input: { proposalId, publicationStatus, trashedReason: '  ' } }, 'internal_admin'),
      ).rejects.toThrow('admin.proposal.moderation.reason-required')
    },
  )

  it.each(['TRASHED', 'TRASHED_NOT_VISIBLE'])(
    'allows %s without a reason when moderation was disabled after the deposit',
    async publicationStatus => {
      const proposalId = 'UHJvcG9zYWw6cHJvcG9zYWwx'
      await prepareProposalForModeration('proposal1')
      await setStepModeration('proposal1', false)
      await global.runSQL('UPDATE proposal SET published = 1 WHERE id = "proposal1"')

      const response = await graphql(
        ChangeModeratedProposalPublicationStatus,
        { input: { proposalId, publicationStatus, expectedModeratedAt: null, expectedUpdatedAt: null } },
        'internal_admin',
      )
      expect(response.changeProposalPublicationStatus.proposal.publicationStatus).toBe(publicationStatus)
    },
  )

  it('keeps the existing optional reason behavior for a proposal that does not require moderation', async () => {
    const proposalId = 'UHJvcG9zYWw6cHJvcG9zYWwx'
    await global.runSQL(
      'UPDATE proposal SET requires_prior_moderation = 0, moderated_by_id = NULL, moderated_at = NULL, publishedAt = NULL, is_draft = 0, trashed_status = NULL, trashed_reason = NULL, deleted_at = NULL WHERE id = "proposal1"',
    )

    const response = await graphql(
      ChangeModeratedProposalPublicationStatus,
      { input: { proposalId, publicationStatus: 'TRASHED' } },
      'internal_admin',
    )

    expect(response.changeProposalPublicationStatus.proposal).toMatchObject({
      id: proposalId,
      publicationStatus: 'TRASHED',
      trashed: true,
      trashedReason: null,
      moderatedBy: null,
      moderatedAt: null,
    })
  })

  /**
   * @jest-status compliant
   * @jest-reason Exercises the authorization boundary for both moderation decisions through the real mutation.
   */
  describe('prior moderation authorization', () => {
    const projectProposalId = toGlobalId('Proposal', 'proposalProjectWithOwner')

    it.each(['PUBLISHED', 'TRASHED'])(
      'allows the project administrator to %s a proposal in their project',
      async publicationStatus => {
        await prepareProposalForModeration('proposalProjectWithOwner')

        const response = await graphql(
          ChangeModeratedProposalPublicationStatus,
          { input: { proposalId: projectProposalId, ...moderationDecision(publicationStatus) } },
          'internal_project_admin',
        )

        expect(response.changeProposalPublicationStatus.proposal).toMatchObject({
          id: projectProposalId,
          publicationStatus,
        })
      },
    )

    describe.each([
      [
        'a non-admin project owner',
        'internal_user',
        'proposalProjectWithOwner',
        'UPDATE project SET owner_id = "user5", organizationOwner_id = NULL WHERE id = "projectWithOwner"',
      ],
      [
        'an organization member',
        'internal_christophe',
        'proposalProjectWithOwner',
        'UPDATE project SET owner_id = NULL, organizationOwner_id = "organization2" WHERE id = "projectWithOwner"',
      ],
      ['a project administrator outside the project', 'internal_project_admin', 'proposal1', null],
    ])('%s', (_role, client, proposalId, projectOwnershipSql) => {
      it.each(['PUBLISHED', 'TRASHED'])('cannot %s a proposal awaiting moderation', async publicationStatus => {
        await prepareProposalForModeration(proposalId)

        if (projectOwnershipSql) {
          await global.runSQL(projectOwnershipSql)
        }

        await expect(
          graphql(
            ChangeModeratedProposalPublicationStatus,
            { input: { proposalId: toGlobalId('Proposal', proposalId), ...moderationDecision(publicationStatus) } },
            client,
          ),
        ).rejects.toThrow('Access denied')
      })
    })
  })

  it('GraphQL client wants to trash a proposal', async () => {
    await expect(
      graphql(
        ChangeProposalPublicationStatus,
        {
          input: {
            publicationStatus: 'TRASHED',
            trashedReason: 'POPO',
            proposalId: 'UHJvcG9zYWw6cHJvcG9zYWwx',
          },
        },
        'internal_admin',
      ),
    ).resolves.toMatchSnapshot()
  })

  it('should update the status to ARCHIVED', async () => {
    const createAnalysis = await graphql(
      ChangeProposalPublicationStatus,
      {
        input: {
          publicationStatus: 'ARCHIVED',
          proposalId: 'UHJvcG9zYWw6cHJvcG9zYWxBcmNoaXZpbmdTdGVwQXJjaGl2ZWQ=',
        },
      },
      'internal_admin',
    )
    expect(createAnalysis).toMatchSnapshot()
  })
})
