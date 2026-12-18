'use client'
import { CapUIProvider, extendTheme, generatePalette } from '@cap-collectif/ui'
import { useAppContext } from '@components/BackOffice/AppProvider/App.context'
import { AppProvider } from '@components/BackOffice/AppProvider/AppProvider'
import { layoutQuery$data } from '@relay/layoutQuery.graphql'
import { GlobalTheme } from '@shared/navbar/NavBar.utils'
import { ADS_COOKIE, ANALYTICS_COOKIE } from '@shared/utils/cookies'
import NoSSR from '@utils/NoSSR'
import getEnvironment from '@utils/relay-environement'
import { domAnimation, LazyMotion } from 'framer-motion'
import moment from 'moment'
import { useCookies } from 'next-client-cookies'
import { useSelectedLayoutSegment } from 'next/navigation'
import { createContext, FC, useEffect } from 'react'
import { IntlProvider } from 'react-intl'
import { RelayEnvironmentProvider } from 'react-relay'
import { FeatureFlags, IntlType, ViewerSession } from 'types'
import { formatCustomCode, runSharedCodeOnce } from './custom-code'
import MainLayout from './MainLayout'
import HomepageStyles from './HomepageStyles'
import { GlobalFrontOfficeStyles } from './styles'

const SiteCustomCode: FC<{ SSRData: layoutQuery$data; children: React.ReactNode }> = ({ SSRData, children }) => {
  const { customCode, analytics, ads } = SSRData
  const cookies = useCookies()
  const siteCode = customCode?.value
  const analyticsCode = cookies.get(ANALYTICS_COOKIE) === 'true' ? analytics?.value : undefined
  const adsCode = cookies.get(ADS_COOKIE) === 'true' ? ads?.value : undefined

  useEffect(() => {
    runSharedCodeOnce('homepage-site-code', siteCode)
    runSharedCodeOnce('analytics', analyticsCode)
    runSharedCodeOnce('ads', adsCode)
  }, [siteCode, analyticsCode, adsCode])

  return (
    <>
      {siteCode && <div id="custom-code" dangerouslySetInnerHTML={{ __html: siteCode }} />}
      {analyticsCode && (
        <div id="analytics-code" dangerouslySetInnerHTML={{ __html: formatCustomCode(analyticsCode) }} />
      )}
      {adsCode && <div id="ads-code" dangerouslySetInnerHTML={{ __html: formatCustomCode(adsCode) }} />}
      {children}
    </>
  )
}

type Font = layoutQuery$data['fonts'][number]

const homepageFontFamily = (font?: Font) => font?.familyName || 'OpenSans, Arial, sans-serif'

const UIProviderWithTheme: FC<{
  fonts: layoutQuery$data['fonts']
  children: React.ReactNode
  captchaKey?: string
  hideFooter: boolean
  getGlobalFontFamily?: (font?: Font) => string
}> = ({ children, fonts, captchaKey, hideFooter, getGlobalFontFamily }) => {
  const { siteColors } = useAppContext()

  const bodyFont = fonts.find(f => f.useAsBody)
  const titleFont = fonts.find(f => f.useAsHeading)
  const customFonts = fonts.filter(f => f.isCustom)

  const cssForCustomFonts = customFonts.length
    ? customFonts.map(
        f => `@font-face {
            font-family: ${f.name};
            src: url("${f.file?.url}");
            font-weight: ${f.weight};
            font-style: ${f.style || 'normal'};
            font-display: swap;
        }`,
      )
    : []

  const bodyFonts = getGlobalFontFamily?.(bodyFont) ?? `${bodyFont?.name},system-ui,sans-serif`
  const titleFonts = getGlobalFontFamily?.(titleFont) ?? `${titleFont?.name},system-ui,sans-serif`
  const heroBodyFonts = bodyFont?.familyName ?? bodyFonts
  const heroTitleFonts = titleFont?.familyName ?? titleFonts

  const primary = generatePalette(siteColors.primaryColor)
  const resolvedCaptchaKey =
    captchaKey || process.env.NEXT_PUBLIC_SYMFONY_TURNSTILE_PUBLIC_KEY || process.env.SYMFONY_TURNSTILE_PUBLIC_KEY || ''

  const CapUITheme = extendTheme({
    colors: {
      primary,
    },
    fonts: { body: bodyFonts, heading: titleFonts },
  })

  useEffect(() => {
    // @ts-expect-error TURNSTILE_PUBLIC_KEY doesn't exist on generic window type
    window.TURNSTILE_PUBLIC_KEY = resolvedCaptchaKey
    // @ts-expect-error CAPTCHETAT_BACKEND_URL doesn't exist on generic window type
    window.CAPTCHETAT_BACKEND_URL = '/api/captchetat-proxy'
  }, [resolvedCaptchaKey])

  return (
    <CapUIProvider theme={CapUITheme} resetCSS>
      <LazyMotion features={domAnimation}>
        <GlobalFrontOfficeStyles
          {...siteColors}
          $hideFooter={hideFooter}
          bodyFonts={bodyFonts}
          titleFonts={titleFonts}
          heroBodyFonts={heroBodyFonts}
          heroTitleFonts={heroTitleFonts}
        />
        {cssForCustomFonts.length ? <style dangerouslySetInnerHTML={{ __html: cssForCustomFonts.join('\n') }} /> : null}
        {children}
      </LazyMotion>
    </CapUIProvider>
  )
}

export const HomepageLayoutContext = createContext<{ SSRData: layoutQuery$data; featureFlags: FeatureFlags }>(null)

export default function Providers({
  children,
  featureFlags,
  intl,
  appVersion,
  viewerSession,
  siteColors,
  SSRData,
  captchaKey,
}: Readonly<{
  children: React.ReactNode
  featureFlags: FeatureFlags
  intl: IntlType
  appVersion: string
  viewerSession: ViewerSession
  siteColors: GlobalTheme
  SSRData: layoutQuery$data
  captchaKey?: string
}>) {
  const homepage = useSelectedLayoutSegment() === null
  useEffect(() => {
    document.documentElement.classList.toggle('home-page', homepage)
    document.body.classList.toggle('app_homepage', homepage)
  }, [homepage])
  moment.locale(intl.locale)
  return (
    // @ts-expect-error MAJ react-intl
    <IntlProvider locale={intl.locale} messages={intl.messages}>
      <AppProvider viewerSession={viewerSession} appVersion={appVersion} siteColors={siteColors}>
        {homepage ? (
          <HomepageLayoutContext.Provider value={{ SSRData, featureFlags }}>
            <HomepageStyles>
              <UIProviderWithTheme
                fonts={SSRData.fonts}
                captchaKey={captchaKey}
                hideFooter={featureFlags.idf_project_header}
                getGlobalFontFamily={homepageFontFamily}
              >
                {children}
              </UIProviderWithTheme>
            </HomepageStyles>
          </HomepageLayoutContext.Provider>
        ) : (
          <RelayEnvironmentProvider environment={getEnvironment(featureFlags)}>
            <NoSSR>
              <SiteCustomCode SSRData={SSRData}>
                <UIProviderWithTheme
                  fonts={SSRData.fonts}
                  captchaKey={captchaKey}
                  hideFooter={featureFlags.idf_project_header}
                >
                  <MainLayout SSRData={SSRData}>{children}</MainLayout>
                </UIProviderWithTheme>
              </SiteCustomCode>
            </NoSSR>
          </RelayEnvironmentProvider>
        )}
      </AppProvider>
    </IntlProvider>
  )
}
