import { getSectionTranslations } from './translations'

const locales = [{ code: 'FR_FR' }, { code: 'EN_GB' }] as const
const fields = { teaser: true, body: true, nbObjects: false }

/**
 * @jest-status compliant
 * @jest-reason Verifies the translation payload sent when editing a section.
 */
describe('getSectionTranslations', () => {
  it('omits a locale that was blank when the form opened and stayed blank', () => {
    const initial = { 'FR_FR-title': 'Introduction' }
    const edited = { 'FR_FR-title': 'Bienvenue', 'EN_GB-body': '<p><br></p>' }

    expect(getSectionTranslations(locales, fields, edited, initial)).toEqual([
      { locale: 'FR_FR', title: 'Bienvenue', teaser: '', body: '' },
    ])
  })

  it('ignores a paragraph Jodit added around unchanged text in another locale', () => {
    const initial = { 'FR_FR-title': 'Introduction', 'FR_FR-body': 'Thèmes & projets', 'EN_GB-title': 'Welcome' }
    const edited = { ...initial, 'FR_FR-body': '<p>Thèmes &amp; projets</p>', 'EN_GB-title': 'About this site' }

    expect(getSectionTranslations(locales, fields, edited, initial)).toEqual([
      { locale: 'EN_GB', title: 'About this site', teaser: '', body: '' },
    ])
  })

  it('sends an explicitly cleared locale so it can be removed', () => {
    const initial = { 'FR_FR-title': 'Bienvenue', 'EN_GB-title': 'Welcome' }
    const edited = { ...initial, 'EN_GB-title': '', 'EN_GB-body': '<p><br /></p>' }

    expect(getSectionTranslations(locales, fields, edited, initial)).toEqual([
      { locale: 'EN_GB', title: '', teaser: '', body: '' },
    ])
  })

  it('sends an edit limited to the body', () => {
    const initial = { 'FR_FR-title': 'Bienvenue', 'FR_FR-body': '<p>Texte</p>' }
    const edited = { ...initial, 'FR_FR-body': '<p><strong>Texte</strong></p>' }

    expect(getSectionTranslations(locales, fields, edited, initial)).toEqual([
      { locale: 'FR_FR', title: 'Bienvenue', teaser: '', body: '<p><strong>Texte</strong></p>' },
    ])
  })
})
