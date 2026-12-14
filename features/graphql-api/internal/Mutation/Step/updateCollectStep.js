/* eslint-env jest */
import '../../../_setupDB'

const UpdateCollectStep = /* GraphQL*/ `
    mutation UpdateCollectStepMutation($input: UpdateCollectStepInput!) {
      updateCollectStep(input: $input) {
        collectStep {
          cover {
            id
            name
          }
          preventProposalDelete
          preventProposalEdit
          id
          title
          label
          body
          bodyUsingJoditWysiwyg
          timeless
          timeRange {
            startAt
            endAt
          }
          enabled
          customCode
          metaDescription
          allowAuthorsToAddNews
          defaultSort
          mainView
          private
          defaultStatus {
            name
          }
          statuses {
            name
          }
          votesHelpText
          votesLimit
          votesMin
          votesRanking
          voteThreshold
          publishedVoteDate
          voteType
          budget
          requirements {
            reason
            edges {
              node {
                __typename
              }
            }
          }
          isSecretBallot
          isVocalContributionEnabled
          actionButtonLabel
          voteButtonIcon
        }
      }
    }
`

// Q29sbGVjdFN0ZXA6Y29sbGVjdHN0ZXAx
const stepId = toGlobalId('CollectStep', 'collectstep1')
const proposalFormId = 'proposalForm1'

const input = {
  stepId: stepId,
  label: 'upated label',
  body: 'updated body',
  cover: 'media2',
  bodyUsingJoditWysiwyg: true,
  timeless: true,
  startAt: '2024-03-30 11:22:00',
  endAt: '2024-05-30 11:22:00',
  customCode: 'updated custom code',
  metaDescription: 'updated metadescription',
  isEnabled: true,
  allowAuthorsToAddNews: true,
  defaultSort: 'OLD',
  mainView: 'LIST',
  proposalForm: proposalFormId,
  defaultStatus: null,
  statuses: [
    {
      name: 'status',
      color: 'PRIMARY',
    },
  ],
  votesHelpText: 'help text',
  votesLimit: 20,
  votesMin: 1,
  votesRanking: true,
  voteThreshold: 30,
  publishedVoteDate: null,
  voteType: 'DISABLED',
  budget: 30000,
  requirements: [
    {
      type: 'FIRSTNAME',
    },
    {
      type: 'LASTNAME',
    },
  ],
  requirementsReason: null,
  secretBallot: false,
  proposalArchivedTime: 0,
  proposalArchivedUnitTime: 'MONTHS',
  isCollectByEmailEnabled: false,
  isVocalContributionEnabled: false,
  preventProposalDelete: true,
  preventProposalEdit: true,
  actionButtonLabel: 'VOTE',
  voteButtonIcon: 'THUMB_UP',
}

const updateCollectStepWithVoteIconAndButtonLabelInput = {
  ...input,
  actionButtonLabel: 'SUPPORT',
  voteButtonIcon: 'MONEY_BAG',
}

const priorModerationInput = {
  ...input,
  timeless: false,
  startAt: '2015-01-01 00:00:00',
  endAt: '2060-01-01 00:00:00',
}

const CollectStepPriorModerationQuery = /* GraphQL */ `
  query CollectStepPriorModerationQuery($id: ID!) {
    node(id: $id) {
      ... on CollectStep {
        isProposalModerationEnabled
      }
    }
  }
`

const UpdateCollectStepPriorModeration = /* GraphQL */ `
  mutation UpdateCollectStepPriorModerationMutation($input: UpdateCollectStepInput!) {
    updateCollectStep(input: $input) {
      collectStep {
        id
        isProposalModerationEnabled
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
        moderatedBy {
          id
          username
        }
        moderatedAt
      }
    }
  }
`

const CreateProposalWithPriorModeration = /* GraphQL */ `
  mutation CreateProposalWithPriorModerationMutation($input: CreateProposalInput!) {
    createProposal(input: $input) {
      proposal {
        publicationStatus
        published
        publishedAt
      }
    }
  }
`

const CollectStepPriorModerationProposalsQuery = /* GraphQL */ `
  query CollectStepPriorModerationProposalsQuery(
    $stepId: ID!
    $pendingOneId: ID!
    $pendingTwoId: ID!
    $publishedId: ID!
    $trashedId: ID!
  ) {
    step: node(id: $stepId) {
      ... on CollectStep {
        isProposalModerationEnabled
      }
    }
    pendingOne: node(id: $pendingOneId) {
      ... on Proposal {
        id
        publicationStatus
        published
        publishedAt
        requiresPriorModeration
        moderatedBy {
          id
        }
        moderatedAt
        trashedReason
      }
    }
    pendingTwo: node(id: $pendingTwoId) {
      ... on Proposal {
        id
        publicationStatus
        published
        publishedAt
        requiresPriorModeration
        moderatedBy {
          id
        }
        moderatedAt
        trashedReason
      }
    }
    published: node(id: $publishedId) {
      ... on Proposal {
        id
        publicationStatus
        published
        publishedAt
        requiresPriorModeration
        moderatedBy {
          id
        }
        moderatedAt
        trashedReason
      }
    }
    trashed: node(id: $trashedId) {
      ... on Proposal {
        id
        publicationStatus
        published
        publishedAt
        requiresPriorModeration
        moderatedBy {
          id
        }
        moderatedAt
        trashedReason
      }
    }
  }
`

const ProjectContributorsTotalCountQuery = /* GraphQL */ `
  query ProjectContributorsTotalCountQuery($projectId: ID!) {
    project: node(id: $projectId) {
      ... on Project {
        contributors {
          totalCount
        }
      }
    }
  }
`

const proposalWithPriorModerationInput = {
  proposalFormId,
  body: 'A proposal submitted while prior moderation is configured.',
  theme: 'theme1',
  district: 'RGlzdHJpY3Q6ZGlzdHJpY3Qx',
  category: 'pCategory1',
  address:
    '[{"address_components":[{"long_name":"262","short_name":"262","types":["street_number"]},{"long_name":"Avenue Général Leclerc","short_name":"Avenue Général Leclerc","types":["route"]},{"long_name":"Rennes","short_name":"Rennes","types":["locality","political"]},{"long_name":"Ille-et-Vilaine","short_name":"Ille-et-Vilaine","types":["administrative_area_level_2","political"]},{"long_name":"Bretagne","short_name":"Bretagne","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"35700","short_name":"35700","types":["postal_code"]}],"formatted_address":"262 Avenue Général Leclerc, 35700 Rennes, France","geometry":{"location":{"lat":48.1140978,"lng":-1.6404985}},"types":["street_address"]}]',
  responses: [
    { question: 'UXVlc3Rpb246MQ==', value: '' },
    { question: 'UXVlc3Rpb246Mw==', value: 'Required response' },
    { question: 'UXVlc3Rpb246MTE=', medias: ['media10'] },
    { question: 'UXVlc3Rpb246MTI=', medias: ['media10'] },
  ],
}

/**
 * @jest-status non-compliant
 * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
 */
describe('mutations.updateCollectStep', () => {
  beforeEach(async () => {
    await global.resetFeatureFlags({ vocal_contribution: true })
  })

  it('admin should be able to edit collectStep step.', async () => {
    const response = await graphql(UpdateCollectStep, { input: { ...input } }, 'internal_admin')
    expect(response).toMatchSnapshot()
  })

  it('admin should be able to edit action button label and vote button icon in collectStep step.', async () => {
    const response = await graphql(
      UpdateCollectStep,
      { input: { ...updateCollectStepWithVoteIconAndButtonLabelInput } },
      'internal_admin',
    )
    expect(response).toMatchSnapshot()
  })
})

const CollectStepVocalContributionQuery = /* GraphQL*/ `
  query CollectStepVocalContributionQuery($id: ID!) {
    node(id: $id) {
      ... on CollectStep {
        isVocalContributionEnabled
      }
    }
  }
`

const VocalContributionStepQuery = /* GraphQL*/ `
  query VocalContributionStepQuery {
    vocalContributionStep {
      id
    }
  }
`

const closedStepId = toGlobalId('CollectStep', 'collectstep2')

const isVocalContributionEnabled = async id =>
  (await graphql(CollectStepVocalContributionQuery, { id }, 'internal_admin')).node.isVocalContributionEnabled

describe('mutations.updateCollectStep vocal contribution', () => {
  beforeEach(async () => {
    await global.resetFeatureFlags({ vocal_contribution: true })
  })

  it('keeps a single collect step receiving the vocal contributions', async () => {
    await graphql(UpdateCollectStep, { input: { ...input, isVocalContributionEnabled: true } }, 'internal_admin')
    await graphql(
      UpdateCollectStep,
      { input: { ...input, stepId: closedStepId, proposalForm: 'proposalForm2', isVocalContributionEnabled: true } },
      'internal_admin',
    )

    expect(await isVocalContributionEnabled(stepId)).toBe(false)
    expect(await isVocalContributionEnabled(closedStepId)).toBe(true)
    const response = await graphql(VocalContributionStepQuery, {}, 'internal')
    expect(response.vocalContributionStep).toEqual({ id: closedStepId })
  })

  it('refuses to enable the vocal contribution when the feature is disabled', async () => {
    await global.resetFeatureFlags({ vocal_contribution: false })

    await expect(
      graphql(UpdateCollectStep, { input: { ...input, isVocalContributionEnabled: true } }, 'internal_admin'),
    ).rejects.toThrowError('Vocal contributions are disabled.')
    expect(await isVocalContributionEnabled(stepId)).toBe(false)
  })

  it('hides the vocal contribution step when the feature is disabled', async () => {
    await graphql(UpdateCollectStep, { input: { ...input, isVocalContributionEnabled: true } }, 'internal_admin')
    await global.resetFeatureFlags({ vocal_contribution: false })

    const response = await graphql(VocalContributionStepQuery, {}, 'internal')
    expect(response.vocalContributionStep).toBeNull()
  })
})

/**
 * @jest-status compliant
 */
describe('mutations.updateCollectStep prior proposal moderation', () => {
  beforeEach(async () => {
    await global.resetFeatureFlags({ themes: true, districts: true })
  })

  it('keeps prior proposal moderation disabled by default', async () => {
    const response = await graphql(CollectStepPriorModerationQuery, { id: stepId }, 'internal_admin')

    expect(response.node.isProposalModerationEnabled).toBe(false)
  })

  it('persists the prior proposal moderation setting', async () => {
    const response = await graphql(
      UpdateCollectStepPriorModeration,
      { input: { ...priorModerationInput, isProposalModerationEnabled: true } },
      'internal_admin',
    )

    expect(response.updateCollectStep.collectStep).toEqual({
      id: stepId,
      isProposalModerationEnabled: true,
    })
  })

  it('keeps prior proposal moderation enabled when a partial update omits the setting', async () => {
    await graphql(
      UpdateCollectStepPriorModeration,
      { input: { ...priorModerationInput, isProposalModerationEnabled: true } },
      'internal_admin',
    )

    const response = await graphql(UpdateCollectStepPriorModeration, { input: priorModerationInput }, 'internal_admin')

    expect(response.updateCollectStep.collectStep.isProposalModerationEnabled).toBe(true)
  })

  it.each([
    [false, 'PUBLISHED', true],
    [true, 'MODERATED', false],
  ])(
    'creates a %s moderated proposal with the expected publication state',
    async (isProposalModerationEnabled, publicationStatus, published) => {
      await graphql(
        UpdateCollectStepPriorModeration,
        { input: { ...priorModerationInput, isProposalModerationEnabled } },
        'internal_admin',
      )

      const response = await graphql(
        CreateProposalWithPriorModeration,
        {
          input: {
            ...proposalWithPriorModerationInput,
            title: `Prior moderation ${isProposalModerationEnabled ? 'enabled' : 'disabled'}`,
            draft: false,
          },
        },
        'internal_user',
      )

      expect(response.createProposal.proposal).toMatchObject({
        publicationStatus,
        published,
        publishedAt: published ? expect.any(String) : null,
      })
    },
  )
})

/**
 * @jest-status compliant
 * @jest-reason Verifies moderation settings permissions through the GraphQL API.
 */
describe('mutations.updateCollectStep prior moderation authorization', () => {
  const organizationStepId = toGlobalId('CollectStep', 'collectStepProjectWithOwner')
  const organizationInput = {
    ...priorModerationInput,
    stepId: organizationStepId,
    proposalForm: 'proposalFormProjectWithOwner',
  }
  const permissionQuery = /* GraphQL */ `
    query PriorModerationPermission($id: ID!) {
      node(id: $id) {
        ... on CollectStep {
          viewerCanChangePriorModeration
          isProposalModerationEnabled
        }
      }
    }
  `

  beforeEach(async () => {
    await global.runSQL(
      'UPDATE project SET owner_id = NULL, organizationOwner_id = "organization2" WHERE id = "projectWithOwner"',
    )
  })

  it.each([
    ['internal_valerie', true],
    ['internal_christophe', false],
  ])('exposes the setting permission to %s', async (viewer, allowed) => {
    const result = await graphql(permissionQuery, { id: organizationStepId }, viewer)
    expect(result.node.viewerCanChangePriorModeration).toBe(allowed)
  })

  it.each([false, true])('rejects a member changing the setting from %s', async initial => {
    await global.runSQL(
      `UPDATE step SET is_proposal_moderation_enabled = ${initial ? 1 : 0} WHERE id = "collectStepProjectWithOwner"`,
    )
    await expect(
      graphql(
        UpdateCollectStepPriorModeration,
        {
          input: { ...organizationInput, isProposalModerationEnabled: !initial, confirmPublishPendingProposals: true },
        },
        'internal_christophe',
      ),
    ).rejects.toMatchObject({
      response: { errors: [expect.objectContaining({ message: 'Access denied.' })] },
    })
    const result = await graphql(permissionQuery, { id: organizationStepId }, 'internal_admin')
    expect(result.node.isProposalModerationEnabled).toBe(initial)
  })

  it('allows an organization admin to enable moderation', async () => {
    await global.runSQL('UPDATE step SET is_proposal_moderation_enabled = 0 WHERE id = "collectStepProjectWithOwner"')
    const result = await graphql(
      UpdateCollectStepPriorModeration,
      {
        input: { ...organizationInput, isProposalModerationEnabled: true },
      },
      'internal_valerie',
    )
    expect(result.updateCollectStep.collectStep.isProposalModerationEnabled).toBe(true)
  })

  it('allows a member to save an unchanged setting', async () => {
    await global.runSQL('UPDATE step SET is_proposal_moderation_enabled = 0 WHERE id = "collectStepProjectWithOwner"')
    const result = await graphql(
      UpdateCollectStepPriorModeration,
      {
        input: { ...organizationInput, isProposalModerationEnabled: false },
      },
      'internal_christophe',
    )
    expect(result.updateCollectStep.collectStep.isProposalModerationEnabled).toBe(false)
  })

  it('rejects a null moderation setting', async () => {
    await expect(
      graphql(
        UpdateCollectStepPriorModeration,
        {
          input: { ...organizationInput, isProposalModerationEnabled: null },
        },
        'internal_christophe',
      ),
    ).rejects.toMatchObject({
      response: {
        errors: [expect.objectContaining({ message: 'isProposalModerationEnabled must be true or false.' })],
      },
    })
  })
})

/**
 * @jest-status compliant
 */
describe('mutations.updateCollectStep disabling prior proposal moderation', () => {
  const pendingOneId = toGlobalId('Proposal', 'proposal1')
  const pendingTwoId = toGlobalId('Proposal', 'proposal2')
  const publishedId = toGlobalId('Proposal', 'proposal3')
  const trashedId = toGlobalId('Proposal', 'proposalTrashedVisible1')

  const proposalVariables = {
    stepId,
    pendingOneId,
    pendingTwoId,
    publishedId,
    trashedId,
  }

  const proposalsState = () => graphql(CollectStepPriorModerationProposalsQuery, proposalVariables, 'internal_admin')

  const preparePendingProposals = async () => {
    await global.runSQL('UPDATE step SET is_proposal_moderation_enabled = 1 WHERE id = "collectstep1"')
    await global.runSQL(
      'UPDATE proposal SET requires_prior_moderation = 1, moderated_by_id = NULL, moderated_at = NULL, published = 0, publishedAt = NULL, is_draft = 0, is_archived = 0, trashed_status = NULL, trashed_at = NULL, trashed_reason = NULL, deleted_at = NULL WHERE id IN ("proposal1", "proposal2")',
    )
    await global.runSQL(
      'UPDATE proposal SET requires_prior_moderation = 0, moderated_by_id = NULL, moderated_at = NULL, published = 1, publishedAt = "2020-01-01 00:00:00", is_draft = 0, is_archived = 0, trashed_status = NULL, trashed_at = NULL, trashed_reason = NULL, deleted_at = NULL WHERE id = "proposal3"',
    )
    await global.runSQL(
      'UPDATE proposal SET requires_prior_moderation = 0, moderated_by_id = NULL, moderated_at = NULL, published = 1, publishedAt = "2020-01-01 00:00:00", is_draft = 0, is_archived = 0, trashed_status = "visible", trashed_at = "2020-01-02 00:00:00", trashed_reason = "Existing refusal reason", deleted_at = NULL WHERE id = "proposalTrashedVisible1"',
    )
  }

  beforeEach(async () => {
    await global.resetFeatureFlags({ themes: true, districts: true })
    await preparePendingProposals()
  })

  it('rejects disabling moderation without confirmation and leaves pending proposals unchanged', async () => {
    await expect(
      graphql(
        UpdateCollectStepPriorModeration,
        { input: { ...priorModerationInput, isProposalModerationEnabled: false } },
        'internal_admin',
      ),
    ).rejects.toThrow()

    const state = await proposalsState()
    expect(state.step.isProposalModerationEnabled).toBe(true)
    expect(state.pendingOne).toMatchObject({
      publicationStatus: 'MODERATED',
      published: false,
      publishedAt: null,
      requiresPriorModeration: true,
      moderatedBy: null,
      moderatedAt: null,
    })
    expect(state.pendingTwo).toMatchObject({
      publicationStatus: 'MODERATED',
      published: false,
      publishedAt: null,
      requiresPriorModeration: true,
      moderatedBy: null,
      moderatedAt: null,
    })
  })

  it('disables with confirmation and publishes only pending proposals without a moderation decision', async () => {
    const adminId = toGlobalId('User', 'userAdmin')
    const stateBefore = await proposalsState()

    const response = await graphql(
      UpdateCollectStepPriorModeration,
      {
        input: {
          ...priorModerationInput,
          isProposalModerationEnabled: false,
          confirmPublishPendingProposals: true,
        },
      },
      'internal_admin',
    )

    expect(response.updateCollectStep.collectStep).toEqual({
      id: stepId,
      isProposalModerationEnabled: false,
    })

    const stateAfter = await proposalsState()
    expect(stateAfter.pendingOne).toMatchObject({
      publicationStatus: 'PUBLISHED',
      published: true,
      publishedAt: expect.any(String),
      requiresPriorModeration: true,
      moderatedBy: { id: adminId },
      moderatedAt: expect.any(String),
      trashedReason: null,
    })
    expect(stateAfter.pendingTwo).toMatchObject({
      publicationStatus: 'PUBLISHED',
      published: true,
      publishedAt: expect.any(String),
      requiresPriorModeration: true,
      moderatedBy: { id: adminId },
      moderatedAt: expect.any(String),
      trashedReason: null,
    })
    expect(stateAfter.published).toEqual(stateBefore.published)
    expect(stateAfter.trashed).toEqual(stateBefore.trashed)
  })

  it('rejects a stale moderation decision after confirmed bulk publication', async () => {
    await graphql(
      UpdateCollectStepPriorModeration,
      {
        input: {
          ...priorModerationInput,
          isProposalModerationEnabled: false,
          confirmPublishPendingProposals: true,
        },
      },
      'internal_admin',
    )

    await expect(
      graphql(
        ChangeModeratedProposalPublicationStatus,
        {
          input: {
            proposalId: pendingOneId,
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

    const state = await proposalsState()
    expect(state.pendingOne).toMatchObject({
      publicationStatus: 'PUBLISHED',
      trashedReason: null,
      moderatedBy: { id: toGlobalId('User', 'userAdmin') },
      moderatedAt: expect.any(String),
    })
  })
})

/**
 * @jest-status compliant
 * @jest-reason Covers the public participant counter after a confirmed bulk publication.
 */
describe('mutations.updateCollectStep disabling prior proposal moderation with a warm participant count', () => {
  const projectId = toGlobalId('Project', 'projectWithOwner')
  const projectStepId = toGlobalId('CollectStep', 'collectStepProjectWithOwner')
  const firstPendingProposalId = toGlobalId('Proposal', 'proposal1')
  const secondPendingProposalId = toGlobalId('Proposal', 'proposal2')
  const projectInput = {
    ...priorModerationInput,
    stepId: projectStepId,
    label: 'Dépôt',
    body: 'Ouais le body ouais',
    bodyUsingJoditWysiwyg: false,
    startAt: '2020-10-16 00:00:00',
    endAt: '2031-10-16 00:00:00',
    allowAuthorsToAddNews: false,
    defaultSort: 'RANDOM',
    mainView: 'GRID',
    proposalForm: 'proposalFormProjectWithOwner',
    statuses: [],
    votesHelpText: null,
    votesLimit: null,
    votesMin: null,
    votesRanking: false,
    voteThreshold: null,
    budget: null,
    requirements: [],
  }

  const contributorsTotalCount = async () => {
    const response = await graphql(ProjectContributorsTotalCountQuery, { projectId }, 'internal_user')

    return response.project.contributors.totalCount
  }

  beforeEach(async () => {
    await global.resetFeatureFlags({ themes: true, districts: true })
    await global.runSQL('UPDATE step SET is_proposal_moderation_enabled = 1 WHERE id = "collectStepProjectWithOwner"')
    await global.runSQL(
      'UPDATE proposal SET proposal_form_id = "proposalFormProjectWithOwner", participant_id = "participant3", requires_prior_moderation = 1, moderated_by_id = NULL, moderated_at = NULL, published = 0, publishedAt = NULL, is_draft = 0, is_archived = 0, trashed_status = NULL, trashed_at = NULL, trashed_reason = NULL, deleted_at = NULL, completion_status = "COMPLETED" WHERE id IN ("proposal1", "proposal2")',
    )
  })

  it('counts a participant with two pending proposals exactly once after confirmed bulk publication', async () => {
    const countBeforePublication = await contributorsTotalCount()

    await graphql(
      UpdateCollectStepPriorModeration,
      {
        input: {
          ...projectInput,
          isProposalModerationEnabled: false,
          confirmPublishPendingProposals: true,
        },
      },
      'internal_admin',
    )

    const publishedProposals = await graphql(
      CollectStepPriorModerationProposalsQuery,
      {
        stepId: projectStepId,
        pendingOneId: firstPendingProposalId,
        pendingTwoId: secondPendingProposalId,
        publishedId: toGlobalId('Proposal', 'proposal3'),
        trashedId: toGlobalId('Proposal', 'proposalTrashedVisible1'),
      },
      'internal_admin',
    )

    expect(publishedProposals.pendingOne).toMatchObject({ publicationStatus: 'PUBLISHED', published: true })
    expect(publishedProposals.pendingTwo).toMatchObject({ publicationStatus: 'PUBLISHED', published: true })
    expect(await contributorsTotalCount()).toBe(countBeforePublication + 1)
  })
})
