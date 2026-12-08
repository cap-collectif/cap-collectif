import { FC, Suspense, useEffect } from 'react'
import NavBarQuery from '@shared/navbar/NavBarQuery'
import { Flex, Spinner } from '@cap-collectif/ui'
import NavBarMenu from '@shared/navbar/menu/NavBarMenu'
import NavbarRightQuery from '@shared/navbar/NavbarRightQuery'
import { ErrorBoundary } from 'react-error-boundary'
import useIsMobile from '@shared/hooks/useIsMobile'
import { useAppContext } from '@components/BackOffice/AppProvider/App.context'
import { NavBarContextProvider } from '@shared/navbar/NavBar.context'
import ChangeLanguageNavBar from '@components/FrontOffice/ChangeLanguageNavBar'
import { layoutQuery$data } from '@relay/layoutQuery.graphql'
import useFeatureFlag from '@shared/hooks/useFeatureFlag'
import ShieldPageWrapper from '@components/FrontOffice/Shield/ShieldPageWrapper'
import CookieManager from '@components/FrontOffice/Cookies/CookieManager'
import { useCookies } from 'next-client-cookies'
import { LOCALE_COOKIE } from '@shared/utils/cookies'
import FooterWrapper from '@shared/footer/FooterWrapper'
import { usePathname } from 'next/navigation'
import { formatCodeToLocale, setLocaleCookie } from '@utils/locale-helper'

const MainLayout: FC<{ SSRData: layoutQuery$data; children: React.ReactNode }> = ({ children, SSRData }) => {
  const shield_mode = useFeatureFlag('shield_mode')
  const shieldAuthorizationControls = useFeatureFlag('shield_authorization_controls')
  const shieldAuthorizedUsersOnly = useFeatureFlag('shield_authorized_users_only')
  const isIdfProjectHeader = useFeatureFlag('idf_project_header')
  const session = useAppContext()
  const accessDenied = !!(
    shield_mode &&
    shieldAuthorizationControls &&
    shieldAuthorizedUsersOnly &&
    session?.viewerSession &&
    !session.viewerSession.isShieldAuthorizedUser
  )
  const isMobile = useIsMobile()
  const cookies = useCookies()
  const { locales } = SSRData
  const pathname = usePathname()
  const cookiesLocale = cookies?.get(LOCALE_COOKIE)

  // See this https://github.com/vercel/next.js/issues/11109
  useEffect(() => {
    const hash = window.location.hash
    if (hash.length > 0) {
      window.location.hash = ''
      window.location.hash = hash
    }
  }, [])

  const normalizeLocale = (locale?: string | null): string => (locale || '').replace(/_/g, '-')
  const getLocalePrefix = (localeCode: string): string => normalizeLocale(localeCode).split('-')[0].toLowerCase()
  const availableLocales = locales
    .filter(locale => locale.isEnabled && locale.isPublished)
    .map(locale => formatCodeToLocale(locale.code))
  const pathPrefix = pathname?.split('/').filter(Boolean)[0]?.toLowerCase() ?? ''
  const pathLocale = availableLocales.find(localeCode => getLocalePrefix(localeCode) === pathPrefix)
  const defaultLocale = locales.find(locale => locale.isDefault)
  const currentLanguage =
    pathLocale || normalizeLocale(cookiesLocale) || (defaultLocale ? formatCodeToLocale(defaultLocale.code) : 'fr-FR')

  useEffect(() => {
    if (!pathLocale) {
      return
    }

    if (normalizeLocale(cookiesLocale) === normalizeLocale(pathLocale)) {
      return
    }

    setLocaleCookie(pathLocale, availableLocales)
  }, [availableLocales, cookiesLocale, pathLocale])

  if (shield_mode && (!session?.viewerSession || accessDenied))
    return (
      <>
        <CookieManager SSRData={SSRData} mode="BANNER" />
        <ShieldPageWrapper SSRData={SSRData} accessDenied={accessDenied} />
      </>
    )

  return (
    <>
      {/* Cookie banner first in the DOM so that keyboard and screen reader users reach it before the page content */}
      <CookieManager SSRData={SSRData} mode="BANNER" />
      <NavBarContextProvider>
        <ChangeLanguageNavBar locales={locales} />
        <NavBarQuery SSRData={SSRData}>
          <Flex alignItems="center" justifyContent="center">
            <Suspense fallback={<Spinner m="auto" />}>
              {session?.viewerSession ? (
                <ErrorBoundary fallback={<NavbarRightQuery fullWidth={isMobile} />}>
                  <NavBarMenu currentLanguage={currentLanguage ?? 'fr-FR'} />
                </ErrorBoundary>
              ) : (
                <NavbarRightQuery fullWidth={isMobile} />
              )}
            </Suspense>
          </Flex>
        </NavBarQuery>
        {children}
        {!isIdfProjectHeader && <FooterWrapper SSRData={SSRData} />}
      </NavBarContextProvider>
    </>
  )
}

export default MainLayout
