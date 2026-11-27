/* eslint-env jest */
import '../../../_setupDB'

const GlobalSettingsQuery = /* GraphQL */ `
  query {
    globalSettings {
      id
      keyname
      value
      isEnabled
      translations {
        locale
        value
      }
    }
  }
`

const EmbedJsQuery = /* GraphQL */ `
  query {
    siteParameter(keyname: "global.site.embed_js") {
      id
    }
  }
`

const UpdateGlobalSettingsMutation = /* GraphQL */ `
  mutation ($input: UpdateGlobalSettingsInput!) {
    updateGlobalSettings(input: $input) {
      errorCode
      siteParameters {
        keyname
        value
        isEnabled
      }
    }
  }
`

const getGlobalSettings = async () => {
  const { globalSettings } = await graphql(GlobalSettingsQuery, {}, 'internal_admin')
  return Object.fromEntries(globalSettings.map(setting => [setting.keyname, setting]))
}

const updateGlobalSettings = (settings, user = 'internal_admin') =>
  graphql(UpdateGlobalSettingsMutation, { input: { settings } }, user)

const getFrenchValue = setting => setting.translations.find(translation => translation.locale === 'fr-FR')?.value

/**
 * @jest-status compliant
 * @jest-reason Checks the payload, the errorCode and the persisted values read back from the real GraphQL API.
 */
describe('Internal|updateGlobalSettings', () => {
  it('lists the global settings, except the custom code edited on its own page', async () => {
    const settings = await getGlobalSettings()

    expect(Object.keys(settings)).toEqual(
      expect.arrayContaining(['global.site.fullname', 'global.timezone', 'admin.analytics.hotjarid']),
    )
    expect(settings['global.site.embed_js']).toBeUndefined()
  })

  it('saves several settings at once as admin', async () => {
    const before = await getGlobalSettings()

    const response = await updateGlobalSettings([
      {
        id: before['global.site.fullname'].id,
        isEnabled: true,
        translations: [{ locale: 'FR_FR', value: 'Nouveau titre' }],
      },
      {
        id: before['global.timezone'].id,
        isEnabled: false,
        translations: [{ locale: 'FR_FR', value: 'Africa/Abidjan (GMT+00:00)' }],
      },
    ])

    expect(response.updateGlobalSettings.errorCode).toBeNull()
    const after = await getGlobalSettings()
    expect(getFrenchValue(after['global.site.fullname'])).toBe('Nouveau titre')
    expect(after['global.timezone']).toMatchObject({ value: 'Africa/Abidjan (GMT+00:00)', isEnabled: false })
  })

  it('saves nothing when one of the values is invalid', async () => {
    const before = await getGlobalSettings()

    const response = await updateGlobalSettings([
      {
        id: before['global.site.fullname'].id,
        isEnabled: true,
        translations: [{ locale: 'FR_FR', value: 'Titre non enregistré' }],
      },
      {
        id: before['global.timezone'].id,
        isEnabled: true,
        translations: [{ locale: 'FR_FR', value: 'Not/A_Timezone' }],
      },
    ])

    expect(response.updateGlobalSettings).toEqual({ errorCode: 'GLOBAL_PARAMETER_INVALID_VALUE', siteParameters: null })
    const after = await getGlobalSettings()
    expect(getFrenchValue(after['global.site.fullname'])).toBe(getFrenchValue(before['global.site.fullname']))
    expect(after['global.timezone'].value).toBe(before['global.timezone'].value)
  })

  it('rejects duplicate setting IDs without applying any update', async () => {
    const before = await getGlobalSettings()
    const title = before['global.site.fullname']
    const timezone = before['global.timezone']

    const response = await updateGlobalSettings([
      { id: timezone.id, isEnabled: !timezone.isEnabled, translations: [] },
      { id: title.id, isEnabled: !title.isEnabled, translations: [{ locale: 'FR_FR', value: 'Premier titre' }] },
      { id: title.id, isEnabled: !title.isEnabled, translations: [{ locale: 'FR_FR', value: 'Deuxième titre' }] },
    ])

    expect(response.updateGlobalSettings).toEqual({ errorCode: 'GLOBAL_PARAMETER_INVALID_VALUE', siteParameters: null })
    const after = await getGlobalSettings()
    expect(after['global.site.fullname']).toEqual(title)
    expect(after['global.timezone']).toEqual(timezone)
  })

  it('refuses the custom code setting, which is versioned on the custom code page', async () => {
    const { siteParameter } = await graphql(EmbedJsQuery, {}, 'internal_admin')

    const response = await updateGlobalSettings([
      { id: siteParameter.id, isEnabled: true, translations: [{ locale: 'FR_FR', value: '<script></script>' }] },
    ])

    expect(response.updateGlobalSettings.errorCode).toBe('GLOBAL_PARAMETER_NOT_FOUND')
  })

  it('denies the mutation to a project admin', async () => {
    const before = await getGlobalSettings()

    await expect(
      updateGlobalSettings(
        [
          {
            id: before['global.site.fullname'].id,
            isEnabled: true,
            translations: [{ locale: 'FR_FR', value: 'Titre' }],
          },
        ],
        'internal_project_admin',
      ),
    ).rejects.toThrowError('Access denied to this field.')
  })
})
