'use client'

import type { pageHomePageMapQuery$data } from '@relay/pageHomePageMapQuery.graphql'
import { CapUIIcon, CapUIIconSize, Icon } from '@cap-collectif/ui'
import dynamic from 'next/dynamic'
import { useIntl } from 'react-intl'
import type { HomepageSectionData } from './Home'

const HomepageMapCanvas = dynamic(() => import('./HomepageMapCanvas'), {
  ssr: false,
  loading: () => <div className="homepage-map-canvas" aria-hidden="true" />,
})

export default function HomepageMap({
  section,
  data,
  url,
  googleMapsApiKey,
}: {
  section: HomepageSectionData
  data: pageHomePageMapQuery$data
  url: string
  googleMapsApiKey?: string
}) {
  const intl = useIntl()
  const projects =
    data.projects.edges?.flatMap(edge => {
      const marker = edge?.node?.homepageMapMarker
      return marker ? [marker] : []
    }) ?? []
  if (!projects.length) return null

  const center =
    Number.isFinite(section.centerLatitude) && Number.isFinite(section.centerLongitude)
      ? { lat: section.centerLatitude, lng: section.centerLongitude }
      : projects[0].project.address

  return (
    <section id="projectsMap" className="section--custom">
      <div className="container">
        <div className="row">
          <div className="homepage-map-heading">
            <h2 className="h2">{section.title}</h2>
            <a href={new URL('projects', url).pathname}>
              {intl.formatMessage({ id: 'project.see_all' })}
              <Icon name={CapUIIcon.ArrowRight} size={CapUIIconSize.Md} />
            </a>
          </div>
          {section.teaser && <p className="homepage-map-teaser">{section.teaser}</p>}
          <div className="homepage-map-content">
            <HomepageMapCanvas
              center={center}
              zoom={section.zoomMap ?? 10}
              projects={projects}
              districts={data.globalDistricts.edges}
              googleMapsApiKey={googleMapsApiKey}
            />
          </div>
        </div>
      </div>
    </section>
  )
}
