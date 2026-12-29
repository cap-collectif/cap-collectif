/* eslint-env jest */

const argumentId = toGlobalId('DebateArgument', 'DebateAnonymousArgumentFor1')
const debateId = toGlobalId('Debate', 'debateCannabis')
const argumentVoteId = toGlobalId('DebateArgument', 'debateArgument1')

const argumentQuery = /* GraphQL */ `
  query PrivateDebateArgument($id: ID!) {
    argument: node(id: $id) {
      ... on DebateAnonymousArgument {
        email
        consentInternalCommunication
        origin
      }
    }
  }
`

const argumentWidgetQuery = /* GraphQL */ `
  query PrivateDebateArgumentWidget($id: ID!) {
    argument: node(id: $id) {
      ... on DebateAnonymousArgument {
        widgetOriginUrl
        geoip {
          countryName
        }
        votes {
          edges {
            node {
              id
              widgetOriginUrl
            }
          }
        }
      }
    }
  }
`

const votesQuery = /* GraphQL */ `
  query PrivateDebateVotes($id: ID!) {
    debate: node(id: $id) {
      ... on Debate {
        votes(first: 100) {
          edges {
            node {
              id
              origin
            }
          }
        }
      }
    }
  }
`

const argumentVotesQuery = /* GraphQL */ `
  query PrivateDebateArgumentVotes($id: ID!) {
    argument: node(id: $id) {
      ... on DebateArgument {
        votes {
          edges {
            node {
              id
              origin
            }
          }
        }
      }
    }
  }
`

const voteDetailsQuery = /* GraphQL */ `
  query PrivateDebateVoteDetails($id: ID!) {
    debate: node(id: $id) {
      ... on Debate {
        votes(first: 100) {
          edges {
            node {
              id
              ... on DebateVote {
                geoip {
                  countryName
                }
              }
              ... on DebateAnonymousVote {
                widgetOriginUrl
                geoip {
                  countryName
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
 * @jest-status compliant
 * @jest-reason Verifies private debate participant data through the GraphQL API for each role.
 */
describe('Internal|Debate private participant data', () => {
  it.each([
    ['regular user', { email: 'user@test.com', password: 'user' }],
    ['project administrator', { email: 'theo@cap-collectif.com', password: 'toto' }],
  ])('denies access to a %s', async (_role, credentials) => {
    for (const field of ['email', 'consentInternalCommunication', 'origin']) {
      const query = `query($id: ID!) { argument: node(id: $id) { ... on DebateAnonymousArgument { ${field} } } }`
      const argument = await rawInternalGraphql(query, { id: argumentId }, credentials)
      expect(argument.data.argument).toBeNull()
      expect(argument.extensions.warnings).toEqual(
        expect.arrayContaining([
          expect.objectContaining({ message: 'Access denied to this field.', path: ['argument', field] }),
        ]),
      )
    }

    const widget = await rawInternalGraphql(argumentWidgetQuery, { id: argumentId }, credentials)
    expect(widget.data.argument.widgetOriginUrl).toBeNull()
    expect(widget.data.argument.geoip).toBeNull()
    expect(widget.extensions.warnings).toEqual(
      expect.arrayContaining([
        expect.objectContaining({ path: ['argument', 'geoip'] }),
        expect.objectContaining({ path: ['argument', 'widgetOriginUrl'] }),
      ]),
    )
    expect(widget.data.argument.votes.edges.length).toBeGreaterThan(0)
    expect(widget.data.argument.votes.edges.every(edge => edge.node.widgetOriginUrl === null)).toBe(true)
    expect(
      widget.extensions.warnings.some(
        warning => warning.path.includes('votes') && warning.path.includes('widgetOriginUrl'),
      ),
    ).toBe(true)

    for (const [query, id, key] of [
      [votesQuery, debateId, 'debate'],
      [argumentVotesQuery, argumentVoteId, 'argument'],
    ]) {
      const response = await rawInternalGraphql(query, { id }, credentials)
      const edges = response.data[key].votes.edges
      expect(edges.length).toBeGreaterThan(0)
      expect(edges.every(edge => edge.node === null)).toBe(true)
    }

    const details = await rawInternalGraphql(voteDetailsQuery, { id: debateId }, credentials)
    expect(details.data.debate.votes.edges.length).toBeGreaterThan(0)
    expect(details.data.debate.votes.edges.every(edge => edge.node.geoip === null)).toBe(true)
    details.data.debate.votes.edges.forEach((edge, index) => {
      expect(details.extensions.warnings).toEqual(
        expect.arrayContaining([
          expect.objectContaining({ path: ['debate', 'votes', 'edges', index, 'node', 'geoip'] }),
        ]),
      )
    })
    const anonymousVote = details.data.debate.votes.edges.find(
      edge => edge.node.id === toGlobalId('DebateAnonymousVote', 'debateAnonymousVoteAgainst2'),
    )
    expect(anonymousVote.node.widgetOriginUrl).toBeNull()
  })

  it('allows an administrator to read private participant data', async () => {
    const response = await graphql(argumentQuery, { id: argumentId }, 'internal_admin')
    expect(response.argument).toEqual({
      email: 'kevin94@hotmail.com',
      consentInternalCommunication: true,
      origin: 'INTERNAL',
    })
    const details = await graphql(voteDetailsQuery, { id: debateId }, 'internal_admin')
    const anonymousVote = details.debate.votes.edges.find(
      edge => edge.node.id === toGlobalId('DebateAnonymousVote', 'debateAnonymousVoteAgainst2'),
    )
    expect(anonymousVote.node.widgetOriginUrl).toBe('www.figaro.fr')
    const widget = await rawInternalGraphql(
      argumentWidgetQuery,
      { id: argumentId },
      { email: 'admin@test.com', password: 'admin' },
    )
    expect(widget.errors).toBeUndefined()
    expect(widget.extensions?.warnings || []).toEqual([])
    for (const [query, id, key] of [
      [votesQuery, debateId, 'debate'],
      [argumentVotesQuery, argumentVoteId, 'argument'],
    ]) {
      const result = await graphql(query, { id }, 'internal_admin')
      expect(result[key].votes.edges.length).toBeGreaterThan(0)
      expect(result[key].votes.edges.every(edge => typeof edge.node.origin === 'string')).toBe(true)
    }
  })
})
