import { cookies, headers } from 'next/headers'
import nodeFetch from 'node-fetch'
import projectsQuery from '@relay/pageProjectsMetadataQuery.graphql'
import { Locale } from 'types'
import { ssrGraphqlWithLocale } from './ssr-graphql-with-locale'

jest.mock('node-fetch', () => jest.fn())
jest.mock('react', () => ({ ...jest.requireActual('react'), cache: fn => fn }))
jest.mock('next/headers', () => ({
  cookies: jest.fn(),
  headers: jest.fn(),
}))

const graphqlResponse = (data: unknown) =>
  ({ ok: true, json: async () => ({ data }) } as Awaited<ReturnType<typeof nodeFetch>>)

/**
 * @jest-status compliant
 * @jest-reason Checks outgoing requests to Symfony with isolated Next.js headers, cookies and GraphQL responses.
 */
describe('ssrGraphqlWithLocale', () => {
  beforeEach(() => {
    jest.mocked(headers).mockReturnValue(new Headers({ host: 'capco.dev' }))
    ;(cookies as jest.Mock).mockReturnValue({ get: () => undefined, getAll: () => [] })
    jest
      .mocked(nodeFetch)
      .mockReset()
      .mockResolvedValue(graphqlResponse({ siteTitle: { value: 'Projects' } }))
  })

  it('uses the instance default for the first localized query without a locale header or cookie', async () => {
    jest.mocked(nodeFetch).mockResolvedValueOnce(graphqlResponse({ defaultLocale: { codeFormatted: 'en-GB' } }))

    await ssrGraphqlWithLocale(projectsQuery)

    expect(nodeFetch).toHaveBeenNthCalledWith(
      1,
      'http://application:8080/graphql/internal',
      expect.objectContaining({
        headers: expect.objectContaining({ Host: 'capco.dev' }),
        body: expect.stringContaining('defaultLocale'),
      }),
    )
    expect(nodeFetch).toHaveBeenLastCalledWith(
      'http://application:8080/graphql/internal',
      expect.objectContaining({
        headers: expect.objectContaining({ Host: 'capco.dev', Cookie: 'locale=en-GB' }),
        body: expect.stringContaining('pageProjectsMetadataQuery'),
      }),
    )
  })

  it.each([
    { header: 'en-GB', cookie: 'fr-FR', expected: 'en-GB' },
    { header: null, cookie: 'de-DE', expected: 'de-DE' },
  ])(
    'uses the explicit preference $expected without fetching the instance default',
    async ({ header, cookie, expected }) => {
      if (header) jest.mocked(headers).mockReturnValue(new Headers({ host: 'capco.dev', 'x-capco-locale': header }))
      const preference = { name: 'locale', value: cookie }
      ;(cookies as jest.Mock).mockReturnValue({ get: () => preference, getAll: () => [preference] })

      await ssrGraphqlWithLocale(projectsQuery)

      expect(nodeFetch).toHaveBeenCalledTimes(1)
      expect(nodeFetch).toHaveBeenCalledWith(
        expect.any(String),
        expect.objectContaining({ headers: expect.objectContaining({ Cookie: `locale=${expected}` }) }),
      )
    },
  )

  it('uses the supplied homepage locale without fetching the instance default', async () => {
    await ssrGraphqlWithLocale(projectsQuery, {}, { locale: Locale.esES })

    expect(nodeFetch).toHaveBeenCalledTimes(1)
    expect(nodeFetch).toHaveBeenCalledWith(
      expect.any(String),
      expect.objectContaining({ headers: expect.objectContaining({ Cookie: 'locale=es-ES' }) }),
    )
  })
})
