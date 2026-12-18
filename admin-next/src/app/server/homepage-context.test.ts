import { headers } from 'next/headers'
import nodeFetch from 'node-fetch'
import { Locale } from 'types'
import { getHomepageIdentity } from './homepage-context'

jest.mock('node-fetch', () => jest.fn())
jest.mock('next/headers', () => ({ headers: jest.fn() }))
jest.mock('react', () => ({ ...jest.requireActual('react'), cache: fn => fn }))

/**
 * @jest-status compliant
 * @jest-reason Checks that the homepage can use the handoff identity without waiting for its private context.
 */
describe('getHomepageIdentity', () => {
  function setRequestHeaders(identity: string | null) {
    jest.mocked(headers).mockReturnValue(
      new Headers({
        host: 'capco.dev',
        cookie: 'locale=en-GB',
        'x-capco-homepage-path': '/',
        ...(identity ? { 'x-capco-homepage-identity': identity } : {}),
      }),
    )
  }

  it('uses the locale and viewer state from the handoff', async () => {
    setRequestHeaders('en-GB 1')

    await expect(getHomepageIdentity()).resolves.toEqual({ locale: Locale.enGB, isAuthenticated: true })
    expect(nodeFetch).not.toHaveBeenCalled()
  })

  it.each([null, 'invalid 1'])('uses the private context when the handoff identity is %s', async identity => {
    setRequestHeaders(identity)
    const context = { locale: Locale.frFR, isAuthenticated: false, notices: {} }
    jest
      .mocked(nodeFetch)
      .mockResolvedValue({ ok: true, json: async () => context } as Awaited<ReturnType<typeof nodeFetch>>)

    await expect(getHomepageIdentity()).resolves.toEqual(context)
    expect(nodeFetch).toHaveBeenCalledWith(
      'http://application:8080/',
      expect.objectContaining({ headers: expect.objectContaining({ Cookie: 'locale=en-GB' }) }),
    )
  })
})
