'use client'

import { useJsApiLoader } from '@react-google-maps/api'
import { toast } from '@cap-collectif/ui'
import type { pageHomePageMapQuery$data } from '@relay/pageHomePageMapQuery.graphql'
import Icon, { ICON_NAME } from '@shared/ui/LegacyIcons/Icon'
import { CapcoTileLayer, convertToGeoJsonStyle, District, formatGeoJsons } from '@utils/leaflet'
import L, { LatLngLiteral } from 'leaflet'
import 'leaflet/dist/leaflet.css'
import { useEffect, useState } from 'react'
import { useIntl } from 'react-intl'
import { GeoJSON, MapContainer, Marker, Popup, Tooltip, useMap, useMapEvent, ZoomControl } from 'react-leaflet'
import MarkerClusterGroup from 'react-leaflet-markercluster'
import 'react-leaflet-markercluster/styles'
import PlacesAutocomplete, { geocodeByAddress, getLatLng } from 'react-places-autocomplete'

const GOOGLE_MAPS_LIBRARIES: 'places'[] = ['places']
const projectIcon = L.divIcon({
  className: 'homepage-project-marker',
  iconSize: [40, 40],
  iconAnchor: [20, 40],
  popupAnchor: [0, -40],
})

type Props = {
  center: LatLngLiteral
  zoom: number
  projects: ReadonlyArray<
    NonNullable<pageHomePageMapQuery$data['projects']['edges'][number]['node']['homepageMapMarker']>
  >
  districts: pageHomePageMapQuery$data['globalDistricts']['edges']
  googleMapsApiKey?: string
}

function MapAddressSearch({ apiKey, onSelect }: { apiKey: string; onSelect: (position: LatLngLiteral) => void }) {
  const intl = useIntl()
  const [address, setAddress] = useState('')
  const { isLoaded } = useJsApiLoader({ googleMapsApiKey: apiKey, libraries: GOOGLE_MAPS_LIBRARIES })
  if (!isLoaded) return null

  const placeholder = intl.formatMessage({ id: 'proposal.map.form.placeholder' })
  const locateLabel = intl.formatMessage({ id: 'proposal.map.form.control.title' })
  const locate = () =>
    navigator.geolocation.getCurrentPosition(
      ({ coords }) => onSelect({ lat: coords.latitude, lng: coords.longitude }),
      () => toast({ variant: 'danger', content: intl.formatMessage({ id: 'warning.gps.off' }) }),
    )

  return (
    <PlacesAutocomplete
      value={address}
      onChange={setAddress}
      debounce={1200}
      onSelect={async value => {
        setAddress(value)
        const [result] = await geocodeByAddress(value).catch(() => [])
        if (result) onSelect(await getLatLng(result))
      }}
    >
      {({ getInputProps, suggestions, getSuggestionItemProps }) => (
        <div className="homepage-map-address address-container">
          <div className="homepage-map-address-bar">
            <Icon name={ICON_NAME.search} size={15} />
            <input {...getInputProps({ id: 'address', placeholder, 'aria-label': placeholder })} />
            <button type="button" aria-label={locateLabel} title={locateLabel} onClick={locate}>
              <Icon name={ICON_NAME.locationTarget} size={16} />
            </button>
          </div>
          {suggestions.length > 0 && (
            <ul>
              {suggestions.map(suggestion => (
                <li key={suggestion.placeId} {...getSuggestionItemProps(suggestion)}>
                  {suggestion.description}
                </li>
              ))}
            </ul>
          )}
        </div>
      )}
    </PlacesAutocomplete>
  )
}

function MapLocation({ position }: { position: LatLngLiteral | null }) {
  const map = useMap()
  useEffect(() => {
    if (position) map.flyTo(position, 15)
  }, [map, position])
  return null
}

function MapDistricts({ districts }: Pick<Props, 'districts'>) {
  const [zoom, setZoom] = useState(0)
  const map = useMapEvent('zoomend', () => setZoom(map.getZoom()))
  useEffect(() => setZoom(map.getZoom()), [map])
  const data = (districts || []).flatMap(edge => {
    const node = edge?.node
    return node
      ? [
          {
            ...node,
            border: node.border?.enabled ? node.border : undefined,
            background: node.background?.enabled ? node.background : undefined,
          },
        ]
      : []
  }) as unknown as District[]

  return formatGeoJsons(data).map(
    ({ id, district, style, titleOnMap }) =>
      district && (
        <GeoJSON key={id} data={district} style={convertToGeoJsonStyle(style)}>
          {zoom > 10 && titleOnMap && <Tooltip permanent>{titleOnMap}</Tooltip>}
        </GeoJSON>
      ),
  )
}

export default function HomepageMapCanvas({ center, zoom, projects, districts, googleMapsApiKey }: Props) {
  const intl = useIntl()
  const [position, setPosition] = useState<LatLngLiteral | null>(null)
  const apiKey = googleMapsApiKey || process.env.NEXT_PUBLIC_GOOGLE_MAPS_API_KEY

  return (
    <>
      {apiKey && <MapAddressSearch apiKey={apiKey} onSelect={setPosition} />}
      <MapContainer
        className="homepage-map-canvas"
        center={center}
        zoom={zoom}
        maxZoom={18}
        zoomControl={false}
        scrollWheelZoom={false}
      >
        <CapcoTileLayer />
        <MapLocation position={position} />
        <MapDistricts districts={districts} />
        <MarkerClusterGroup spiderfyOnMaxZoom showCoverageOnHover={false} maxClusterRadius={30}>
          {projects.map(({ project, contributions, contributors, anonymousVotes, anonymousReplies }) => (
            <Marker key={project.id} position={project.address} icon={projectIcon} title={project.title}>
              <Popup>
                {project.cover?.url && <img src={project.cover.url} alt="" width={90} />}
                <strong>{project.title}</strong>
                {project.isContributionsCounterDisplayable && (
                  <p>
                    {intl.formatNumber(
                      project.isExternal ? project.externalContributionsCount ?? 0 : contributions?.totalCount ?? 0,
                    )}{' '}
                    {intl.formatMessage({ id: 'global.contribution' })}
                  </p>
                )}
                {project.isParticipantsCounterDisplayable && (
                  <p>
                    {intl.formatNumber(
                      project.isExternal
                        ? project.externalParticipantsCount ?? 0
                        : (contributors?.totalCount ?? 0) + (anonymousVotes ?? 0) + (anonymousReplies?.totalCount ?? 0),
                    )}{' '}
                    {intl.formatMessage({ id: 'capco.section.metrics.participants' })}
                  </p>
                )}
                <a href={project.externalLink || project.url}>{intl.formatMessage({ id: 'show-project' })}</a>
              </Popup>
            </Marker>
          ))}
        </MarkerClusterGroup>
        <ZoomControl position="bottomright" />
      </MapContainer>
    </>
  )
}
