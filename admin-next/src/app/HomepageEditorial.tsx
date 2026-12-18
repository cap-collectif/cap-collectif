'use client'

import useFeatureFlag from '@shared/hooks/useFeatureFlag'
import type { pageHomePageMetricsQuery$data } from '@relay/pageHomePageMetricsQuery.graphql'
import escape from 'lodash/escape'
import { Fragment, ReactNode } from 'react'
import { useIntl } from 'react-intl'
import type { HomepageSectionData } from './Home'

export function HomepageTextSection({ section }: { section: HomepageSectionData }) {
  const intro = section.type === 'introduction'
  const markup = [
    section.title && `<h2 class="h2">${escape(section.title)}</h2>`,
    section.teaser && `<p${intro ? '' : ' class="block"'}>${escape(section.teaser)}</p>`,
    section.body,
    intro && '<div class="section-clear"></div>',
  ]
    .filter(Boolean)
    .join('')

  return (
    <section
      id={intro ? 'header' : undefined}
      className={intro ? 'section--header section--custom old-editor' : 'section--custom home-page-section old-editor'}
    >
      <div className="container homepage-custom-html" dangerouslySetInnerHTML={{ __html: markup }} />
    </section>
  )
}

export default function HomepageEditorial({
  section,
  metrics,
  url,
}: {
  section: HomepageSectionData
  metrics: pageHomePageMetricsQuery$data | null
  url: string
}) {
  const intl = useIntl()
  const profiles = useFeatureFlag('profiles')
  const text = (id: string, count?: number) => intl.formatMessage({ id }, { count, num: count })
  const themeStatus = { OPENED: 'success', CLOSED: 'danger', FUTURE: 'info' }
  let id: string | undefined
  let title = section.title
  let content: ReactNode

  switch (section.type) {
    case 'themes':
      if (!section.themes.length) return null
      id = 'topics'
      title ||= text('global.themes')
      content = (
        <>
          <div className="row homepage-card-grid">
            {section.themes.map(({ theme, projectsCount, postsCount, eventsCount }) => (
              <div className="col-lg-3 col-md-4 col-sm-6 col-xs-12" key={theme.id}>
                <article className="theme block block--bordered">
                  <a
                    href={theme.url}
                    className={theme.media?.url ? 'theme__image-wrapper' : 'bg__wrapper'}
                    aria-label={theme.title}
                  >
                    {theme.media?.url ? (
                      <img src={theme.media.url} alt="" loading="lazy" />
                    ) : (
                      <div className="bg--default bg--theme" />
                    )}
                  </a>
                  <div className="box">
                    <h3 className="theme__title h3">
                      <a href={theme.url}>{theme.title}</a>
                    </h3>
                    <div className="excerpt theme__counters">
                      <ul className="theme__counters__list">
                        {projectsCount > 0 && <li>{text('project-count', projectsCount)}</li>}
                        {postsCount > 0 && <li>{text('article-count', postsCount)}</li>}
                        {eventsCount > 0 && <li>{text('number-of-events', eventsCount)}</li>}
                      </ul>
                    </div>
                    {theme.status && (
                      <p>
                        <span className={`label label-${themeStatus[theme.status]}`}>
                          {text(`theme.show.status.${theme.status.toLowerCase()}`)}
                        </span>
                      </p>
                    )}
                  </div>
                </article>
              </div>
            ))}
          </div>
          <a className="btn btn-primary btn--outline" href={new URL('themes', url).pathname}>
            {text('theme.see_all')}
          </a>
        </>
      )
      break
    case 'news':
      if (!section.posts.length) return null
      id = 'news'
      title ||= text('menu.news')
      content = (
        <>
          <ul className="media-list">
            {section.posts.map(post => {
              const locale = intl.locale.replace('-', '_').toUpperCase()
              const abstract = post.translations.find(translation => translation.locale === locale)?.abstract
              return (
                <li key={post.id} className="media media--news block block--bordered box">
                  <a href={post.url} className="pull-left" aria-label={post.title}>
                    {post.media?.url ? (
                      <img className="media-object" src={post.media.url} alt="" loading="lazy" />
                    ) : (
                      <div className="bg--post media-object" />
                    )}
                  </a>
                  <div className="media-body">
                    <h3 className="media-title">
                      <a href={post.url}>{post.title}</a>
                    </h3>
                    <p className="excerpt media--news__meta">
                      {post.themes.map(theme => (
                        <a href={theme.url} key={theme.id}>
                          <span className="label label-default">{theme.title}</span>
                        </a>
                      ))}{' '}
                      <span className="date">
                        {post.publishedAt && (
                          <time dateTime={post.publishedAt}>
                            {intl.formatMessage(
                              { id: 'event.header.date' },
                              {
                                date: intl.formatDate(post.publishedAt.slice(0, 10), {
                                  day: 'numeric',
                                  month: 'long',
                                  year: 'numeric',
                                  timeZone: 'UTC',
                                }),
                              },
                            )}
                          </time>
                        )}
                        {post.authors.length > 0 && `${post.publishedAt ? ' ' : ''}${text('global.written_by')} `}
                        {post.authors.map((author, index) => (
                          <Fragment key={author.id}>
                            {index > 0 && (index === post.authors.length - 1 ? ` ${text('blog.and')} ` : ', ')}
                            {profiles && author.url ? (
                              <a href={author.url}>{author.displayName}</a>
                            ) : (
                              author.displayName
                            )}
                          </Fragment>
                        ))}
                      </span>
                    </p>
                    {abstract && <p className="media--news__text">{abstract}</p>}
                  </div>
                </li>
              )
            })}
          </ul>
          {section.posts.length > 1 && (
            <a className="btn btn-primary btn--outline" href={new URL('blog', url).pathname}>
              {text('blog.see_all')}
            </a>
          )}
        </>
      )
      break
    case 'social-networks':
      if (!section.socialNetworks.length) return null
      id = 'links'
      title ||= text('homepage.social_networks.title')
      content = (
        <ul className="social__icons">
          {section.socialNetworks.map(network => (
            <li key={network.id}>
              <a href={network.link} className="external-link" target="_blank" rel="noopener noreferrer">
                {network.media?.url && <img className="social__icon" src={network.media.url} alt="" />}
                <p>{network.title}</p>
              </a>
            </li>
          ))}
        </ul>
      )
      break
    case 'metrics': {
      id = 'metrics'
      const items: [string, number, boolean][] = [
        ['global.contribution', metrics?.contributions, section.metricsToDisplayBasics],
        ['project.show.meta.info.contributors', metrics?.contributors?.totalCount, section.metricsToDisplayBasics],
        ['global.vote', metrics?.votes?.totalCount, section.metricsToDisplayBasics && metrics?.votes?.totalCount > 0],
        [
          'global.events',
          metrics?.events?.totalCount,
          section.metricsToDisplayEvents && metrics?.events?.totalCount > 0,
        ],
        ['global.project.label', metrics?.projects?.totalCount, section.metricsToDisplayProjects],
      ]
      content = (
        <ul className="homepage-metrics">
          {items
            .filter(([, count, enabled]) => enabled && count != null)
            .map(([label, count]) => (
              <li key={label} className="col-xs-6 col-md-4 col-lg-2">
                <span className="metrics-number">{intl.formatNumber(count)}</span>
                <p>{text(label)}</p>
              </li>
            ))}
        </ul>
      )
      break
    }
    default:
      return null
  }

  return (
    <section id={id} className="section--custom">
      <div className={id === 'links' || id === 'metrics' ? 'container text-center' : 'container'}>
        {title && <h2 className="h2">{title}</h2>}
        {section.teaser && (
          <p id={id === 'links' ? 'teaser' : undefined} className="block">
            {section.teaser}
          </p>
        )}
        {section.body && <div dangerouslySetInnerHTML={{ __html: section.body }} />}
        {content}
      </div>
    </section>
  )
}
