import { cookies, headers } from 'next/headers'
import { cache } from 'react'
import { graphql } from 'relay-runtime'
import { Locale } from 'types'
import type { requestLocaleDefaultQuery$data } from '@relay/requestLocaleDefaultQuery.graphql'
import { ssrGraphql } from './ssr-graphql'

const DEFAULT_LOCALE_QUERY = graphql`
  query requestLocaleDefaultQuery {
    defaultLocale {
      codeFormatted
    }
  }
`

const supportedLocale = (code?: string | null) => Object.values(Locale).find(locale => locale === code)

export const resolveRequestLocale = (headerLocale?: string | null, cookieLocale?: string | null) =>
  supportedLocale(headerLocale) ?? supportedLocale(cookieLocale)

export const getRequestLocale = cache(async (): Promise<Locale> => {
  const locale = resolveRequestLocale(headers().get('x-capco-locale'), cookies().get('locale')?.value)
  if (locale) return locale

  const data = await ssrGraphql<requestLocaleDefaultQuery$data>(DEFAULT_LOCALE_QUERY)
  return supportedLocale(data?.defaultLocale?.codeFormatted) ?? Locale.frFR
})
