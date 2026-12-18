/* eslint-env jest */
import '../../../_setupESOnce'

const ProjectViewerAssignedProposalsQuery = /* GraphQL */ `
  query getProjectViewerAssignedProposals(
    $projectId: ID!
    $category: ID
    $district: ID
    $term: String
    $analysts: [ID!]
  ) {
    project: node(id: $projectId) {
      __typename
      id
      ... on Project {
        viewerAssignedProposals(category: $category, district: $district, term: $term, analysts: $analysts) {
          totalCount
          edges {
            node {
              id
              title
              body
              reference
              author {
                username
              }
              theme {
                id
              }
              category {
                id
                name
              }
              district {
                id
              }
            }
          }
        }
      }
    }
  }
`

describe('Internal|Project.viewerAssignedProposals', () => {
  /**
   * @jest-status compliant
   * @jest-reason Checks the intersection of real analyst assignments on the IDF project.
   */
  it('only returns proposals assigned to every selected analyst', async () => {
    const response = await graphql(
      ProjectViewerAssignedProposalsQuery,
      {
        projectId: toGlobalId('Project', 'projectIdf'),
        analysts: [toGlobalId('User', 'userTheo'), toGlobalId('User', 'userAgui')],
      },
      { email: 'maxime.pouessel@cap-collectif.com', password: 'toto' },
    )

    const { totalCount, edges } = response.project.viewerAssignedProposals
    expect(totalCount).toBe(1)
    expect(edges.map(({ node }) => node.id)).toEqual([toGlobalId('Proposal', 'proposalIdf1')])
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it("fetches viewer's assigned proposals by project, category (NONE)", async () => {
    await expect(
      graphql(
        ProjectViewerAssignedProposalsQuery,
        {
          projectId: 'UHJvamVjdDpwcm9qZWN0SWRm',
          category: 'NONE',
        },
        { email: 'maxime.pouessel@cap-collectif.com', password: 'toto' },
      ),
    ).resolves.toMatchSnapshot()
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it("fetches viewer's assigned proposals by project, category (pCategoryIdf2).", async () => {
    await expect(
      graphql(
        ProjectViewerAssignedProposalsQuery,
        {
          projectId: 'UHJvamVjdDpwcm9qZWN0SWRm',
          category: 'pCategoryIdf2',
        },
        { email: 'maxime.pouessel@cap-collectif.com', password: 'toto' },
      ),
    ).resolves.toMatchSnapshot()
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it("fetches viewer's assigned proposals by project, district (NONE).", async () => {
    await expect(
      graphql(
        ProjectViewerAssignedProposalsQuery,
        {
          projectId: 'UHJvamVjdDpwcm9qZWN0SWRm',
          district: 'NONE',
        },
        { email: 'maxime.pouessel@cap-collectif.com', password: 'toto' },
      ),
    ).resolves.toMatchSnapshot()
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it("fetches viewer's assigned proposals by project, district (districtIdf2).", async () => {
    await expect(
      graphql(
        ProjectViewerAssignedProposalsQuery,
        {
          projectId: 'UHJvamVjdDpwcm9qZWN0SWRm',
          district: 'RGlzdHJpY3Q6ZGlzdHJpY3RJZGYy',
        },
        { email: 'maxime.pouessel@cap-collectif.com', password: 'toto' },
      ),
    ).resolves.toMatchSnapshot()
  })

  /**
   * @jest-status compliant
   * @jest-reason Checks an explicit result or refusal from the real GraphQL read contract using stable
   * fixture data.
   */
  it("fetches viewer's assigned proposals by project, district (districtIdf2), category (NONE).", async () => {
    const response = await graphql(
      ProjectViewerAssignedProposalsQuery,
      {
        projectId: 'UHJvamVjdDpwcm9qZWN0SWRm',
        district: 'RGlzdHJpY3Q6ZGlzdHJpY3RJZGYy',
        category: 'NONE',
      },
      { email: 'maxime.pouessel@cap-collectif.com', password: 'toto' },
    )
    expect(response.project.viewerAssignedProposals.totalCount).toBe(0)
  })

  /**
   * @jest-status compliant
   * @jest-reason Checks an explicit result or refusal from the real GraphQL read contract using stable
   * fixture data.
   */
  it("fetches viewer's assigned proposals by project, district (NONE), category (pCategoryIdf2).", async () => {
    const response = await graphql(
      ProjectViewerAssignedProposalsQuery,
      {
        projectId: 'UHJvamVjdDpwcm9qZWN0SWRm',
        district: 'NONE',
        category: 'pCategoryIdf2',
      },
      { email: 'maxime.pouessel@cap-collectif.com', password: 'toto' },
    )
    expect(response.project.viewerAssignedProposals.totalCount).toBe(0)
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it("fetches viewer's assigned proposals by project, theme (NONE).", async () => {
    await expect(
      graphql(
        ProjectViewerAssignedProposalsQuery,
        {
          projectId: 'UHJvamVjdDpwcm9qZWN0SWRm',
          theme: 'NONE',
        },
        { email: 'maxime.pouessel@cap-collectif.com', password: 'toto' },
      ),
    ).resolves.toMatchSnapshot()
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it("fetches viewer's assigned proposals by project that match search term.", async () => {
    await expect(
      graphql(
        ProjectViewerAssignedProposalsQuery,
        {
          projectId: 'UHJvamVjdDpwcm9qZWN0SWRm',
          term: 'association',
        },
        { email: 'theo@cap-collectif.com', password: 'toto' },
      ),
    ).resolves.toMatchSnapshot()
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it("fetches viewer's assigned proposals by project that match search term and district.", async () => {
    await expect(
      graphql(
        ProjectViewerAssignedProposalsQuery,
        {
          projectId: 'UHJvamVjdDpwcm9qZWN0SWRm',
          term: 'cantine',
          district: 'RGlzdHJpY3Q6ZGlzdHJpY3RJZGYy',
        },
        { email: 'theo@cap-collectif.com', password: 'toto' },
      ),
    ).resolves.toMatchSnapshot()
  })
})
