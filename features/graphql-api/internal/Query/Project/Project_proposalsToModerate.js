/* eslint-env jest */
import '../../../_setupDB'
import '../../../_setupES'
import { restoreProposalTestState } from '../../../_proposalAuthorRestrictions'

afterAll(restoreProposalTestState)

const CreateProposal = /* GraphQL */ `
  mutation CreateProposalAwaitingModerationMutation($input: CreateProposalInput!) {
    createProposal(input: $input) {
      proposal {
        id
        publicationStatus
        published
        publishedAt
        requiresPriorModeration
        updatedAt
      }
    }
  }
`

const ProjectProposalsByState = /* GraphQL */ `
  query ProjectProposalsByStateQuery($projectId: ID!, $count: Int!, $term: String!) {
    project: node(id: $projectId) {
      ... on Project {
        toModerate: proposals(first: $count, state: TO_MODERATE, term: $term) {
          totalCount
          edges {
            node {
              id
              publicationStatus
              requiresPriorModeration
            }
          }
        }
        all: proposals(first: $count, state: ALL, term: $term) {
          edges {
            node {
              id
            }
          }
        }
        drafts: proposals(first: $count, state: DRAFT, term: $term) {
          edges {
            node {
              id
            }
          }
        }
        published: proposals(first: $count, state: PUBLISHED, term: $term) {
          edges {
            node {
              id
            }
          }
        }
        trashed: proposals(first: $count, state: TRASHED, term: $term) {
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

const ChangeProposalPublicationStatus = /* GraphQL */ `
  mutation ChangeProposalPublicationStatusForContributionsMutation($input: ChangeProposalPublicationStatusInput!) {
    changeProposalPublicationStatus(input: $input) {
      proposal {
        id
      }
    }
  }
`

const ProjectProposalModerationTrace = /* GraphQL */ `
  query ProjectProposalModerationTraceQuery(
    $projectId: ID!
    $count: Int!
    $publishedTerm: String!
    $trashedTerm: String!
  ) {
    project: node(id: $projectId) {
      ... on Project {
        published: proposals(first: $count, state: PUBLISHED, term: $publishedTerm) {
          edges {
            node {
              id
              moderatedBy {
                username
              }
              moderatedAt
            }
          }
        }
        trashed: proposals(first: $count, state: TRASHED, term: $trashedTerm) {
          edges {
            node {
              id
              moderatedBy {
                username
              }
              moderatedAt
              trashedReason
            }
          }
        }
      }
    }
  }
`

const proposalIds = connection => connection.edges.map(edge => edge.node.id)
const ModerationVisibility = /* GraphQL */ `
  query ModerationVisibility($projectId: ID!, $stepId: ID!, $term: String!, $count: Int!) {
    project: node(id: $projectId) {
      ... on Project {
        pending: proposals(first: $count, state: TO_MODERATE, term: $term) {
          totalCount
          edges {
            node {
              id
            }
          }
        }
        all: proposals(first: $count, state: ALL, term: $term) {
          totalCount
          edges {
            node {
              id
            }
          }
        }
      }
    }
    step: node(id: $stepId) {
      ... on CollectStep {
        pending: proposals(first: $count, state: TO_MODERATE, term: $term) {
          totalCount
          edges {
            node {
              id
            }
          }
        }
        all: proposals(first: $count, state: ALL, term: $term) {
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
const proposalInput = title => ({
  proposalFormId: 'proposalformIdfBP3',
  title,
  body: 'This proposal must remain in the moderation queue.',
  category: 'pCategory2',
  address:
    '[{"address_components":[{"long_name":"262","short_name":"262","types":["street_number"]},{"long_name":"Avenue Général Leclerc","short_name":"Avenue Général Leclerc","types":["route"]},{"long_name":"Rennes","short_name":"Rennes","types":["locality","political"]},{"long_name":"Ille-et-Vilaine","short_name":"Ille-et-Vilaine","types":["administrative_area_level_2","political"]},{"long_name":"Bretagne","short_name":"Bretagne","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"35700","short_name":"35700","types":["postal_code"]}],"formatted_address":"262 Avenue Général Leclerc, 35700 Rennes, France","geometry":{"bounds":{"northeast":{"lat":48.1140978,"lng":-1.6404985},"southwest":{"lat":48.1140852,"lng":-1.641847730291502}},"location":{"lat":48.1140852,"lng":-1.6404985},"location_type":"RANGE_INTERPOLATED","viewport":{"northeast":{"lat":48.1154404802915,"lng":-1.639149769708498},"southwest":{"lat":48.1127425197085,"lng":-1.641847730291502}}},"place_id":"EjIyNjIgQXZlbnVlIEfDqW7DqXJhbCBMZWNsZXJjLCAzNTcwMCBSZW5uZXMsIEZyYW5jZQ","types":["street_address"]}]',
  responses: [{ question: toGlobalId('Question', '1393'), value: 'ERL' }],
})

/**
 * @jest-status compliant
 * @jest-reason Covers the Contributions read contract with a proposal created through the real API and Elasticsearch index.
 */
describe('Internal.projects.proposals TO_MODERATE', () => {
  it('lists proposals awaiting prior moderation with their own count, apart from drafts, published proposals and trash', async () => {
    await global.runSQL('UPDATE step SET is_proposal_moderation_enabled = 1 WHERE id = "collectstepIdf3"')
    const projectId = toGlobalId('Project', 'projectIdf3')
    const title = 'Contribution awaiting prior moderation in Contributions'
    const beforeCreation = await graphql(
      ProjectProposalsByState,
      { projectId, count: 50, term: title },
      'internal_admin',
    )

    const created = await graphql(
      CreateProposal,
      {
        input: proposalInput(title),
      },
      'internal_user',
    )

    expect(created.createProposal.proposal).toMatchObject({
      publicationStatus: 'MODERATED',
      published: false,
      publishedAt: null,
      requiresPriorModeration: true,
    })

    const response = await graphql(ProjectProposalsByState, { projectId, count: 50, term: title }, 'internal_admin')
    const proposalId = created.createProposal.proposal.id
    const toModerateProposal = response.project.toModerate.edges.find(edge => edge.node.id === proposalId)

    expect(response.project.toModerate.totalCount).toBe(beforeCreation.project.toModerate.totalCount + 1)
    expect(toModerateProposal).toMatchObject({
      node: {
        id: proposalId,
        publicationStatus: 'MODERATED',
        requiresPriorModeration: true,
      },
    })
    expect(proposalIds(response.project.drafts)).not.toContain(proposalId)
    expect(proposalIds(response.project.published)).not.toContain(proposalId)
    expect(proposalIds(response.project.trashed)).not.toContain(proposalId)
    expect(proposalIds(response.project.all)).toContain(proposalId)

    const variables = { projectId, stepId: toGlobalId('CollectStep', 'collectstepIdf3'), term: title, count: 1 }
    for (const [role, visible] of [
      ['internal_admin', true],
      ['internal', false],
      ['internal_user', true],
      ['internal_pierre', false],
      ['internal_super_admin', true],
      ['internal', false],
    ]) {
      for (const count of [1, 0]) {
        const result = await graphql(ModerationVisibility, { ...variables, count }, role)
        for (const scope of ['project', 'step']) {
          for (const state of ['pending', 'all']) {
            const connection = result[scope][state]
            expect(connection.totalCount).toBe(visible ? 1 : 0)
            expect(proposalIds(connection)).toEqual(visible && count ? [proposalId] : [])
          }
        }
      }
    }
  }, 90000)

  it('excludes proposals from authors whose email is not confirmed', async () => {
    await global.runSQL('UPDATE step SET is_proposal_moderation_enabled = 1 WHERE id = "collectstepIdf3"')
    await graphql('query EstablishUserSession { __typename }', {}, 'internal_user')
    await global.runSQL(
      'UPDATE fos_user SET confirmation_token = "awaiting-confirmation" WHERE email = "user@test.com"',
    )
    const projectId = toGlobalId('Project', 'projectIdf3')
    const title = 'Contribution from an unconfirmed author'

    const mutationResponse = await fetch('https://capco.test/graphql/internal', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ query: CreateProposal, variables: { input: proposalInput(title) } }),
    })
    expect(mutationResponse.ok).toBe(true)
    const { data: created, errors } = await mutationResponse.json()
    expect(errors).toBeUndefined()
    const response = await graphql(ProjectProposalsByState, { projectId, count: 50, term: title }, 'internal_admin')
    const proposalId = created.createProposal.proposal.id

    expect(created.createProposal.proposal.publicationStatus).toBe('UNPUBLISHED')
    expect(proposalIds(response.project.toModerate)).not.toContain(proposalId)
  })

  it('returns the moderation trace in Contributions published and trash tabs', async () => {
    await global.runSQL('UPDATE step SET is_proposal_moderation_enabled = 1 WHERE id = "collectstepIdf3"')
    const projectId = toGlobalId('Project', 'projectIdf3')
    const publishedTitle = 'Published contribution with a moderation trace'
    const trashedTitle = 'Trashed contribution with a moderation trace'
    const published = await graphql(CreateProposal, { input: proposalInput(publishedTitle) }, 'internal_user')
    const trashed = await graphql(CreateProposal, { input: proposalInput(trashedTitle) }, 'internal_user')
    const publishedId = published.createProposal.proposal.id
    const trashedId = trashed.createProposal.proposal.id

    await graphql(
      ChangeProposalPublicationStatus,
      {
        input: {
          proposalId: publishedId,
          publicationStatus: 'PUBLISHED',
          expectedModeratedAt: null,
          expectedUpdatedAt: published.createProposal.proposal.updatedAt,
        },
      },
      'internal_admin',
    )
    await graphql(
      ChangeProposalPublicationStatus,
      {
        input: {
          proposalId: trashedId,
          publicationStatus: 'TRASHED',
          trashedReason: 'Duplicate contribution',
          expectedModeratedAt: null,
          expectedUpdatedAt: trashed.createProposal.proposal.updatedAt,
        },
      },
      'internal_admin',
    )

    const response = await graphql(
      ProjectProposalModerationTrace,
      { projectId, count: 50, publishedTerm: publishedTitle, trashedTerm: trashedTitle },
      'internal_admin',
    )
    const publishedProposal = response.project.published.edges.find(edge => edge.node.id === publishedId)
    const trashedProposal = response.project.trashed.edges.find(edge => edge.node.id === trashedId)

    expect(publishedProposal).toMatchObject({
      node: { id: publishedId, moderatedBy: { username: 'admin' }, moderatedAt: expect.any(String) },
    })
    expect(trashedProposal).toMatchObject({
      node: {
        id: trashedId,
        moderatedBy: { username: 'admin' },
        moderatedAt: expect.any(String),
        trashedReason: 'Duplicate contribution',
      },
    })
  })
})
