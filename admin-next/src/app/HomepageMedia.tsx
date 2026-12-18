'use client'

import type { CarrouselQuery$data } from '@relay/CarrouselQuery.graphql'
import { CarrouselContent, SectionType } from '@shared/sections/carrousel/Carrousel'
import { useEffect, useRef, useState } from 'react'
import { useIntl } from 'react-intl'
import type { HomepageSectionData } from './Home'

export function HomepageCarousel({ type, data, alt }: { type: SectionType; data: CarrouselQuery$data; alt: boolean }) {
  const content = <CarrouselContent type={type} data={data} alt={alt} />
  return type === 'carrouselHighlighted' ? (
    <section id="whats-new" className="section--custom">
      {content}
    </section>
  ) : (
    content
  )
}

export function HomepageVideos({ section }: { section: HomepageSectionData }) {
  const intl = useIntl()
  const dialog = useRef<HTMLDialogElement>(null)
  const trigger = useRef<HTMLAnchorElement>(null)
  const [video, setVideo] = useState<HomepageSectionData['videos'][number]>(null)

  useEffect(() => {
    if (video && !dialog.current?.open) dialog.current?.showModal()
  }, [video])

  if (!section.videos.length) return null

  return (
    <section id="videos" className="section--custom">
      <div className="container">
        <h2 className="h2">{section.title || intl.formatMessage({ id: 'homepage.videos.title' })}</h2>
        {section.teaser && <p className="block">{section.teaser}</p>}
        {section.body && <div dangerouslySetInnerHTML={{ __html: section.body }} />}
        <div className="row homepage-card-grid">
          {section.videos.map(item => {
            const canPlay = /^https?:\/\//i.test(item.link)

            return (
              <div className="col-xs-12 col-sm-6 col-md-4 col-lg-4" key={item.id}>
                <article className="video">
                  <div className="video-thumbnail">
                    {item.media?.url ? (
                      <img className="img-responsive" src={item.media.url} alt="" />
                    ) : (
                      <div className="bg--default bg--video" />
                    )}
                    {canPlay && (
                      <a
                        className="play fancybox"
                        data-type="iframe"
                        href={item.link}
                        aria-label={item.title}
                        onClick={event => {
                          if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return
                          event.preventDefault()
                          trigger.current = event.currentTarget
                          setVideo(item)
                        }}
                      >
                        <span className="play-button" aria-hidden="true" />
                        <span className="triangle" aria-hidden="true" />
                      </a>
                    )}
                  </div>
                  <div className="video-description">
                    <h3 className="video-title">{item.title}</h3>
                    {item.body && <p>{item.body}</p>}
                  </div>
                </article>
              </div>
            )
          })}
        </div>
      </div>
      <dialog
        ref={dialog}
        className="homepage-video-dialog"
        aria-label={video?.title}
        onClose={() => {
          setVideo(null)
          trigger.current?.focus()
        }}
      >
        <form method="dialog">
          <button autoFocus>{intl.formatMessage({ id: 'global.close' })}</button>
        </form>
        {video && <iframe src={video.link} title={video.title} allowFullScreen />}
      </dialog>
    </section>
  )
}
