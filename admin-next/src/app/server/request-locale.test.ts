import { Locale } from 'types'
import { resolveRequestLocale } from './request-locale'

jest.mock('react', () => ({ ...jest.requireActual('react'), cache: fn => fn }))

/**
 * @jest-status reference
 * @jest-reason Checks header and cookie precedence and invalid-locale handling with isolated inputs and
 * explicit results.
 */
describe('resolveRequestLocale', () => {
  it('prefers locale from header over cookie', () => {
    expect(resolveRequestLocale(Locale.enGB, Locale.frFR)).toBe(Locale.enGB)
  })

  it('uses cookie locale when header locale is not supported', () => {
    expect(resolveRequestLocale('jp-JP', Locale.deDE)).toBe(Locale.deDE)
  })

  it('leaves the locale unspecified when header and cookie are invalid', () => {
    expect(resolveRequestLocale('jp-JP', 'it-IT')).toBeUndefined()
  })
})
