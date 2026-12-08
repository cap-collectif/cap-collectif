'use client'
import { CapUIProvider, extendTheme, generatePalette } from '@cap-collectif/ui'
import { useAppContext } from '@components/BackOffice/AppProvider/App.context'
import { AppProvider } from '@components/BackOffice/AppProvider/AppProvider'
import { layoutQuery$data } from '@relay/layoutQuery.graphql'
import { GlobalTheme } from '@shared/navbar/NavBar.utils'
import useFeatureFlag from '@shared/hooks/useFeatureFlag'
import { ADS_COOKIE, ANALYTICS_COOKIE } from '@shared/utils/cookies'
import NoSSR from '@utils/NoSSR'
import getEnvironment from '@utils/relay-environement'
import { domAnimation, LazyMotion } from 'framer-motion'
import moment from 'moment'
import { useCookies } from 'next-client-cookies'
import { FC, useEffect } from 'react'
import { IntlProvider } from 'react-intl'
import { RelayEnvironmentProvider } from 'react-relay'
import { FeatureFlags, IntlType, ViewerSession } from 'types'
import { evalCustomCode, formatCustomCode } from './custom-code'
import MainLayout from './MainLayout'
import { GlobalFrontOfficeStyles } from './styles'

/**
 * Ce compo injecte tout ce qui est configurable à l'échelle globale d'une plateforme dans le BO, à savoir
 * les fonts, les couleurs de titres, le code personnalisé, les scripts ads/analytics.
 */
const UIProviderWithTheme: FC<{ SSRData: layoutQuery$data; children: React.ReactNode; captchaKey?: string }> = ({
  children,
  SSRData,
  captchaKey,
}) => {
  const { fonts, customCode, analytics, ads } = SSRData
  const { siteColors } = useAppContext()
  const hideFooter = useFeatureFlag('idf_project_header')
  const cookies = useCookies()
  const analyticConsentValue = cookies.get(ANALYTICS_COOKIE)
  const adCookieConsentValue = cookies.get(ADS_COOKIE)

  const executeAnalytics = analyticConsentValue === 'true' && analytics?.value
  const analyticsScript = formatCustomCode(analytics?.value)

  const executeAds = adCookieConsentValue === 'true' && ads?.value
  const adsScript = formatCustomCode(ads?.value)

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

  const bodyFonts = `${bodyFont?.name},system-ui,sans-serif`
  const titleFonts = `${titleFont?.name},system-ui,sans-serif`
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

  // @ts-expect-error TURNSTILE_PUBLIC_KEY doesn't exist on generic window type
  window.TURNSTILE_PUBLIC_KEY = resolvedCaptchaKey
  // @ts-expect-error CAPTCHETAT_BACKEND_URL doesn't exist on generic window type
  window.CAPTCHETAT_BACKEND_URL = '/api/captchetat-proxy'

  useEffect(() => {
    evalCustomCode(customCode?.value)
    if (executeAnalytics) evalCustomCode(analyticsScript)
    if (executeAds) evalCustomCode(adsScript)
  }, [customCode, executeAnalytics, analyticsScript, executeAds, adsScript])

  return (
    <CapUIProvider theme={CapUITheme} resetCSS>
      <LazyMotion features={domAnimation}>
        {customCode?.value ? <div id="custom-code" dangerouslySetInnerHTML={{ __html: customCode?.value }} /> : null}
        {executeAnalytics ? <div id="analytics-code" dangerouslySetInnerHTML={{ __html: analyticsScript }} /> : null}
        {executeAds ? <div id="ads-code" dangerouslySetInnerHTML={{ __html: adsScript }} /> : null}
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
  moment.locale(intl.locale)
  return (
    <RelayEnvironmentProvider environment={getEnvironment(featureFlags)}>
      {/** @ts-expect-error MAJ react-intl */}
      <IntlProvider locale={intl.locale} messages={intl.messages}>
        <AppProvider viewerSession={viewerSession} appVersion={appVersion} siteColors={siteColors}>
          <NoSSR>
            <UIProviderWithTheme SSRData={SSRData} captchaKey={captchaKey}>
              <MainLayout SSRData={SSRData}>{children}</MainLayout>
            </UIProviderWithTheme>
          </NoSSR>
        </AppProvider>
      </IntlProvider>
    </RelayEnvironmentProvider>
  )
}
