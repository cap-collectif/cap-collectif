import { createIntl } from 'react-intl'
import { formatRequirementMessage } from './requirementsMessages'

/**
 * @jest-status compliant
 * @jest-reason Checks translated labels and missing-catalog fallbacks through the formatter's public API.
 */
describe('formatRequirementMessage', () => {
  it.each([
    ['fr-FR', 'global.requirements.first-names', 'Prénoms'],
    ['fr-FR', 'global.requirements.family-name', 'Nom de famille'],
    ['en-GB', 'global.requirements.first-names', 'First names'],
    ['en-GB', 'global.requirements.family-name', 'Family name'],
  ])('provides a fallback for %s / %s', (locale, id, expected) => {
    const intl = createIntl({ locale, messages: {}, onError: () => {} })
    expect(formatRequirementMessage(intl, id)).toBe(expected)
  })

  it.each([
    ['fr-FR', 1, 'Cochez la case obligatoire pour continuer.'],
    ['fr-FR', 2, 'Cochez les cases obligatoires pour continuer.'],
    ['en-GB', 1, 'Check the required box to continue.'],
    ['en-GB', 2, 'Check the required boxes to continue.'],
  ])('formats required checkbox instructions for %s with %s required boxes', (locale, num, expected) => {
    const intl = createIntl({ locale, messages: {}, onError: () => {} })
    expect(formatRequirementMessage(intl, 'check-the-checkboxes', { num })).toBe(expected)
  })

  it('uses catalog translations for existing requirement labels', () => {
    const intl = createIntl({ locale: 'fr-FR', messages: { 'filter.label_phone': 'Téléphone' } })
    expect(formatRequirementMessage(intl, 'filter.label_phone')).toBe('Téléphone')
  })
})
