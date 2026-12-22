import {
  CapUIIcon,
  CapUIIconSize,
  Card,
  CardContent,
  CardCover,
  CardCoverImage,
  Icon,
  useTheme,
} from '@cap-collectif/ui'
import { FC, memo, useEffect, useMemo, useRef } from 'react'
import L from 'leaflet'
import { Marker, Popup, useMap } from 'react-leaflet'
import { renderToString } from 'react-dom/server'
import ProposalCoverPlaceholder from '@components/FrontOffice/ProposalCard/ProposalCoverPlaceholder'
import { hasProposalCardImage } from '@components/FrontOffice/ProposalCard/hasProposalCardImage'
import convertIconToDs from '@shared/utils/convertIconToDs'
import useIsMobile from '@shared/hooks/useIsMobile'
import { graphql, useFragment } from 'react-relay'
import { ProposalMarker_proposal$key } from '@relay/ProposalMarker_proposal.graphql'
import { isValidLatLng } from '@utils/leaflet'
import { pxToRem } from '@shared/utils/pxToRem'

const PROPOSAL_FRAGMENT = graphql`
  fragment ProposalMarker_proposal on Proposal {
    id
    title
    url
    address {
      lat
      lng
    }
    category {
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
    form {
      usingIllustration
      usingCategories
    }
  }
`

type ProposalMarkerProps = {
  proposal: ProposalMarker_proposal$key
}

const ProposalMarkerComponent: FC<ProposalMarkerProps> = ({ proposal: proposalKey }) => {
  const proposal = useFragment(PROPOSAL_FRAGMENT, proposalKey)
  const { colors } = useTheme()
  const isMobile = useIsMobile()
  const map = useMap()

  const markerRef = useRef<L.Marker>(null)

  useEffect(() => {
    if (isMobile) return
    const handler = (e: CustomEvent<string | null>) => {
      if (markerRef.current?.getPopup()?.isOpen()) return
      const iconElement = markerRef.current?.getElement()
      if (e.detail === proposal.id) {
        iconElement?.classList.add('active')
      } else {
        iconElement?.classList.remove('active')
      }
    }
    window.addEventListener('proposal-card-hover', handler as EventListener)
    return () => window.removeEventListener('proposal-card-hover', handler as EventListener)
  }, [proposal.id])

  const icon = proposal.category?.icon
  const iconSize = 30
  const proposalCover = proposal.media?.url || proposal.category?.categoryImage?.image?.url

  const markerIcon = useMemo(() => {
    return L.divIcon({
      className: 'preview-icn',
      html: renderToString(
        <>
          <Icon
            name={icon ? CapUIIcon.PinFull : CapUIIcon.Pin}
            size={CapUIIconSize.Sm}
            color={proposal.category?.color || colors['neutral-gray'].darker}
          />
          {icon && <Icon name={convertIconToDs(icon)} size={CapUIIconSize.Xs} color="white" />}
          {/* Accessible name of the marker, which Leaflet exposes as a button */}
          <span className="sr-only">{proposal.title}</span>
        </>,
      ),
      iconSize: [iconSize, iconSize],
      iconAnchor: [iconSize / 2, iconSize],
      popupAnchor: [0, -iconSize - 2],
    })
  }, [icon, proposal.category?.color, proposal.title, colors])

  if (!proposal || !isValidLatLng(proposal.address)) return null

  return (
    <Marker
      ref={markerRef}
      position={[proposal.address.lat, proposal.address.lng]}
      icon={markerIcon}
      eventHandlers={{
        click: () => {
          if (isMobile) {
            window.dispatchEvent(new CustomEvent('proposal-selected', { detail: proposal.id }))
            return
          }
          // Leaflet toggles the popup on click. Once it has done so, open the popup again if this click closed it:
          // clicking the selected pin keeps it selected
          setTimeout(() => {
            if (!markerRef.current?.isPopupOpen()) markerRef.current?.openPopup()
          }, 0)
        },
        // Leaflet exposes markers as buttons. With a bound popup (desktop) it already toggles the popup on Enter, but
        // not on Space; without a popup (mobile) it handles neither key
        keypress: (event: L.LeafletKeyboardEvent) => {
          const { key } = event.originalEvent
          const handledKeys = isMobile ? ['Enter', ' '] : [' ']
          if (!handledKeys.includes(key)) return
          event.originalEvent.preventDefault()
          if (isMobile) window.dispatchEvent(new CustomEvent('proposal-selected', { detail: proposal.id }))
          else markerRef.current?.togglePopup()
        },
        popupopen: () => {
          markerRef.current?.getElement()?.classList.add('active')
          window.dispatchEvent(new CustomEvent('proposal-selected', { detail: proposal.id }))
        },
        popupclose: () => {
          markerRef.current?.getElement()?.classList.remove('active')
          // Zooming or moving the map can take the pin off the map (clustered, out of view), which closes its popup.
          // The proposal then stays selected: only closing the popup of a displayed pin clears the selection
          if (markerRef.current && !map.hasLayer(markerRef.current)) return
          window.dispatchEvent(new CustomEvent('proposal-selected', { detail: null }))
        },
      }}
    >
      {!isMobile && (
        // As wide as the DS small horizontal card (320px): Leaflet caps the popup content at 300px by default
        <Popup className="leaflet-card-popup" closeButton={false} minWidth={320} maxWidth={320}>
          <Card
            id={`proposal-map-popup-${proposal.id}`}
            className="cap-map-proposal-popup"
            format="horizontal"
            variantSize="small"
            height={pxToRem(66)}
          >
            {hasProposalCardImage(proposal.form) ? (
              <CardCover
                className="cap-map-proposal-popup-cover"
                width="auto"
                maxWidth="none"
                sx={{ aspectRatio: '3/2' }}
              >
                {proposalCover ? (
                  <CardCoverImage src={proposalCover} />
                ) : (
                  <ProposalCoverPlaceholder
                    icon={icon ? convertIconToDs(icon) : undefined}
                    color={proposal.category?.color}
                  />
                )}
              </CardCover>
            ) : null}
            <CardContent
              className="cap-map-proposal-popup-content"
              primaryInfo={proposal.title}
              href={proposal.url}
              sx={
                {
                  '& .cap-card-primaryInfo': {
                    overflow: 'hidden',
                    display: '-webkit-box',
                    WebkitLineClamp: 2,
                    WebkitBoxOrient: 'vertical',
                  },
                  '& .cap-card-link:focus': { outline: 'none' },
                  '& .cap-card-link:focus-visible': {
                    outline: '2px solid',
                    outlineColor: 'primary.base',
                    borderRadius: '2px',
                  },
                } as any
              }
            />
          </Card>
        </Popup>
      )}
    </Marker>
  )
}

const ProposalMarker = memo(ProposalMarkerComponent)

export default ProposalMarker
