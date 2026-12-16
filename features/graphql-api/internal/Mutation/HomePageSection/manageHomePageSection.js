/* eslint-env jest */
import '../../../_setupDB'

const SectionFields = /* GraphQL */ `
  fragment SectionFields on HomePageSection {
    id
    type
    position
    enabled
    nbObjects
    metricsToDisplayBasics
    metricsToDisplayEvents
    metricsToDisplayProjects
    step {
      id
    }
    translations {
      locale
      title
      teaser
      body
    }
  }
`

const HomePageSectionsQuery = /* GraphQL */ `
  query ($search: String, $first: Int) {
    homePageSections(enabled: null, search: $search, first: $first) {
      totalCount
      edges {
        node {
          ...SectionFields
        }
      }
    }
  }
  ${SectionFields}
`

const CreateHomePageSectionMutation = /* GraphQL */ `
  mutation ($input: CreateHomePageSectionInput!) {
    createHomePageSection(input: $input) {
      errorCode
      homePageSection {
        ...SectionFields
      }
    }
  }
  ${SectionFields}
`

const UpdateHomePageSectionMutation = /* GraphQL */ `
  mutation ($input: UpdateHomePageSectionInput!) {
    updateHomePageSection(input: $input) {
      errorCode
      homePageSection {
        ...SectionFields
      }
    }
  }
  ${SectionFields}
`

const DeleteHomePageSectionMutation = /* GraphQL */ `
  mutation ($input: DeleteHomePageSectionInput!) {
    deleteHomePageSection(input: $input) {
      errorCode
      deletedHomePageSectionId
    }
  }
`

const MoveHomePageSectionMutation = /* GraphQL */ `
  mutation ($input: MoveHomePageSectionInput!) {
    moveHomePageSection(input: $input) {
      errorCode
      homePageSection {
        id
      }
    }
  }
`

const getSections = (variables = {}) =>
  graphql(HomePageSectionsQuery, { first: 50, ...variables }, 'internal_admin').then(data =>
    data.homePageSections.edges.map(edge => edge.node),
  )

const getSection = id => getSections().then(sections => sections.find(section => section.id === id))

const getTranslation = (section, locale) => section.translations.find(translation => translation.locale === locale)

/**
 * @jest-status compliant
 * @jest-reason Exercises the internal GraphQL API as a given viewer and re-reads persisted effects through the API.
 */
describe('Internal|manageHomePageSection', () => {
  it('creates a custom section and finds it by its title, even unpublished', async () => {
    const { createHomePageSection } = await graphql(
      CreateHomePageSectionMutation,
      {
        input: {
          translations: [
            { locale: 'FR_FR', title: ' Nouvelle section ', teaser: 'Un sous-titre', body: '<p>Un contenu</p>' },
            { locale: 'EN_GB', title: '', teaser: '', body: '' },
          ],
          position: 20,
          enabled: false,
        },
      },
      'internal_admin',
    )

    expect(createHomePageSection.errorCode).toBeNull()
    const [created] = await getSections({ search: 'nouvelle SECTION' })
    expect(created).toMatchObject({
      id: createHomePageSection.homePageSection.id,
      type: 'custom',
      position: 20,
      enabled: false,
    })
    // A blank translation outside the default locale is not created
    expect(created.translations).toEqual([
      { locale: 'FR_FR', title: 'Nouvelle section', teaser: 'Un sous-titre', body: '<p>Un contenu</p>' },
    ])
  })

  it('requires a title in the platform default locale', async () => {
    const { createHomePageSection } = await graphql(
      CreateHomePageSectionMutation,
      { input: { translations: [{ locale: 'EN_GB', title: 'English only' }], position: 1, enabled: true } },
      'internal_admin',
    )

    expect(createHomePageSection).toEqual({ errorCode: 'TITLE_REQUIRED', homePageSection: null })
  })

  it('rejects a title longer than its column', async () => {
    const { createHomePageSection } = await graphql(
      CreateHomePageSectionMutation,
      { input: { translations: [{ locale: 'FR_FR', title: 'a'.repeat(101) }], position: 1, enabled: true } },
      'internal_admin',
    )

    expect(createHomePageSection).toEqual({ errorCode: 'VALUE_TOO_LONG', homePageSection: null })
  })

  it('updates a section, keeps the locales that were not sent and removes a blank one', async () => {
    const { updateHomePageSection } = await graphql(
      UpdateHomePageSectionMutation,
      {
        input: {
          id: 'sectionIntro',
          translations: [{ locale: 'FR_FR', title: 'Bienvenue', teaser: '', body: '<p>Nouveau contenu</p>' }],
          position: 30,
          enabled: false,
        },
      },
      'internal_admin',
    )

    expect(updateHomePageSection.errorCode).toBeNull()
    const updated = await getSection('sectionIntro')
    expect(updated).toMatchObject({ position: 30, enabled: false })
    expect(getTranslation(updated, 'FR_FR')).toEqual({
      locale: 'FR_FR',
      title: 'Bienvenue',
      teaser: null,
      body: '<p>Nouveau contenu</p>',
    })
    expect(getTranslation(updated, 'EN_GB')).toMatchObject({ title: 'Introduction', teaser: 'Intro teaser' })

    const { updateHomePageSection: englishUpdate } = await graphql(
      UpdateHomePageSectionMutation,
      {
        input: {
          id: 'sectionIntro',
          translations: [{ locale: 'EN_GB', title: 'Welcome' }],
          position: 30,
          enabled: false,
        },
      },
      'internal_admin',
    )
    expect(englishUpdate.errorCode).toBeNull()
    const afterEnglishUpdate = await getSection('sectionIntro')
    expect(getTranslation(afterEnglishUpdate, 'FR_FR')).toEqual(getTranslation(updated, 'FR_FR'))
    expect(getTranslation(afterEnglishUpdate, 'EN_GB')).toMatchObject({ title: 'Welcome' })

    const { updateHomePageSection: englishRemoval } = await graphql(
      UpdateHomePageSectionMutation,
      {
        input: {
          id: 'sectionIntro',
          translations: [{ locale: 'EN_GB', title: ' ', teaser: '', body: '' }],
          position: 30,
          enabled: false,
        },
      },
      'internal_admin',
    )
    expect(englishRemoval.errorCode).toBeNull()
    expect(getTranslation(await getSection('sectionIntro'), 'EN_GB')).toBeUndefined()
  })

  it('keeps translations on a position-only update and rejects clearing the default title', async () => {
    const before = await getSection('sectionIntro')
    const input = { id: 'sectionIntro', position: 30, enabled: before.enabled }
    const result = await graphql(
      UpdateHomePageSectionMutation,
      { input: { ...input, translations: [] } },
      'internal_admin',
    )
    expect(result.updateHomePageSection.errorCode).toBeNull()
    expect(await getSection('sectionIntro')).toMatchObject({
      position: 30,
      translations: expect.arrayContaining(before.translations),
    })

    const invalid = await graphql(
      UpdateHomePageSectionMutation,
      { input: { ...input, translations: [{ locale: 'FR_FR', title: ' ' }] } },
      'internal_admin',
    )
    expect(invalid.updateHomePageSection).toEqual({ errorCode: 'TITLE_REQUIRED', homePageSection: null })
    expect(getTranslation(await getSection('sectionIntro'), 'FR_FR')).toEqual(getTranslation(before, 'FR_FR'))
  })

  it('only updates the fields displayed for the section type', async () => {
    const { updateHomePageSection } = await graphql(
      UpdateHomePageSectionMutation,
      {
        input: {
          id: 'sectionVideos',
          translations: [{ locale: 'FR_FR', title: 'Vidéos', teaser: 'Nos vidéos', body: '<p>Ignoré</p>' }],
          position: 3,
          enabled: true,
          nbObjects: 6,
          metricsToDisplayBasics: true,
        },
      },
      'internal_admin',
    )

    expect(updateHomePageSection.errorCode).toBeNull()
    const updated = await getSection('sectionVideos')
    expect(updated).toMatchObject({ nbObjects: 6, metricsToDisplayBasics: false })
    expect(getTranslation(updated, 'FR_FR')).toMatchObject({ teaser: 'Nos vidéos', body: null })
  })

  it('requires a collect step for a proposals section', async () => {
    const input = {
      id: 'sectionProposals',
      translations: [{ locale: 'FR_FR', title: 'Propositions' }],
      position: 11,
      enabled: true,
      nbObjects: 4,
    }

    const { updateHomePageSection } = await graphql(UpdateHomePageSectionMutation, { input }, 'internal_admin')
    expect(updateHomePageSection).toEqual({ errorCode: 'STEP_REQUIRED', homePageSection: null })

    const step = toGlobalId('CollectStep', 'collectQuestionVoteAvecClassement')
    const response = await graphql(UpdateHomePageSectionMutation, { input: { ...input, step } }, 'internal_admin')
    expect(response.updateHomePageSection.errorCode).toBeNull()
    expect(await getSection('sectionProposals')).toMatchObject({ nbObjects: 4, step: { id: step } })
  })

  it('updates the metrics of a metrics section and keeps the ones that were not sent', async () => {
    const { updateHomePageSection } = await graphql(
      UpdateHomePageSectionMutation,
      {
        input: {
          id: 'sectionMetrics',
          translations: [{ locale: 'FR_FR', title: 'Chiffres-clés' }],
          position: 11,
          enabled: true,
          metricsToDisplayBasics: true,
          metricsToDisplayProjects: true,
        },
      },
      'internal_admin',
    )

    expect(updateHomePageSection.errorCode).toBeNull()
    expect(await getSection('sectionMetrics')).toMatchObject({
      enabled: true,
      metricsToDisplayBasics: true,
      metricsToDisplayEvents: false,
      metricsToDisplayProjects: true,
    })
  })

  it.each(['sectionCarrousel', 'sectionProjects'])('refuses to update %s through the generic mutation', async id => {
    const before = await getSection(id)

    const { updateHomePageSection } = await graphql(
      UpdateHomePageSectionMutation,
      {
        input: {
          id,
          translations: [{ locale: 'FR_FR', title: 'New section title' }],
          position: before.position,
          enabled: before.enabled,
          nbObjects: 10,
        },
      },
      'internal_admin',
    )

    expect(updateHomePageSection).toEqual({ errorCode: 'NOT_EDITABLE', homePageSection: null })
    await expect(getSection(id)).resolves.toMatchObject({ nbObjects: before.nbObjects })
  })

  it('lists a section when at least one of its associated feature flags is enabled', async () => {
    await runSql("UPDATE section SET associated_features = 'themes,blog' WHERE id = 'sectionThemes'")

    await global.resetFeatureFlags({ themes: false, blog: true })
    await expect(getSection('sectionThemes')).resolves.toMatchObject({ id: 'sectionThemes' })

    await global.resetFeatureFlags({ themes: false, blog: false })
    await expect(getSection('sectionThemes')).resolves.toBeUndefined()
  })

  it('deletes a custom section only', async () => {
    const { deleteHomePageSection } = await graphql(
      DeleteHomePageSectionMutation,
      { input: { id: 'sectionCustomDisabled' } },
      'internal_admin',
    )
    expect(deleteHomePageSection).toEqual({ errorCode: null, deletedHomePageSectionId: 'sectionCustomDisabled' })
    await expect(getSection('sectionCustomDisabled')).resolves.toBeUndefined()

    const response = await graphql(DeleteHomePageSectionMutation, { input: { id: 'sectionIntro' } }, 'internal_admin')
    expect(response.deleteHomePageSection).toEqual({ errorCode: 'NOT_DELETABLE', deletedHomePageSectionId: null })
    await expect(getSection('sectionIntro')).resolves.toBeDefined()
  })

  it('swaps a section with its neighbour and renumbers the sections', async () => {
    const { moveHomePageSection } = await graphql(
      MoveHomePageSectionMutation,
      { input: { id: 'sectionVideos', direction: 'UP' } },
      'internal_admin',
    )
    expect(moveHomePageSection).toEqual({ errorCode: null, homePageSection: { id: 'sectionVideos' } })

    const sections = await getSections({ first: 3 })
    expect(sections.map(({ id, position }) => ({ id, position }))).toEqual([
      { id: 'sectionVideos', position: 0 },
      { id: 'sectionIntro', position: 1 },
      { id: 'sectionProjects', position: 2 },
    ])

    const response = await graphql(
      MoveHomePageSectionMutation,
      { input: { id: 'sectionVideos', direction: 'UP' } },
      'internal_admin',
    )
    expect(response.moveHomePageSection).toEqual({ errorCode: 'CANNOT_MOVE', homePageSection: null })
  })

  it('denies the sections to a regular user', async () => {
    await expect(graphql(HomePageSectionsQuery, { first: 1 }, 'internal_user')).rejects.toThrowError(
      'Access denied to this field.',
    )
    await expect(
      graphql(DeleteHomePageSectionMutation, { input: { id: 'sectionCustomDisabled' } }, 'internal_user'),
    ).rejects.toThrowError('Access denied to this field.')
    await expect(getSection('sectionCustomDisabled')).resolves.toBeDefined()
  })
})
