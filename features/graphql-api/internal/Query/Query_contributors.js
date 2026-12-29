//* eslint-env jest */
// This query does NOT need setupES because ContributorsResolver uses SQL and not ES

const ContributorsQuery = /* GraphQL */ `
  query ContributorsQuery($search: ContributorSearchInput, $roles: [ContributorsRole]!, $order: ContributorOrder) {
    contributors(search: $search, roles: $roles, orderBy: $order) {
      totalCount
      edges {
        node {
          id
          email
          ... on User {
            roles
          }
        }
      }
    }
  }
`

const MemberQuery = /* GraphQL */ `
  query MemberQuery($roles: [ContributorsRole]!, $search: ContributorSearchInput, $first: Int!, $after: String) {
    contributors(roles: $roles, search: $search, first: $first, after: $after) {
      totalCount
      edges {
        node {
          id
        }
      }
      pageInfo {
        hasNextPage
        endCursor
      }
    }
  }
`

/**
 * @jest-status compliant
 * @jest-reason Checks contributor identities, counts and pagination against the internal API.
 */
describe('Internal|Query contributors by organization membership (QA-012)', () => {
  // OrganizationMember fixtures link userMultipleOrganizations to both organizations and userMickael to one.
  it.each([
    ['internal', ['ORGANIZATION'], 'userMultipleOrganizations'],
    ['internal_admin', ['ORGANIZATION'], 'userMultipleOrganizations'],
    ['internal', ['ROLE_USER', 'ORGANIZATION'], 'userMultipleOrganizations'],
    ['internal', ['ORGANIZATION'], 'userMickael'],
  ])('counts one identity for %s searching %j by id %s', async (client, roles, term) => {
    const search = { fields: ['id'], term }
    const { contributors } = await graphql(MemberQuery, { roles, search, first: 4 }, client)

    expect(contributors.edges).toEqual([{ node: { id: global.toGlobalId('User', term) } }])
    expect(contributors.totalCount).toBe(1)
    expect(contributors.pageInfo.hasNextPage).toBe(false)
  })

  it('still excludes organization members when only ROLE_USER is requested', async () => {
    const search = { fields: ['id'], term: 'userMultipleOrganizations' }
    const { contributors } = await graphql(MemberQuery, { roles: ['ROLE_USER'], search, first: 4 }, 'internal')

    expect(contributors.edges).toEqual([])
    expect(contributors.totalCount).toBe(0)
    expect(contributors.pageInfo.hasNextPage).toBe(false)
  })

  it.each([
    [['ORGANIZATION'], null, 3],
    // The same prefix also matches non-members such as userMaximeQA.
    [['ROLE_USER', 'ORGANIZATION'], { fields: ['id'], term: 'userM' }, 1],
  ])('returns each contributor once across pages for %j', async (roles, search, first) => {
    const { contributors } = await graphql(MemberQuery, { roles, search, first: 100 }, 'internal')
    const ids = contributors.edges.map(edge => edge.node.id)
    expect(contributors.pageInfo.hasNextPage).toBe(false)
    expect(ids).toContain(global.toGlobalId('User', 'userMultipleOrganizations'))
    expect(new Set(ids).size).toBe(ids.length)
    expect(contributors.totalCount).toBe(ids.length)

    expect(ids.length).toBeGreaterThan(first)
    let after = null
    for (let offset = 0; offset < ids.length; offset += first) {
      const { contributors: page } = await graphql(MemberQuery, { roles, search, first, after }, 'internal')
      expect(page.edges.map(edge => edge.node.id)).toEqual(ids.slice(offset, offset + first))
      expect(page.totalCount).toBe(ids.length)
      expect(page.pageInfo.hasNextPage).toBe(offset + first < ids.length)
      after = page.pageInfo.endCursor
    }
  })
})

/**
 * @jest-status non-compliant
 * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
 */
describe('Internal|Query contributors', () => {
  it('fetches contributors with role admin', async () => {
    const variables = { roles: ['ROLE_ADMIN'] }
    await expect(graphql(ContributorsQuery, variables, 'internal_admin')).resolves.toMatchSnapshot()
  })

  it('fetches contributors with role super admin', async () => {
    const variables = { roles: ['ROLE_SUPER_ADMIN'] }
    await expect(graphql(ContributorsQuery, variables, 'internal_admin')).resolves.toMatchSnapshot()
  })

  it('fetches contributors with role organization', async () => {
    const variables = { roles: ['ORGANIZATION'] }
    await expect(graphql(ContributorsQuery, variables, 'internal_admin')).resolves.toMatchSnapshot()
  })

  it('fetches contributors with role user', async () => {
    const variables = { roles: ['ROLE_USER'] }
    await expect(graphql(ContributorsQuery, variables, 'internal_admin')).resolves.toMatchSnapshot()
  })

  it('fetches contributors with role super admin and contributors with role admin', async () => {
    const variables = { roles: ['ROLE_SUPER_ADMIN', 'ROLE_ADMIN'] }
    await expect(graphql(ContributorsQuery, variables, 'internal_admin')).resolves.toMatchSnapshot()
  })

  it('fetches contributors with role super admin and contributors with role organization', async () => {
    const variables = { roles: ['ROLE_SUPER_ADMIN', 'ORGANIZATION'] }
    await expect(graphql(ContributorsQuery, variables, 'internal_admin')).resolves.toMatchSnapshot()
  })

  it('fetches contributors with role super admin and contributors with role user', async () => {
    const variables = { roles: ['ROLE_SUPER_ADMIN', 'ROLE_USER'] }
    await expect(graphql(ContributorsQuery, variables, 'internal_admin')).resolves.toMatchSnapshot()
  })

  it('fetches contributors with role admin and contributors with role organization', async () => {
    const variables = { roles: ['ROLE_ADMIN', 'ORGANIZATION'] }
    await expect(graphql(ContributorsQuery, variables, 'internal_admin')).resolves.toMatchSnapshot()
  })

  it('fetches contributors with role admin and contributors with role user', async () => {
    const variables = { roles: ['ROLE_ADMIN', 'ROLE_USER'] }
    await expect(graphql(ContributorsQuery, variables, 'internal_admin')).resolves.toMatchSnapshot()
  })

  it('fetches contributors with role organization and contributors with role user', async () => {
    const variables = { roles: ['ORGANIZATION', 'ROLE_USER'] }
    await expect(graphql(ContributorsQuery, variables, 'internal_admin')).resolves.toMatchSnapshot()
  })

  it('fetches contributors with role super admin, contributors with role admin and contributors with role organization', async () => {
    const variables = { roles: ['ROLE_SUPER_ADMIN', 'ROLE_ADMIN', 'ORGANIZATION'] }
    await expect(graphql(ContributorsQuery, variables, 'internal_admin')).resolves.toMatchSnapshot()
  })

  it('fetches contributors with role super admin, contributors with role admin and contributors with role user', async () => {
    const variables = { roles: ['ROLE_SUPER_ADMIN', 'ROLE_ADMIN', 'ROLE_USER'] }
    await expect(graphql(ContributorsQuery, variables, 'internal_admin')).resolves.toMatchSnapshot()
  })

  it('fetches contributors with role super admin, contributors with role organization and contributors with role user', async () => {
    const variables = { roles: ['ROLE_SUPER_ADMIN', 'ORGANIZATION', 'ROLE_USER'] }
    await expect(graphql(ContributorsQuery, variables, 'internal_admin')).resolves.toMatchSnapshot()
  })

  it('fetches contributors with role admin, contributors with role organization and contributors with role user', async () => {
    const variables = { roles: ['ROLE_ADMIN', 'ORGANIZATION', 'ROLE_USER'] }
    await expect(graphql(ContributorsQuery, variables, 'internal_admin')).resolves.toMatchSnapshot()
  })

  it('fetches contributors with all roles', async () => {
    const variables = { roles: ['ROLE_SUPER_ADMIN', 'ROLE_ADMIN', 'ORGANIZATION', 'ROLE_USER'] }
    await expect(graphql(ContributorsQuery, variables, 'internal_admin')).resolves.toMatchSnapshot()
  })

  it('fetches one contributor on all roles', async () => {
    const variables = {
      roles: ['ROLE_SUPER_ADMIN', 'ROLE_ADMIN', 'ORGANIZATION', 'ROLE_USER'],
      search: { fields: ['id', 'email', 'username'], term: 'lbrunet' },
    }
    await expect(graphql(ContributorsQuery, variables, 'internal_admin')).resolves.toMatchSnapshot()
  })
})
