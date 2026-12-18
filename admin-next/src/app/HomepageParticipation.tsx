'use client'

import useFeatureFlag from '@shared/hooks/useFeatureFlag'
import { useIntl } from 'react-intl'
import type { HomepageSectionData } from './Home'
import HomepageEventCard from './HomepageEventCard'
import HomepageProposalCard from './HomepageProposalCard'

export default function HomepageParticipation({ section, url }: { section: HomepageSectionData; url: string }) {
  const intl = useIntl()
  const showEventImages = useFeatureFlag('display_pictures_in_event_list')
  const text = (id: string) => intl.formatMessage({ id })
  const events = section.upcomingEvents?.edges?.flatMap(edge => (edge?.node ? [edge.node] : [])) ?? []
  const proposals = section.proposalCards?.nodes ?? []
  const eventsSection = section.type === 'events'
  if (!(eventsSection ? events.length : proposals.length)) return null

  return (
    <section id={eventsSection ? undefined : 'proposals'} className="section--custom">
      <div className="container">
        <h2 className="h2">{section.title || text(eventsSection ? 'homepage.section.events' : 'global.proposals')}</h2>
        {section.teaser && <p className="block">{section.teaser}</p>}
        {section.body &&
          (eventsSection ? <p>{section.body}</p> : <div dangerouslySetInnerHTML={{ __html: section.body }} />)}
        {eventsSection ? (
          <>
            <div className="homepage-card-grid homepage-event-grid">
              {events.map(event => (
                <HomepageEventCard key={event.id} event={event} showImage={showEventImages} />
              ))}
            </div>
            <a className="btn btn-primary btn--outline" href={new URL('events', url).pathname}>
              {text('event.see_all')}
            </a>
          </>
        ) : (
          <>
            <ul className="media-list proposal-preview-list opinion__list homepage-card-grid">
              {proposals.map(proposal => (
                <HomepageProposalCard key={proposal.id} proposal={proposal} />
              ))}
            </ul>
            {section.proposalCards?.step?.url && (
              <a className="btn btn-primary btn--outline" href={section.proposalCards.step.url}>
                {text('global.see_all')}
              </a>
            )}
          </>
        )}
      </div>
    </section>
  )
}
