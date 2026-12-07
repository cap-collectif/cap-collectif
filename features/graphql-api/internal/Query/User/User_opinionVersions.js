/* eslint-env jest */
const UserVersionsQuery = /* GraphQL */ `
  query UserVersionsQuery($id: ID!, $count: Int!, $cursor: String) {
    node(id: $id) {
      ... on User {
        opinionVersions(first: $count, after: $cursor) {
          pageInfo {
            hasNextPage
            endCursor
          }
          edges {
            cursor
            node {
              id
              createdAt
              project {
                visibility
              }
            }
          }
          totalCount
        }
      }
    }
  }
`

/**
 * @jest-status non-compliant
 * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
 */
describe('User.opinionVersions connection', () => {
  it("fetches a user's opinionVersions when authenticated.", async () => {
    for (const id of ['VXNlcjp1c2VyQWRtaW4', 'VXNlcjp1c2VyQWRtaW4', 'VXNlcjp1c2VyMg']) {
      await expect(
        graphql(
          UserVersionsQuery,
          {
            id: id,
            count: 5,
          },
          'internal_admin',
        ),
      ).resolves.toMatchSnapshot(id)
    }
  })

  it("fetches a user's public versions.", async () => {
    for (const id of ['VXNlcjp1c2VyQWRtaW4', 'VXNlcjp1c2VyMg']) {
      await expect(
        graphql(
          UserVersionsQuery,
          {
            id: id,
            count: 5,
          },
          'internal',
        ),
      ).resolves.toMatchSnapshot(id)
    }
  })
})
