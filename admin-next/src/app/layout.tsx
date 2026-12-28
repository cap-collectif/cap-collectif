/* eslint-disable relay/must-colocate-fragment-spreads */
/* eslint-disable relay/unused-fields */
import Providers from './Providers'
import getFeatureFlags from '@utils/feature-flags-resolver'
import { IntlType, Locale } from 'types'
import { getEnv } from 'config'
import { messages } from '@utils/withPageAuthRequired'
import { cookies, headers } from 'next/headers'
import getSessionFromSessionCookie from '@utils/session-resolver'
import getViewerJsonFromRedisSession from '@utils/session-decoder'
import { CookiesProvider } from 'next-client-cookies/server'
import { getTheme } from '@shared/navbar/NavBar.utils'
import { graphql } from 'relay-runtime'
import { layoutQuery$data } from '@relay/layoutQuery.graphql'
import { NuqsAdapter } from 'nuqs/adapters/next/app'
import { getRequestLocale } from './server/request-locale'
import { getHomepageIdentity } from './server/homepage-context'
import { getHomepageShell } from './server/homepageShell'
import { ssrGraphqlWithLocale } from './server/ssr-graphql-with-locale'
import './fonts.css'
import 'slick-carousel/slick/slick.css'
import 'slick-carousel/slick/slick-theme.css'

export const layoutQuery = graphql`
  query layoutQuery {
    ...layout_data @relay(mask: false)
  }
`

export const layoutData = graphql`
  fragment layout_data on Query {
    siteColors {
      keyname
      value
    }
    favicon: siteImage(keyname: "favicon") {
      media {
        url(format: "relative")
      }
    }
    fonts(splitFontsFromSameFile: true) {
      name
      familyName
      useAsBody
      useAsHeading
      isCustom
      weight
      style
      file {
        url(format: "relative")
      }
    }
    customCode: siteParameter(keyname: "global.site.embed_js") {
      value
    }
    analytics: siteParameter(keyname: "snalytical-tracking-scripts-on-all-pages") {
      value
    }
    ads: siteParameter(keyname: "ad-scripts-on-all-pages") {
      value
    }
    cookiesList: siteParameter(keyname: "cookies-list") {
      value
    }
    shieldIntroduction: siteParameter(keyname: "shield.introduction") {
      value
    }
    locales {
      isDefault
      isEnabled
      isPublished
      code
      traductionKey
      codeFormatted
    }
    shieldImage: siteImage(keyname: "image.shield") {
      media {
        url(format: "relative")
      }
    }
    logo: siteImage(keyname: "image.logo") {
      media {
        url(format: "relative")
        width
        height
      }
    }
    menuItems {
      title
      href: link
      isExternalLink
      children {
        title
        href: link
        isExternalLink
      }
    }
    footer {
      socialNetworks {
        title
        link
        style
      }
      links {
        name
        url
        isExternalLink
      }
      legals {
        cookies
        privacy
        legal
      }
      cookiesPath
      legalPath
      privacyPath
    }
    footerTitle: siteParameter(keyname: "footer.text.title") {
      value
    }
    footerBody: siteParameter(keyname: "footer.text.body") {
      value
    }
    ...ChartModal_query
    ...RegistrationModal_query
  }
`

export default async function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode
}>) {
  const host = headers().get('host')
  const isTest = getEnv(host) === 'test'
  const cookieStore = cookies()
  let sessionCookie = cookieStore.get('PHPSESSID')
  let redisSession = null
  let viewerSession = null
  if (sessionCookie) {
    redisSession = await getSessionFromSessionCookie(sessionCookie.value, host)
    if (redisSession) viewerSession = getViewerJsonFromRedisSession(redisSession)
  }

  const [featureFlags, homepage] = await Promise.all([getFeatureFlags(host), getHomepageIdentity()])
  const locale = homepage?.locale ?? (await getRequestLocale())

  const intl: IntlType = {
    locale,
    messages: isTest ? {} : messages[locale] || messages[Locale.frFR],
  }

  const SSRData = homepage
    ? await getHomepageShell()
    : await ssrGraphqlWithLocale<layoutQuery$data>(layoutQuery, null, { locale })

  if (!SSRData) throw new Error('Something went wrong')

  const siteColors = getTheme(SSRData.siteColors)

  const favicon = SSRData.favicon

  const appVersion = process.env.SYMFONY_APP_VERSION || 'dev'

  const captchaKey = process.env.SYMFONY_TURNSTILE_PUBLIC_KEY

  return (
    <html lang={locale.split('-')[0] || 'fr'} className={homepage ? 'home-page' : undefined} style={{ fontSize: 14 }}>
      {favicon?.media?.url ? <link rel="icon" href={favicon?.media?.url} sizes="any" /> : null}
      <body className={homepage ? 'app_homepage' : undefined}>
        <CookiesProvider>
          <Providers
            featureFlags={featureFlags}
            intl={intl}
            appVersion={appVersion}
            viewerSession={viewerSession}
            siteColors={siteColors}
            SSRData={SSRData}
            captchaKey={captchaKey}
          >
            <NuqsAdapter>{children}</NuqsAdapter>
          </Providers>
        </CookiesProvider>
      </body>
    </html>
  )
}
