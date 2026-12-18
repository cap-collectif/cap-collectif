import type { IntlShape } from 'react-intl'
import { getProjectsSectionSchema } from './schema'
import { ProjectsSectionFormValues, TEASER_MAX_LENGTH } from './utils'

const intl = { formatMessage: ({ id }: { id: string }) => id } as IntlShape
const locales = [{ code: 'FR_FR' }, { code: 'EN_GB' }] as const

// The English subtitle was saved before the limit
const savedValues: ProjectsSectionFormValues = {
  position: 1,
  displayMode: { labels: ['MOST_RECENT'] },
  nbObjects: 3,
  enabled: true,
  projects: [],
  'FR_FR-title': 'Projets',
  'FR_FR-teaser': '',
  'EN_GB-title': 'Projects',
  'EN_GB-teaser': 'a'.repeat(TEASER_MAX_LENGTH + 1),
}

const validate = (values: ProjectsSectionFormValues) =>
  getProjectsSectionSchema(intl, locales, 'FR_FR', { current: savedValues }).validate(values, { abortEarly: false })

/**
 * @jest-status compliant
 * @jest-reason Checks that the translation rules only apply to the locales sent by the save.
 */
describe('getProjectsSectionSchema', () => {
  it('accepts a change limited to the position while an unchanged translation breaks a rule', async () => {
    await expect(validate({ ...savedValues, position: 2 })).resolves.toMatchObject({ position: 2 })
  })

  it('rejects a subtitle over the limit in a locale whose translation is changed', async () => {
    await expect(validate({ ...savedValues, 'EN_GB-title': 'Our projects' })).rejects.toMatchObject({
      inner: [{ path: 'EN_GB-teaser', message: 'characters-maximum' }],
    })
  })

  it('requires the title of the default locale once it is changed', async () => {
    await expect(validate({ ...savedValues, 'FR_FR-title': ' ' })).rejects.toMatchObject({
      inner: [{ path: 'FR_FR-title', message: 'global.required' }],
    })
  })

  it('requires the title of another locale once its subtitle is filled', async () => {
    const values = { ...savedValues, 'EN_GB-title': '', 'EN_GB-teaser': 'Our latest projects' }

    await expect(
      getProjectsSectionSchema(intl, locales, 'FR_FR', {
        current: { ...savedValues, 'EN_GB-title': '', 'EN_GB-teaser': '' },
      }).validate(values, { abortEarly: false }),
    ).rejects.toMatchObject({ inner: [{ path: 'EN_GB-title', message: 'global.required' }] })
  })
})
