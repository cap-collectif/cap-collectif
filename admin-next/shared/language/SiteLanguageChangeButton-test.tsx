/* eslint-env jest */
import { render, screen } from '@testing-library/react'
import SiteLanguageChangeButton from './SiteLanguageChangeButton'
import MockProviders from 'tests/testUtils'

/**
 * @jest-status compliant
 * @jest-reason Checks the language name, its pronunciation locale and the missing-language fallback.
 */
describe('<SiteLanguageChangeButton />', () => {
  const props = {
    onChange: jest.fn(),
    defaultLanguage: 'fr-FR',
    languageList: [
      {
        translationKey: 'french',
        code: 'fr-FR',
      },
      {
        translationKey: 'english',
        code: 'en-GB',
      },
      {
        translationKey: 'deutsch',
        code: 'de-DE',
      },
    ],
  }
  it('displays the translated name when the current language has no native label', () => {
    const { asFragment } = render(
      <MockProviders>
        <SiteLanguageChangeButton {...props} />
      </MockProviders>,
    )
    expect(screen.getByRole('button').textContent).toBe('french')
    expect(screen.getByText('french').hasAttribute('lang')).toBe(false)
    expect(asFragment()).toMatchSnapshot()
  })

  it('marks a native language name with its own locale', () => {
    render(
      <MockProviders>
        <SiteLanguageChangeButton {...props} languageList={[{ ...props.languageList[0], label: 'Français' }]} />
      </MockProviders>,
    )

    expect(screen.getByText('Français').getAttribute('lang')).toBe('fr-FR')
  })

  it('hides the selector when the default language is unavailable', () => {
    const { asFragment } = render(
      <MockProviders>
        <SiteLanguageChangeButton {...props} defaultLanguage="Dothraki" />
      </MockProviders>,
    )
    expect(screen.queryByRole('button')).toBeNull()
    expect(asFragment()).toMatchSnapshot()
  })
})
