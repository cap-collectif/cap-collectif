import 'server-only'

import { getEnv } from 'config'
import { headers } from 'next/headers'
import nodeFetch from 'node-fetch'
import { cache } from 'react'
import { Locale } from 'types'

type HomepageIdentity = {
  locale: Locale
  isAuthenticated: boolean
}

type HomepageRequestContext = HomepageIdentity & {
  preferredLocale?: Locale | null
  notices: Record<string, string[]>
  siteCode: string | null
  homepageCode: string | null
  googleMapsApiKey?: string | null
}

const getHomepagePath = () => {
  const path = headers().get('x-capco-homepage-path')
  return path && /^\/(?:[a-z]{2}\/)?$/.test(path) ? path : null
}

export const getHomepageIdentity = cache(async (): Promise<HomepageIdentity | null> => {
  if (!getHomepagePath()) return null

  const identity = headers().get('x-capco-homepage-identity')
  const [localeCode, authenticated, extra] = identity?.split(' ') ?? []
  const locale = Object.values(Locale).find(value => value === localeCode)
  if (locale && (authenticated === '0' || authenticated === '1') && extra === undefined) {
    return { locale, isAuthenticated: authenticated === '1' }
  }

  return getHomepageRequestContext()
})

export const getHomepageRequestContext = cache(async (): Promise<HomepageRequestContext | null> => {
  const path = getHomepagePath()
  if (!path) return null

  const request = headers()

  const host = request.get('host')
  const env = getEnv(host)
  const backend = env === 'prod' ? 'http://127.0.0.1:8080' : 'http://application:8080'

  const readOnly =
    request.get('x-capco-homepage-method') === 'HEAD' ||
    request.has('next-router-prefetch') ||
    request.get('purpose') === 'prefetch'
  const response = await nodeFetch(`${backend}${path}`, {
    redirect: 'manual',
    headers: {
      Host: host,
      // Read the incoming preference before middleware sets the locale cookie for the response.
      Cookie: request.get('cookie') || '',
      'Accept-Language': request.get('accept-language') || '',
      'X-Capco-Homepage-Context': readOnly ? 'locale' : 'notices',
    },
  })

  if (!response.ok) throw new Error('Unable to read Symfony homepage context')
  return response.json()
})
