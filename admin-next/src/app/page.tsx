import { pageHomePageMetadataQuery$data } from '@relay/pageHomePageMetadataQuery.graphql'
import { pageHomePageMetricsQuery$data } from '@relay/pageHomePageMetricsQuery.graphql'
import { pageHomePageMapQuery$data } from '@relay/pageHomePageMapQuery.graphql'
import { Metadata } from 'next'
import { cookies, headers } from 'next/headers'
import { cache, Suspense } from 'react'
import { graphql } from 'relay-runtime'
import getFeatureFlags from '@utils/feature-flags-resolver'
import { formatCodeToLocale } from '@utils/locale-helper'
import { messages } from '@utils/withPageAuthRequired'
import type { Locale } from 'types'
import { ssrGraphqlWithLocale } from './server/ssr-graphql-with-locale'
import { getHomepageIdentity, getHomepageRequestContext } from './server/homepage-context'
import { prepareHomepageCode } from './server/homepage-custom-code'
import { getHomepageShell } from './server/homepageShell'
import { loadHomepageVoiceWorkflow } from './server/homepage-voice-workflow'
import Home, { HomepageEmailConfirmation, HomepageNotices, HomepageProjects, HomepageShareButtons } from './Home'
import type { HomepageSectionData } from './Home'
import HomepageEditorial, { HomepageTextSection } from './HomepageEditorial'
import HomepageParticipation from './HomepageParticipation'
import { HomepageCarousel, HomepageVideos } from './HomepageMedia'
import HomepageMap from './HomepageMap'
import HomepageNewsletter from './HomepageNewsletter'
import { HomepageTheme } from './HomepageStyles'
import HomepageVoice from './HomepageVoice'
import './homepage-legacy.scss'
import './homepage.css'
import 'fancybox/dist/css/jquery.fancybox.css'

const CONTENT_QUERY = graphql`
  query pageHomePageMetadataQuery($isAuthenticated: Boolean!) {
    viewer @include(if: $isAuthenticated) {
      email
      isEmailConfirmed
    }
    organizationName: siteParameter(keyname: "global.site.organization_name") {
      value
    }
    vocalContributionStep {
      id
      url
    }
    heroTitle: siteParameter(keyname: "homepage.jumbotron.title") {
      value
    }
    heroBody: siteParameter(keyname: "homepage.jumbotron.body") {
      value
    }
    button: siteParameter(keyname: "homepage.jumbotron.button") {
      value
    }
    buttonLink: siteParameter(keyname: "homepage.jumbotron.button_link") {
      value
    }
    share: siteParameter(keyname: "homepage.jumbotron.share_button") {
      value
    }
    margin: siteParameter(keyname: "homepage.jumbotron.margin") {
      value
    }
    darken: siteParameter(keyname: "homepage.jumbotron.darken") {
      value
    }
    headerImage: siteImage(keyname: "image.header") {
      media {
        url(format: "default_header")
        small: url(format: "default_header_xs")
        medium: url(format: "default_header_sm")
        large: url(format: "default_header_md")
      }
    }
    siteColors {
      keyname
      value
    }
    displayableHomePageSections {
      id
      type
      title
      teaser
      body
      metricsToDisplayBasics
      metricsToDisplayEvents
      metricsToDisplayProjects
      centerLatitude
      centerLongitude
      zoomMap
      carrouselConfiguration {
        ...Carrousel_configuration @relay(mask: false)
      }
      projectCards {
        nodes {
          ...ProjectCardshared_project @relay(mask: false)
        }
        showAll
      }
      themes {
        projectsCount
        postsCount
        eventsCount
        theme {
          id
          title
          url
          status
          media {
            url(format: "default_theme")
          }
        }
      }
      posts {
        id
        title
        url
        publishedAt
        translations {
          locale
          abstract
        }
        media {
          url(format: "default_post")
        }
        themes {
          id
          title
          url
        }
        authors {
          id
          displayName
          url
        }
      }
      socialNetworks {
        id
        title
        link
        media {
          url(format: "default_socialIcon")
        }
      }
      videos {
        id
        title
        body
        link
        media {
          url(format: "default_homepageVideo")
        }
      }
      upcomingEvents {
        edges {
          node {
            id
            title
            url
            timeRange {
              startAt
              endAt
              hasEnded
              isFuture
            }
            media {
              url(format: "reference")
            }
            themes {
              title
            }
            steps {
              title
            }
            author {
              displayName
              url
              avatarUrl
            }
            city
            googleMapsAddress {
              json
            }
            guestListEnabled
            availableRegistration
            isMeasurable
            isViewerParticipatingAtEvent @include(if: $isAuthenticated)
            isCompleteAndRegistrationPossibleResolver
          }
        }
      }
      proposalCards {
        nodes {
          id
          title
          url
          createdAt
          publishedAt
          isArchived
          trashed
          trashedStatus
          trashedReason
          summaryOrBodyExcerpt
          theme {
            title
          }
          district {
            name
          }
          category {
            name
            color
            icon
            categoryImage {
              image {
                url
              }
            }
          }
          media {
            url
          }
          author {
            username
            avatarUrl
            isAnonymized
            ... on User {
              url
              vip
            }
          }
          likers {
            id
            displayName
            avatarUrl
            isAnonymized
            ... on User {
              url
            }
          }
        }
        step {
          url
        }
      }
    }
  }
`

const METRICS_QUERY = graphql`
  query pageHomePageMetricsQuery {
    votes(first: 0) {
      totalCount
    }
    contributions: allContributions
    contributors: allContributors(first: 0) {
      totalCount
    }
    events(first: 0) {
      totalCount
    }
    projects(first: 0, onlyPublic: true) {
      totalCount
    }
  }
`

const MAP_QUERY = graphql`
  query pageHomePageMapQuery {
    projects {
      edges {
        node {
          homepageMapMarker {
            project {
              id
              address {
                lat
                lng
              }
              title
              url
              cover {
                url
              }
              isExternal
              externalLink
              isContributionsCounterDisplayable
              isParticipantsCounterDisplayable
              externalParticipantsCount
              externalContributionsCount
            }
            anonymousVotes
            contributions {
              totalCount
            }
            contributors {
              totalCount
            }
            anonymousReplies: contributions(type: REPLY_ANONYMOUS) {
              totalCount
            }
          }
        }
      }
    }
    globalDistricts {
      edges {
        node {
          id
          slug
          titleOnMap
          geojson
          displayedOnMap
          border {
            enabled
            color
            opacity
            size
          }
          background {
            enabled
            color
            opacity
            size
          }
        }
      }
    }
  }
`

const getHomepageMap = cache((locale?: Locale) =>
  ssrGraphqlWithLocale<pageHomePageMapQuery$data>(MAP_QUERY, {}, { locale }),
)
const getHomepageMetrics = cache((locale?: Locale) =>
  ssrGraphqlWithLocale<pageHomePageMetricsQuery$data>(METRICS_QUERY, {}, { locale }),
)

type SectionProps = {
  section: HomepageSectionData
  url: string
  locale?: Locale
}

async function HomepageMapSection({ section, url, locale }: SectionProps) {
  const [data, context] = await Promise.all([getHomepageMap(locale), getHomepageRequestContext()])
  const googleMapsApiKey = context?.googleMapsApiKey
  return (
    <HomepageMap
      section={section}
      data={data}
      url={url}
      googleMapsApiKey={googleMapsApiKey === 'INSERT_A_REAL_SECRET' ? undefined : googleMapsApiKey}
    />
  )
}

async function HomepageMetricsSection({ section, url, locale }: SectionProps) {
  const metrics = await getHomepageMetrics(locale)
  return <HomepageEditorial section={section} metrics={metrics} url={url} />
}

const getHomepage = cache(async () => {
  const context = await getHomepageIdentity()
  return ssrGraphqlWithLocale<pageHomePageMetadataQuery$data>(
    CONTENT_QUERY,
    { isAuthenticated: context?.isAuthenticated === true },
    { locale: context?.locale },
  )
})

const getCanonicalUrl = () => {
  const requestHeaders = headers()
  const locale = requestHeaders.get('x-capco-locale')
  return `https://${requestHeaders.get('host')}${locale ? `/${locale.split('-')[0]}/` : '/'}`
}

export async function generateMetadata(): Promise<Metadata> {
  const { title, description, heroTitle, shareImage } = await getHomepageShell()
  const siteName = title?.value || 'Cap Collectif'
  const url = getCanonicalUrl()

  return {
    title: heroTitle?.value ? `${siteName} - ${heroTitle.value}` : siteName,
    description: description?.value,
    alternates: { canonical: url },
    openGraph: {
      title: heroTitle?.value || siteName,
      description: description?.value,
      url,
      images: shareImage?.media?.url ? [shareImage.media.url] : undefined,
    },
  }
}

export default async function Page({ searchParams }: { searchParams: Record<string, string | string[]> }) {
  const [home, context, shell] = await Promise.all([getHomepage(), getHomepageRequestContext(), getHomepageShell()])
  const localeLabels = Object.fromEntries(
    shell.locales.map(({ code, traductionKey }) => [code, messages[formatCodeToLocale(code)]?.[traductionKey]]),
  )
  const isAuthenticated = context?.isAuthenticated === true

  const color = (keyname: string) => {
    const value = home.siteColors.find(item => item.keyname === keyname)?.value?.trim()
    return value && /^[#\w.%+,()/ -]+$/.test(value) ? value : undefined
  }
  const image = home.headerImage?.media
  const sections = home.displayableHomePageSections
  const url = getCanonicalUrl()
  const cssImage = (source?: string) => {
    if (!source) return undefined
    const asset = new URL(source, url)
    const path = asset.host === headers().get('host') ? asset.pathname + asset.search : asset.href
    return `url(${JSON.stringify(path).replace(/</g, '\\3c ')})`
  }
  const heroPadding = home.margin?.value ? Number(home.margin.value) : undefined
  const theme = {
    '--homepage-hero-text': color('color.header.text'),
    '--homepage-hero-background': color('color.home.bg'),
    '--homepage-hero-title': color('color.home.title'),
    '--homepage-hero-image': cssImage(image?.url),
    '--homepage-hero-image-small': cssImage(image?.small),
    '--homepage-hero-image-medium': cssImage(image?.medium),
    '--homepage-hero-image-large': cssImage(image?.large),
    '--homepage-hero-button-text': color('color.btn.text'),
    '--homepage-hero-button-hover': color('color.btn.bg'),
    '--homepage-hero-padding': Number.isFinite(heroPadding) && heroPadding >= 0 ? `${heroPadding}px` : undefined,
    '--homepage-body-background': color('color.body.bg'),
    '--homepage-body-text': color('color.body.text'),
    '--homepage-section-background': color('color.section.bg'),
    '--homepage-section-text': color('color.section.text'),
    '--homepage-intro-background': color('color.header2.bg'),
    '--homepage-intro-text': color('color.header2.text'),
    '--homepage-intro-heading': color('color.header2.title'),
    '--homepage-primary': color('color.btn.primary.bg'),
    '--homepage-primary-text': color('color.btn.primary.text'),
    '--homepage-primary-hover': color('color.btn.ghost.hover'),
    '--homepage-cover-background': color('color.header2.bg') ? color('color.btn.primary.bg') : undefined,
    '--homepage-vip-background': color('color.user.vip.bg'),
    '--homepage-link': color('color.link.default'),
    '--homepage-link-hover': color('color.link.hover'),
    '--homepage-outline': color('color.btn.ghost.base'),
    '--homepage-outline-hover': color('color.btn.ghost.hover'),
  }
  const [displayMap, workflow] = await Promise.all([
    sections.some(section => section.type === 'projectsMap') &&
      getFeatureFlags(headers().get('host')).then(flags => flags.display_map),
    loadHomepageVoiceWorkflow(searchParams, home.vocalContributionStep?.id, isAuthenticated, context?.locale),
  ])

  return (
    <Home
      currentUrl={url}
      workflow={workflow}
      siteCode={prepareHomepageCode(context?.siteCode)}
      homepageCode={prepareHomepageCode(context?.homepageCode)}
      initialLocaleCookie={cookies().get('locale')?.value ?? null}
      preferredLocale={context?.preferredLocale}
      localeLabels={localeLabels}
    >
      <HomepageTheme $variables={theme} />
      {home.viewer?.email && !home.viewer.isEmailConfirmed && <HomepageEmailConfirmation email={home.viewer.email} />}
      <HomepageNotices notices={context?.notices} />
      <div className="jumbotron jumbotron--custom jumbotron--bg-1 text-center home-page-jumbotron">
        <div className="header-img old-editor" data-darken={image && home.darken?.value === '1' ? '' : undefined}>
          <div className="container">
            {home.heroTitle?.value && <h1>{home.heroTitle.value}</h1>}
            {home.heroBody?.value && (
              <div
                className="homepage-hero-copy homepage-custom-html"
                dangerouslySetInnerHTML={{ __html: home.heroBody.value }}
              />
            )}
            {home.button?.value && home.buttonLink?.value && (
              <p>
                <a className="btn btn--outline btn-custom-1 btn-lg" href={home.buttonLink.value}>
                  {home.button.value}
                </a>
              </p>
            )}
            {home.share?.value === '1' && (
              <HomepageShareButtons variant="dropdown" url={url} title={home.heroTitle?.value} />
            )}
          </div>
        </div>
      </div>
      <main id="main" className="main" tabIndex={-1} data-homepage-renderer="next">
        {home.vocalContributionStep && (
          <HomepageVoice
            isAuthenticated={isAuthenticated}
            step={home.vocalContributionStep}
            homepageUrl={new URL(url).pathname}
            workflow={workflow?.variables}
          />
        )}
        {sections.map((section, index) => {
          if (section.type === 'projects' && section.projectCards) {
            return <HomepageProjects key={section.id} section={section} url={new URL('projects', url).pathname} />
          }

          if (section.type === 'introduction' || section.type === 'custom') {
            return <HomepageTextSection key={section.id} section={section} />
          }

          if (section.type === 'events' || section.type === 'proposals') {
            return <HomepageParticipation key={section.id} section={section} url={url} />
          }

          if (section.type === 'videos') return <HomepageVideos key={section.id} section={section} />

          if (section.type === 'newsletter') {
            return (
              <HomepageNewsletter key={section.id} section={section} organizationName={home.organizationName?.value} />
            )
          }

          if (section.type === 'projectsMap') {
            return displayMap ? (
              <Suspense
                key={section.id}
                fallback={
                  <div className="container">
                    <div className="homepage-map-canvas" aria-hidden="true" />
                  </div>
                }
              >
                <HomepageMapSection section={section} url={url} locale={context?.locale} />
              </Suspense>
            ) : null
          }

          if (section.type === 'metrics') {
            return (
              <Suspense key={section.id} fallback={null}>
                <HomepageMetricsSection section={section} url={url} locale={context?.locale} />
              </Suspense>
            )
          }

          if (section.type === 'carrousel' || section.type === 'carrouselHighlighted') {
            return (
              <HomepageCarousel
                key={section.id}
                type={section.type}
                data={
                  section.carrouselConfiguration ? { carrouselConfiguration: section.carrouselConfiguration } : null
                }
                alt={index % 2 === 0}
              />
            )
          }

          return <HomepageEditorial key={section.id} section={section} metrics={null} url={url} />
        })}
      </main>
    </Home>
  )
}
