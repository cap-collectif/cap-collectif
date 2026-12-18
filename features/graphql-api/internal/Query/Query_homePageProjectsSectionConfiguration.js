/* eslint-env jest */

const HomePageProjectsSectionTranslationsQuery = /* GraphQL */ `
  query HomePageProjectsSectionTranslationsQuery {
    homePageProjectsSectionConfiguration {
      translations {
        locale
        title
        teaser
      }
    }
  }
`

/**
 * @jest-status compliant
 * @jest-reason Checks an explicit result or refusal from the real GraphQL read contract using stable
 * fixture data.
 */
describe('Internal|Query.homePageProjectsSectionConfiguration.translations', () => {
  it('exposes the translations of every locale to an admin', async () => {
    const response = await graphql(HomePageProjectsSectionTranslationsQuery, {}, 'internal_admin')

    expect(response.homePageProjectsSectionConfiguration.translations).toHaveLength(2)
    expect(response.homePageProjectsSectionConfiguration.translations).toEqual(
      expect.arrayContaining([
        {
          locale: 'FR_FR',
          title: 'Projets participatifs',
          teaser: 'Maître corbeau, sur un arbre perché, | Tenait en son bec un fromage.',
        },
        {
          locale: 'EN_GB',
          title: 'Participative projects',
          teaser: 'Mister corbeau, in an arbre perché, | Tenait en his bec a fromage.',
        },
      ]),
    )
  })

  it('refuses the translations to a project admin', async () => {
    await expect(graphql(HomePageProjectsSectionTranslationsQuery, {}, 'internal_project_admin')).rejects.toThrowError(
      'Access denied to this field.',
    )
  })

  it('refuses the translations to an anonymous viewer', async () => {
    await expect(graphql(HomePageProjectsSectionTranslationsQuery, {}, 'internal')).rejects.toThrowError(
      'Access denied to this field.',
    )
  })
})
