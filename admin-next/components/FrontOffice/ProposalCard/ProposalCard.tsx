import {
  BoxProps,
  CapUIIcon,
  CapUIShadow,
  Card,
  CardContent,
  CardCover,
  CardCoverImage,
  CardProps,
  CardRestricted,
  CardStatusTag,
  CardTagLabel,
  CardTagList,
  Flex,
  Icon,
  Tag,
  Text,
  Tooltip,
} from '@cap-collectif/ui'
import ProposalCoverPlaceholder from '@components/FrontOffice/ProposalCard/ProposalCoverPlaceholder'
import { hasProposalCardImage } from '@components/FrontOffice/ProposalCard/hasProposalCardImage'
import { VoteButton } from '@components/FrontOffice/VoteButton/VoteButton'
import { ProposalCard_proposal$key } from '@relay/ProposalCard_proposal.graphql'
import { ProposalCard_step$key } from '@relay/ProposalCard_step.graphql'
import { isFeminineObjectType } from '@shared/constants/proposalStepObjectType'
import useIsMobile from '@shared/hooks/useIsMobile'
import useIsTablet from '@shared/hooks/useIsTablet'
import convertIconToDs from '@shared/utils/convertIconToDs'
import stripHTML from '@shared/utils/stripHTML'
import { getProposalAuthorDisplayName } from '@utils/proposalAuthor'
import { parseAsInteger, useQueryState } from 'nuqs'
import * as React from 'react'
import { useIntl } from 'react-intl'
import { graphql, useFragment } from 'react-relay'

type Props = BoxProps & {
  proposal: ProposalCard_proposal$key
  step: ProposalCard_step$key
  format?: CardProps['format']
  primaryInfoTag?: React.ElementType
  active?: boolean
  isMapVisible?: boolean
  triggerRequirementModal: (id: string) => void
}

const PROPOSAL_FRAGMENT = graphql`
  fragment ProposalCard_proposal on Proposal @argumentDefinitions(isAuthenticated: { type: "Boolean!" }) {
    id
    title
    media {
      url
    }
    url
    body
    summary
    category {
      icon
      color
      categoryImage {
        image {
          url
        }
      }
    }
    comments {
      totalCountWithAnswers
    }
    author {
      username
      displayName
    }
    votes(stepId: $stepId, first: 0) {
      totalPointsCount
    }
    paperVotesTotalPointsCount(stepId: $stepId)
    status(step: $stepId) {
      name
      color
    }
    estimation
    isArchived
    form {
      usingIllustration
      usingCategories
      commentable
    }
    ...VoteButton_proposal @arguments(isAuthenticated: $isAuthenticated)
  }
`

const STEP_FRAGMENT = graphql`
  fragment ProposalCard_step on ProposalStep @argumentDefinitions(isAuthenticated: { type: "Boolean!" }) {
    id
    __typename
    votable
    budget
    votesRanking
    votesLimit
    votesMin
    voteThreshold
    form {
      objectType
    }
    ... on CollectStep {
      mainView
      private
    }
    ... on SelectionStep {
      project {
        firstCollectStep {
          mainView
        }
      }
    }
    allProposals: proposals {
      totalCount
    }
    ...VoteButton_step @arguments(isAuthenticated: $isAuthenticated)
  }
`

const STATUS_COLOR_MAP: Record<string, 'info' | 'infoGray' | 'success' | 'warning' | 'danger'> = {
  INFO: 'info',
  PRIMARY: 'info',
  SUCCESS: 'success',
  WARNING: 'warning',
  CAUTION: 'warning',
  DANGER: 'danger',
  DEFAULT: 'infoGray',
}

export const ProposalCard: React.FC<Props> = ({
  proposal: proposalKey,
  step: stepFragment,
  primaryInfoTag,
  active,
  isMapVisible = false,
  triggerRequirementModal,
  ...props
}) => {
  const proposal = useFragment(PROPOSAL_FRAGMENT, proposalKey)
  const step = useFragment(STEP_FRAGMENT, stepFragment)
  const isMobile = useIsMobile()
  const isTablet = useIsTablet()
  const intl = useIntl()
  const authorName = getProposalAuthorDisplayName(proposal.author)
  const { id, title, url, media, summary, body, category, form, status } = proposal
  const summaryOrBodyExcerpt = stripHTML((summary ?? body ?? '') as string) || ''

  const proposalCover = media?.url || category?.categoryImage?.image?.url
  const proposalIcon = category?.icon ? convertIconToDs(category?.icon) : undefined
  const proposalColor = category?.color || undefined

  const mainView =
    step.__typename === 'CollectStep'
      ? step.mainView
      : step.__typename === 'SelectionStep'
      ? step.project?.firstCollectStep?.mainView
      : undefined
  const defaultView = mainView === 'LIST' ? 'list' : 'grid'
  const [requestedView] = useQueryState('list_view', { defaultValue: defaultView })
  const listView = isMobile ? 'grid' : requestedView
  const [isMapShown] = useQueryState('map_shown', parseAsInteger)
  // Mobile and tablet grid, with or without the map: small vertical cards
  const isSmallCard = (isMobile || isTablet) && listView === 'grid'
  const variantSize = isSmallCard ? 'small' : 'medium'

  const isPrivate = step.__typename === 'CollectStep' && !!step.private
  const descriptionLineClamp = isMapShown !== 0 ? 3 : 4
  // In a step with a vote threshold, the action line is dedicated to the gauge (or its outcome) and the vote button
  const hasVoteThreshold = Boolean(step.votable) && (step.voteThreshold ?? 0) > 0
  const showArchivedState = proposal.isArchived
  const numericPointsCount = proposal.votes?.totalPointsCount ?? 0
  const paperPointsCount = proposal.paperVotesTotalPointsCount ?? 0
  const pointsTooltip =
    numericPointsCount + paperPointsCount > 0 ? (
      <>
        {intl.formatMessage({ id: 'numeric-points-count' }, { num: numericPointsCount })}
        {paperPointsCount > 0 && (
          <>
            <br />
            {intl.formatMessage({ id: 'paper-points-count' }, { num: paperPointsCount })}
          </>
        )}
      </>
    ) : null
  const pointsTag = (
    <Tag
      className="cap-proposal-card-points"
      variantColor="infoGray"
      transparent
      data-cy={`proposal-points-counter-${id}`}
      // First counter of the action line: starts at the edge of the title, without the tag's own padding.
      // A prop and not sx: the Tag sets its padding with the px prop, which overrides sx. Spread only when needed:
      // paddingLeft={undefined} would remove the padding too
      {...(step.votable ? {} : { paddingLeft: 0 })}
    >
      <Icon className="cap-proposal-card-points-icon" name={CapUIIcon.Trophy} />
      <Text>{numericPointsCount + paperPointsCount}</Text>
    </Tag>
  )

  const showComments = !!form?.commentable
  // Left-side counters: vote button, then budget, points or comments
  const hasLeftCounters = step.votable || step.budget !== null || !!step.votesRanking || showComments

  // Tablet list next to the map: no cover, the card only keeps its texts and action line
  const isCoverHidden = isTablet && listView === 'list' && isMapVisible
  const hasCover = !isCoverHidden && hasProposalCardImage(form)

  // Status and archived tags sit on the image, or above the title when the card has no image
  const statusLabel = status ? (
    <CardTagLabel overflow="hidden" textOverflow="ellipsis" whiteSpace="nowrap">
      {status.name}
    </CardTagLabel>
  ) : null
  const statusColor = status ? STATUS_COLOR_MAP[status.color] ?? 'infoGray' : 'infoGray'
  const statusSx = status?.color === 'INFO' ? { bg: 'blue.150', color: 'blue.800' } : undefined
  // An archived proposal shows its status in gray, next to the archived tag
  const archivedTags = showArchivedState ? (
    <>
      {status ? (
        <Tag className="cap-proposal-card-status-tag" variantColor="infoGray" minWidth={0}>
          {statusLabel}
        </Tag>
      ) : null}
      <Tag className="cap-proposal-card-archived-tag" variantColor="infoGray" flexShrink={0}>
        <CardTagLabel whiteSpace="nowrap">
          {intl.formatMessage(
            {
              id: 'front.proposal.archived-tag',
              defaultMessage: '{feminine, select, true {Archivée} other {Archivé}}',
            },
            { feminine: String(isFeminineObjectType(step.form?.objectType)) },
          )}
        </CardTagLabel>
      </Tag>
    </>
  ) : null

  const privateBadge = isPrivate ? (
    <CardRestricted
      variant="square"
      icon={CapUIIcon.EyeClose}
      srOnlyText={intl.formatMessage({ id: 'global.private' })}
      tooltipLabel={intl.formatMessage({ id: 'global.private' })}
    />
  ) : null

  return (
    <Card
      id={`proposal-${id}`}
      format={listView === 'grid' ? 'vertical' : 'horizontal'}
      hasButton={step?.votable}
      isArchived={showArchivedState}
      minWidth="unset"
      variantSize={variantSize}
      // The small card is capped at 290px by the DS: it fills its grid column instead
      {...(isSmallCard ? { maxWidth: 'none' } : {})}
      height={listView === 'list' ? 224 : '100%'}
      className={'cap-proposal-card' + (active ? ' active' : '')}
      // Hover state of the DS card. A prop and not sx: the card sets boxShadow="none", which overrides sx
      boxShadow={active ? CapUIShadow.Small : 'none'}
      {...props}
    >
      {hasCover ? (
        <CardCover
          className="cap-proposal-card-cover"
          alignSelf="stretch"
          maxWidth={listView === 'list' ? 288 : 'auto'}
          height="initial"
        >
          {privateBadge}
          {proposalCover ? (
            <CardCoverImage src={proposalCover} />
          ) : (
            <ProposalCoverPlaceholder icon={proposalIcon} color={proposalColor} />
          )}
          {showArchivedState ? (
            <Flex
              className="cap-proposal-card-archived-tags"
              position="absolute"
              left="xs"
              bottom={listView === 'grid' ? '-sm' : undefined}
              top={listView === 'grid' ? undefined : 'xs'}
              gap="xs"
              maxWidth="calc(100% - 16px)"
            >
              {archivedTags}
            </Flex>
          ) : status ? (
            <CardStatusTag
              className="cap-proposal-card-status-tag"
              variantColor={statusColor}
              maxWidth="calc(100% - 16px)"
              sx={statusSx}
            >
              {statusLabel}
            </CardStatusTag>
          ) : null}
        </CardCover>
      ) : (
        privateBadge
      )}
      <CardContent
        className="cap-proposal-card-content"
        primaryInfo={title}
        secondaryInfo={summaryOrBodyExcerpt}
        href={url}
        primaryInfoTag={primaryInfoTag ?? 'h2'}
        flex={1}
        sx={
          {
            '& .cap-card-primaryInfo': {
              overflow: 'hidden',
              display: '-webkit-box',
              WebkitLineClamp: 2,
              WebkitBoxOrient: 'vertical',
            },
            '& .cap-card-primaryInfo ~ div': {
              overflow: 'hidden',
              display: '-webkit-box',
              WebkitLineClamp: descriptionLineClamp,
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
      >
        {/* Without an image, the tags go above the title: CardContent renders its children after the title,
            so the row is moved first with `order` */}
        {!hasCover && (showArchivedState || status) ? (
          <Flex
            id={`proposal-card-status-tags-${id}`}
            className="cap-proposal-card-content-tags"
            order={-1}
            gap="xs"
            minWidth={0}
            maxWidth="100%"
            // Leaves room for the private badge, absolutely positioned at the top right of the card
            pr={isPrivate ? 'xl' : undefined}
          >
            {showArchivedState ? (
              archivedTags
            ) : status ? (
              <Tag className="cap-proposal-card-status-tag" variantColor={statusColor} minWidth={0} sx={statusSx}>
                {statusLabel}
              </Tag>
            ) : null}
          </Flex>
        ) : null}
        {/* The action line sticks to the bottom so it lines up across the cards of a grid row,
            and across gauges with a threshold */}
        <CardTagList
          id={`proposal-card-actions-${id}`}
          className="cap-proposal-card-actions"
          mt={listView === 'grid' || hasVoteThreshold ? 'auto' : undefined}
        >
          {hasVoteThreshold ? (
            <Flex align="center" width="100%" minHeight="32px">
              <VoteButton
                proposal={proposal}
                step={step}
                triggerRequirementModal={triggerRequirementModal}
                variantSize={variantSize}
              />
            </Flex>
          ) : (
            <Flex justifyContent="space-between" align="center" width="100%">
              {hasLeftCounters ? (
                <Flex align="center" gap="md" flexShrink={0}>
                  {step.votable ? (
                    <VoteButton
                      proposal={proposal}
                      step={step}
                      triggerRequirementModal={triggerRequirementModal}
                      variantSize={variantSize}
                    />
                  ) : null}
                  {step.budget !== null ? (
                    <Tag
                      className="cap-proposal-card-budget"
                      variantColor="infoGray"
                      transparent
                      {...(step.votable ? {} : { paddingLeft: 0 })}
                    >
                      <Icon className="cap-proposal-card-budget-icon" name={CapUIIcon.Budget} />
                      <Text>{proposal.estimation}€</Text>
                    </Tag>
                  ) : step.votesRanking ? (
                    pointsTooltip ? (
                      <Tooltip label={pointsTooltip}>{pointsTag}</Tooltip>
                    ) : (
                      pointsTag
                    )
                  ) : showComments ? (
                    <>
                      {/* The icon alone does not say what the number counts. The text stays outside the Tag:
                          Tag builds its title from its whole text content. */}
                      <span className="sr-only">
                        {intl.formatMessage(
                          { id: 'global.comments' },
                          { num: proposal.comments.totalCountWithAnswers },
                        )}
                      </span>
                      <Tag
                        className="cap-proposal-card-comments"
                        variantColor="infoGray"
                        transparent
                        flexShrink={0}
                        aria-hidden="true"
                        {...(step.votable ? {} : { paddingLeft: 0 })}
                      >
                        <Icon className="cap-proposal-card-comments-icon" name={CapUIIcon.BubbleO} />
                        <Text>{proposal.comments.totalCountWithAnswers}</Text>
                      </Tag>
                    </>
                  ) : null}
                </Flex>
              ) : null}
              {proposal?.author ? (
                <>
                  <span className="sr-only">{intl.formatMessage({ id: 'global.author' })}</span>
                  {/* No tooltipLabel: it made the tag a keyboard stop repeating the visible name, once per card.
                      Tag still sets a native title with the full name, for truncated names. */}
                  <Tag
                    className="cap-proposal-card-author"
                    variantColor="infoGray"
                    transparent
                    flex={1}
                    minWidth={0}
                    ml={hasLeftCounters ? 'md' : 0}
                    {...(hasLeftCounters ? {} : { paddingLeft: 0 })}
                  >
                    <Icon className="cap-proposal-card-author-icon" name={CapUIIcon.UserO} flexShrink={0} />
                    <Text overflow="hidden" textOverflow="ellipsis" whiteSpace="nowrap">
                      {authorName}
                    </Text>
                  </Tag>
                </>
              ) : null}
            </Flex>
          )}
        </CardTagList>
      </CardContent>
    </Card>
  )
}

export default ProposalCard
