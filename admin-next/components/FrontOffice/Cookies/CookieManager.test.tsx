import { CapUIProvider } from '@cap-collectif/ui'
import { ADS_COOKIE, ANALYTICS_COOKIE, FULL_CONSENT_COOKIE } from '@shared/utils/cookies'
import { fireEvent, render, screen } from '@testing-library/react'
import { IntlProvider } from 'react-intl'
import CookieManager, { CookieConsentScriptProvider } from './CookieManager'

const { renderToString } = jest.requireActual<typeof import('react-dom/server')>('react-dom/server.node')

const view = (
  <CapUIProvider>
    <IntlProvider
      locale="en"
      messages={{
        'cookies-text': 'Cookie choices',
        'setup-cookies': 'Set up cookies',
        'decline-optional-cookies': 'Decline optional cookies',
        'accept-everything': 'Accept everything',
        'your-settings-have-been-saved-successfully': 'Settings saved',
      }}
    >
      <CookieManager SSRData={{ analytics: { value: '<script></script>' }, ads: null }} />
    </IntlProvider>
  </CapUIProvider>
)

it('renders shared homepage HTML and restores the browser consent choice after mounting', () => {
  const anonymous = renderToString(view)
  const firstVisit = render(view)
  expect(screen.queryByText('Cookie choices')).not.toBeNull()
  firstVisit.unmount()

  try {
    document.cookie = `${ANALYTICS_COOKIE}=false; Path=/`

    expect(renderToString(view)).toBe(anonymous)
    render(view)
    expect(screen.queryByText('Cookie choices')).toBeNull()
  } finally {
    document.cookie = `${ANALYTICS_COOKIE}=; Max-Age=0; Path=/`
  }
})

it('passes newly accepted consent to the script runner selected by the layout', () => {
  const runConsentCode = jest.fn()
  render(<CookieConsentScriptProvider value={runConsentCode}>{view}</CookieConsentScriptProvider>)

  try {
    fireEvent.click(screen.getByRole('button', { name: 'Accept everything' }))

    expect(document.cookie).toContain(`${ANALYTICS_COOKIE}=true`)
    expect(runConsentCode).toHaveBeenCalledTimes(1)
    expect(runConsentCode).toHaveBeenCalledWith('analytics', '<script></script>')
  } finally {
    for (const cookie of [ANALYTICS_COOKIE, ADS_COOKIE, FULL_CONSENT_COOKIE]) {
      document.cookie = `${cookie}=; Max-Age=0; Path=/`
    }
  }
})
