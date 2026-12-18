import useFeatureFlag from '@shared/hooks/useFeatureFlag'
import { Tag } from '@cap-collectif/ui'
import Icon, { ICON_NAME } from '@shared/ui/LegacyIcons/Icon'
import { useIntl } from 'react-intl'
import DefaultEventCover from '../../../frontend/js/components/Event/DefaultEventCover'
import { getCityFromGoogleAddress } from '../../../frontend/js/utils/googleMapAddress'
import type { HomepageSectionData } from './Home'

type EventCard = HomepageSectionData['upcomingEvents']['edges'][number]['node']

function eventCity({ googleMapsAddress, city }: EventCard) {
  if (!googleMapsAddress?.json) return city

  try {
    const [address] = JSON.parse(googleMapsAddress.json)
    return getCityFromGoogleAddress(address) || city
  } catch {
    return city
  }
}

export default function HomepageEventCard({ event, showImage }: { event: EventCard; showImage: boolean }) {
  const intl = useIntl()
  const profiles = useFeatureFlag('profiles')
  const text = (id: string) => intl.formatMessage({ id })
  const { startAt, endAt, hasEnded, isFuture } = event.timeRange
  const year = endAt && startAt?.slice(0, 4) !== endAt.slice(0, 4) ? 'numeric' : undefined
  const day = (value: string) =>
    intl.formatDate(value.slice(0, 10), { day: 'numeric', month: endAt ? 'short' : 'long', year, timeZone: 'UTC' })
  const city = eventCity(event)
  const themeTitles = event.themes.map(theme => theme.title)
  const themes =
    themeTitles.length > 2
      ? `${themeTitles[0]} ${text('et')} ${themeTitles.length - 1} ${text('global.themes')}`
      : themeTitles.join(` ${text('et')} `)
  const tags: { label: string; href?: string; icon: string }[] = [
    event.author && {
      label: event.author.displayName,
      href: profiles ? event.author.url : undefined,
      icon: ICON_NAME.user,
    },
    city && { label: city, icon: ICON_NAME.pin2 },
    themes && { label: themes, icon: ICON_NAME.folder },
    event.steps[0] && { label: event.steps[0].title, icon: ICON_NAME.step },
  ].filter(Boolean)

  const registrationStatus =
    isFuture && (event.isMeasurable || event.guestListEnabled)
      ? event.isViewerParticipatingAtEvent
        ? { variant: 'success' as const, label: text('admin.fields.event_registration.registered') }
        : event.isCompleteAndRegistrationPossibleResolver
        ? { variant: 'danger' as const, label: text('complete') }
        : event.availableRegistration > 0 && event.availableRegistration < 4
        ? {
            variant: 'warning' as const,
            label: intl.formatMessage({ id: 'x-available-registration' }, { x: event.availableRegistration }),
          }
        : null
      : null

  return (
    <article className="eventPreview event-js block block--bordered">
      {showImage && (
        <div className="eventImage" aria-hidden="true">
          {event.media?.url ? (
            <img src={event.media.url} alt="" loading="lazy" />
          ) : (
            <>
              <div className="homepage-event-cover-desktop">
                <DefaultEventCover />
              </div>
              <div className="homepage-event-cover-mobile">
                <DefaultEventCover isMobile />
              </div>
            </>
          )}
        </div>
      )}
      {registrationStatus && (
        <Tag className="eventTag" variantColor={registrationStatus.variant}>
          <Tag.Label>{registrationStatus.label}</Tag.Label>
        </Tag>
      )}
      <div className="card__body">
        <div className="homepage-event-date">
          {startAt && (
            <>
              <Icon name={ICON_NAME.calendar} classNames="homepage-event-calendar" color="#fff" size={18} />
              <time dateTime={startAt}>
                {endAt
                  ? intl.formatMessage({ id: 'fromDayToDay' }, { day: day(startAt), anotherDay: day(endAt) })
                  : day(startAt)}
              </time>
            </>
          )}
          {hasEnded && <span>– {text('passed-singular')}</span>}
          {event.guestListEnabled && <span className="label"> {text('registration-required')}</span>}
        </div>
        <h3 className="card__title">
          <Icon name={ICON_NAME.eventPhysical} size={17} color="#006ce0" />
          <a href={event.url} title={event.title}>
            {event.title}
          </a>
        </h3>
        <ul className="homepage-card-tags tags-list ellipsis">
          {tags.map(({ label, href, icon }) => (
            <li className="tag" key={`${icon}-${href ?? label}`}>
              {icon === ICON_NAME.user && event.author.avatarUrl ? (
                <img className="homepage-event-avatar" src={event.author.avatarUrl} alt="" loading="lazy" />
              ) : (
                <Icon name={icon} size={16} />
              )}
              {href ? <a href={href}>{label}</a> : label}
            </li>
          ))}
        </ul>
      </div>
    </article>
  )
}
