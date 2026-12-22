// @ts-ignore
import 'leaflet/dist/leaflet.css'

import { Box, CapUIIcon } from '@cap-collectif/ui'
import LocateAndZoomControl, { ChangeSizeButton } from '@components/FrontOffice/Leaflet/LocateAndZoomControl'
import ProposalMapDiscoverPane from '@components/FrontOffice/Leaflet/ProposalMapDiscoverPane'
import { VoteStepMapContainer_proposalStep$key } from '@relay/VoteStepMapContainer_proposalStep.graphql'
import useIsMobile from '@shared/hooks/useIsMobile'
import { CapcoTileLayer, convertToGeoJsonStyle, formatGeoJsons, parseLatLng, parseLatLngBounds } from '@utils/leaflet'
import type L from 'leaflet'
import { parseAsInteger, useQueryState } from 'nuqs'
import { FC, Suspense, useCallback, useState } from 'react'
import { useIntl } from 'react-intl'
import { GeoJSON, MapContainer } from 'react-leaflet'
import { graphql, useFragment } from 'react-relay'
import MapCustomEvents from './VoteStepMapCustomEvents'
import VoteStepMapMarkers from './VoteStepMapMarkers'

export const mapId = 'map'
export const MAX_MAP_ZOOM = 18

const FRAGMENT = graphql`
  fragment VoteStepMapContainer_proposalStep on ProposalStep
  @argumentDefinitions(
    count: { type: "Int!" }
    cursor: { type: "String" }
    orderBy: { type: "[ProposalOrder]" }
    userType: { type: "ID" }
    theme: { type: "ID" }
    category: { type: "ID" }
    district: { type: "ID" }
    status: { type: "ID" }
    state: { type: "ProposalsState" }
    geoBoundingBox: { type: "GeoBoundingBox" }
    term: { type: "String" }
  ) {
    ...VoteStepMapCustomEvents_proposalStep
    ...VoteStepMapMarkers_proposalStep
      @arguments(
        count: $count
        term: $term
        cursor: $cursor
        category: $category
        district: $district
        orderBy: $orderBy
        geoBoundingBox: $geoBoundingBox
        theme: $theme
        status: $status
        state: $state
        userType: $userType
      )
    __typename
    form {
      mapCenter {
        lat
        lng
      }
      zoomMap
      districts(order: ALPHABETICAL) {
        id
        geojson
        displayedOnMap
        border {
          color
          opacity
          size
        }
        background {
          color
          opacity
          size
        }
      }
    }
  }
`

type Props = {
  step: VoteStepMapContainer_proposalStep$key
  onWorkflowTrigger?: (contributionId: string) => void
  // Move the focus to the map once displayed (after the user asked for it)
  focusOnMount?: boolean
}

const VoteStepMapContainer: FC<Props> = ({ step: stepKey, onWorkflowTrigger, focusOnMount = false }) => {
  const intl = useIntl()
  const step = useFragment<VoteStepMapContainer_proposalStep$key>(FRAGMENT, stepKey)
  const isMobile = useIsMobile()
  const [latlngBounds] = useQueryState('latlngBounds')
  const [latlng] = useQueryState('latlng')
  const [isMapExpanded, setIsMapExpanded] = useQueryState('map_expanded', parseAsInteger)
  const [showDiscoverPane, setShowDiscoverPane] = useState(true)

  const filterBounds = parseLatLngBounds(latlngBounds || '')
  const { form } = step
  const districts = formatGeoJsons(form?.districts ?? [])

  const urlCenter = latlng ? parseLatLng(latlng) : null

  const DEFAULT_CENTER = {
    lat: form?.mapCenter?.lat || 48.8586047,
    lng: form?.mapCenter?.lng || 2.3137325,
  }

  const center = urlCenter || {
    lat: DEFAULT_CENTER.lat,
    lng: DEFAULT_CENTER.lng,
  }
  const zoom = urlCenter ? 14 : filterBounds && !isMobile ? null : form?.zoomMap || 10

  const mapLabel = intl.formatMessage({ id: 'global.card' })
  // The Leaflet container is focusable (keyboard panning): give it a name, and the focus when the user
  // has just asked to display the map (the button that did it disappears)
  const onMapReady = useCallback(
    (map: L.Map | null) => {
      if (!map) return
      const container = map.getContainer()
      container.setAttribute('role', 'region')
      container.setAttribute('aria-label', mapLabel)
      if (focusOnMount && !container.dataset.focusedOnMount) {
        container.dataset.focusedOnMount = 'true'
        container.focus()
      }
    },
    [focusOnMount, mapLabel],
  )

  return (
    <Box
      height="100%"
      borderRadius="xs"
      overflow="hidden"
      sx={{
        '.leaflet-card-popup .leaflet-popup-content-wrapper': { borderRadius: '8px' },
        '.leaflet-card-popup .leaflet-popup-content': { margin: 0 },
        // Leaflet adds 10px around its controls: the map controls set their own 16px margin instead
        '.leaflet-top.leaflet-right .cap-map-controls': { margin: 0 },
      }}
    >
      <MapContainer
        ref={onMapReady}
        id={mapId}
        center={center}
        zoom={zoom}
        maxZoom={MAX_MAP_ZOOM}
        style={{
          height: '100%',
          width: '100%',
        }}
        zoomControl={false}
      >
        <MapCustomEvents step={step} onWorkflowTrigger={onWorkflowTrigger} />
        {showDiscoverPane && step.__typename === 'CollectStep' && (
          <ProposalMapDiscoverPane handleClose={() => setShowDiscoverPane(false)} />
        )}
        <Suspense fallback={null}>
          <VoteStepMapMarkers step={step} />
        </Suspense>
        <CapcoTileLayer />
        {districts.map(({ id, district, style }) => (
          <GeoJSON key={id} data={district} style={convertToGeoJsonStyle(style)} />
        ))}
        <LocateAndZoomControl>
          <ChangeSizeButton
            className="cap-map-controls-size"
            display={['none', 'block']}
            onClick={() => setIsMapExpanded(isMapExpanded == 1 ? 0 : 1)}
            icon={isMapExpanded ? CapUIIcon.Shrink : CapUIIcon.Expand}
            aria-label={intl.formatMessage({
              id: isMapExpanded ? 'front.vote-step.map-shrink' : 'front.vote-step.map-expand',
            })}
          />
        </LocateAndZoomControl>
      </MapContainer>
    </Box>
  )
}

export default VoteStepMapContainer
