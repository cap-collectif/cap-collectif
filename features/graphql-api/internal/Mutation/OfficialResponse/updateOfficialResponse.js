/* eslint-env jest */
import '../../../_setupDB'

const UpdateOfficialResponseMutation = /* GraphQL*/ `
  mutation UpdateOfficialResponse($input: UpdateOfficialResponseInput!) {
      updateOfficialResponse(input: $input) {
        error
        officialResponse {
          body
          isPublished
          authors {
            id
          }
          proposal {
            id
          }
        }
      }
    }
`

const ProposalOfficialResponseQuery = /* GraphQL */ `
  query ProposalOfficialResponse($id: ID!) {
    node(id: $id) {
      ... on Proposal {
        officialResponse {
          id
          body
          isPublished
          authors {
            id
          }
          proposal {
            id
          }
        }
      }
    }
  }
`

const readOfficialResponse = async id => {
  const { node } = await graphql(ProposalOfficialResponseQuery, { id }, 'internal_admin')
  return node.officialResponse
}

describe('mutations.updateOfficialResponse', () => {
  const sourceProposalId = global.toGlobalId('Proposal', 'proposal1')
  const officialResponseId = global.toGlobalId('OfficialResponse', 'officialResponse11')

  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it('GraphQL admin creates an officialResponse', async () => {
    const response = await graphql(
      UpdateOfficialResponseMutation,
      {
        input: {
          body: '<h3>Non.</h3><p>Cordialement</p>',
          isPublished: false,
          authors: ['VXNlcjp1c2VyU3B5bA=='],
          proposal: 'UHJvcG9zYWw6cHJvcG9zYWwxNw==',
        },
      },
      'internal_admin',
    )
    expect(response).toMatchSnapshot()
  })

  /**
   * @jest-status compliant
   * @jest-reason Checks the refusal and the persisted state of both proposals through the real API.
   */
  it.each([
    ['from another project', 'internal_project_admin', 'proposalProjectWithOwner'],
    ['between authorized forms', 'internal_admin', 'proposal17'],
    ['within the same form', 'internal_admin', 'proposal2'],
  ])('denies moving an official response %s', async (_, viewer, destination) => {
    const proposal = global.toGlobalId('Proposal', destination)
    const input = {
      id: officialResponseId,
      body: 'unauthorized update',
      isPublished: false,
      authors: [global.toGlobalId('User', 'userSpyl')],
      proposal,
    }

    await expect(graphql(UpdateOfficialResponseMutation, { input }, viewer)).rejects.toThrow(
      'Access denied to this field.',
    )

    expect(await readOfficialResponse(sourceProposalId)).toEqual({
      id: officialResponseId,
      body: 'Très bien tout ça je valide',
      isPublished: true,
      authors: [{ id: global.toGlobalId('User', 'user3') }],
      proposal: { id: sourceProposalId },
    })
    expect(await readOfficialResponse(proposal)).toBeNull()
  })

  /**
   * @jest-status compliant
   * @jest-reason Checks the mutation payload and reloads the unpublished response on its original proposal.
   */
  it('allows an admin to update and unpublish a response on its original proposal', async () => {
    const authorId = global.toGlobalId('User', 'userSpyl')
    const input = {
      id: officialResponseId,
      body: '<h3>Non.</h3><p>Cordialement</p>',
      isPublished: false,
      authors: [authorId],
      proposal: sourceProposalId,
    }
    const expectedResponse = {
      body: input.body,
      isPublished: false,
      authors: [{ id: authorId }],
      proposal: { id: sourceProposalId },
    }

    const { updateOfficialResponse } = await graphql(UpdateOfficialResponseMutation, { input }, 'internal_admin')

    expect(updateOfficialResponse).toEqual({ error: null, officialResponse: expectedResponse })
    expect(await readOfficialResponse(sourceProposalId)).toEqual({ id: officialResponseId, ...expectedResponse })
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it('GraphQL admin wants to create an officialResponse but gives no author', async () => {
    const response = await graphql(
      UpdateOfficialResponseMutation,
      {
        input: {
          body: 'new body',
          isPublished: false,
          authors: [],
          proposal: 'UHJvcG9zYWw6cHJvcG9zYWwxNw==',
        },
      },
      'internal_admin',
    )
    expect(response).toMatchSnapshot()
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it('GraphQL admin wants to create an officialResponse but wrong author id', async () => {
    const response = await graphql(
      UpdateOfficialResponseMutation,
      {
        input: {
          body: 'new body',
          isPublished: false,
          authors: ['wrongId'],
          proposal: 'UHJvcG9zYWw6cHJvcG9zYWwxNw==',
        },
      },
      'internal_admin',
    )
    expect(response).toMatchSnapshot()
  })

  /**
   * @jest-status compliant
   * @jest-reason Checks an awaited explicit refusal from the real GraphQL API with controlled request inputs
   * and identity.
   */
  it('GraphQL admin wants to create an officialResponse but wrong proposal id', async () => {
    await expect(
      graphql(
        UpdateOfficialResponseMutation,
        {
          input: {
            body: 'new body',
            isPublished: false,
            authors: ['VXNlcjp1c2VyU3B5bA=='],
            proposal: 'wrongId',
          },
        },
        'internal_admin',
      ),
    ).rejects.toThrow('Access denied to this field.')
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it('GraphQL admin wants to update an officialResponse but wrong id', async () => {
    const response = await graphql(
      UpdateOfficialResponseMutation,
      {
        input: {
          id: 'wrongId',
          body: 'new body',
          isPublished: false,
          authors: ['VXNlcjp1c2VyU3B5bA=='],
          proposal: 'UHJvcG9zYWw6cHJvcG9zYWwxNw==',
        },
      },
      'internal_admin',
    )

    expect(response).toMatchSnapshot()
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it('GraphQL admin remove an author from an officialResponse', async () => {
    const response = await graphql(
      UpdateOfficialResponseMutation,
      {
        input: {
          id: 'T2ZmaWNpYWxSZXNwb25zZTpvZmZpY2lhbFJlc3BvbnNlMjI=',
          body: 'osef',
          isPublished: true,
          authors: ['VXNlcjp1c2VyU3B5bA=='],
          proposal: 'UHJvcG9zYWw6cHJvcG9zYWxJZGYz',
        },
      },
      'internal_admin',
    )

    expect(response).toMatchSnapshot()
  })
})
