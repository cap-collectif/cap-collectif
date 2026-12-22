import { Box, Card, CardContent, CardCover, CardCoverImage } from '@cap-collectif/ui'
import ProposalCoverPlaceholder from '@components/FrontOffice/ProposalCard/ProposalCoverPlaceholder'
import { hasProposalCardImage } from '@components/FrontOffice/ProposalCard/hasProposalCardImage'
import L from 'leaflet'
import { FC, useEffect, useRef } from 'react'
import { graphql, useFragment } from 'react-relay'
import { MobileProposalCard_proposal$key } from '@relay/MobileProposalCard_proposal.graphql'
import convertIconToDs from '@shared/utils/convertIconToDs'

const FRAGMENT = graphql`
  fragment MobileProposalCard_proposal on Proposal {
    id
    title
    url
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

type Props = {
  proposal: MobileProposalCard_proposal$key
}

const MobileProposalCard: FC<Props> = ({ proposal: proposalKey }) => {
  const proposal = useFragment(FRAGMENT, proposalKey)
  const cardRef = useRef<HTMLDivElement>(null)

  useEffect(() => {
    if (cardRef.current) L.DomEvent.disableClickPropagation(cardRef.current)
  }, [])

  if (!proposal) return null

  const icon = proposal.category?.icon
  const proposalCover = proposal.media?.url || proposal.category?.categoryImage?.image?.url

  return (
    <Box ref={cardRef} position="absolute" left="0" bottom="md" width="100%" px="md" zIndex={9999}>
      <Card
        id={`proposal-map-mobile-card-${proposal.id}`}
        className="cap-map-mobile-proposal-card"
        format="horizontal"
        variantSize="small"
        // Full width between the 16px gutters, instead of the fixed 320px of the DS small horizontal card
        maxWidth="none"
        minWidth={0}
      >
        {hasProposalCardImage(proposal.form) ? (
          <CardCover>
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
          primaryInfo={proposal.title}
          href={proposal.url}
          sx={{
            '& .cap-card-link:focus': { outline: 'none' },
            '& .cap-card-link:focus-visible': {
              outline: '2px solid',
              outlineColor: 'primary.base',
              borderRadius: '2px',
            },
          }}
        />
      </Card>
    </Box>
  )
}

export default MobileProposalCard
