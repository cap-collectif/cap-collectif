import {
  Button,
  CapUIFontSize,
  CapUIFontWeight,
  CapUIIcon,
  CapUIIconSize,
  CapUILineHeight,
  Card,
  CardContent,
  CardCover,
  CardCoverImage,
  Divider,
  Flex,
  Icon,
  Text,
  useTheme,
} from '@cap-collectif/ui'
import { useAppContext } from '@components/BackOffice/AppProvider/App.context'
import ProposalCoverPlaceholder from '@components/FrontOffice/ProposalCard/ProposalCoverPlaceholder'
import { hasProposalCardImage } from '@components/FrontOffice/ProposalCard/hasProposalCardImage'
import convertIconToDs from '@shared/utils/convertIconToDs'
import { ProposalDraftsQuery as ProposalDraftsQueryType } from '@relay/ProposalDraftsQuery.graphql'
import { ProposalDrafts_step$data, ProposalDrafts_step$key } from '@relay/ProposalDrafts_step.graphql'
import { ProposalDraftsUnpublishedPaginationQuery } from '@relay/ProposalDraftsUnpublishedPaginationQuery.graphql'
import { ProposalDrafts_unpublished$key } from '@relay/ProposalDrafts_unpublished.graphql'
import { getContributionObjectTypeTranslationKey } from '@shared/constants/proposalStepObjectType'
import CookieMonster from '@shared/utils/CookieMonster'
import { pxToRem } from '@shared/utils/pxToRem'
import * as React from 'react'
import { useIntl } from 'react-intl'
import { graphql, useFragment, useLazyLoadQuery, usePaginationFragment } from 'react-relay'
import ProposalFormModal from '../ProposalForm/ProposalFormModal'

type Props = {
  step: ProposalDrafts_step$key
}

const FRAGMENT = graphql`
  fragment ProposalDrafts_step on ProposalStep {
    id
    __typename
    timeRange {
      isOpen
    }
    form {
      id
      objectType
      usingIllustration
      usingCategories
      ...ProposalFormModal_proposalForm
    }
  }
`

const QUERY = graphql`
  query ProposalDraftsQuery(
    $stepId: ID!
    $isAuthenticated: Boolean!
    $shouldLoadUnpublished: Boolean!
    $participantToken: String
    $emailToken: String
  ) {
    step: node(id: $stepId) {
      ... on CollectStep {
        viewerProposalDrafts @include(if: $isAuthenticated) {
          edges {
            node {
              id
              title
              url
              notPublishedReason
              media {
                url
              }
              category {
                icon
                color
              }
              ...ProposalFormModal_proposal
            }
          }
        }
        ...ProposalDrafts_unpublished
          @arguments(participantToken: $participantToken, emailToken: $emailToken)
          @include(if: $shouldLoadUnpublished)
      }
    }
  }
`

const UNPUBLISHED_FRAGMENT = graphql`
  fragment ProposalDrafts_unpublished on CollectStep
  @argumentDefinitions(
    count: { type: "Int", defaultValue: 100 }
    cursor: { type: "String" }
    participantToken: { type: "String" }
    emailToken: { type: "String" }
  )
  @refetchable(queryName: "ProposalDraftsUnpublishedPaginationQuery") {
    viewerProposalsUnpublished(
      first: $count
      after: $cursor
      participantToken: $participantToken
      emailToken: $emailToken
    ) @connection(key: "ProposalDrafts_viewerProposalsUnpublished", filters: ["participantToken", "emailToken"]) {
      edges {
        node {
          id
          title
          url
          notPublishedReason
          media { url }
          category { icon color }
          ...ProposalFormModal_proposal
        }
      }
    }
  }
`

type ProposalDraftsListProps = {
  stepId: string
  isAuthenticated: boolean
  participantToken?: string | null
  emailToken?: string | null
  proposalForm: NonNullable<ProposalDrafts_step$data['form']>
  fetchKey: number
}

const getPendingProposalUrl = (url: string, emailToken?: string | null): string => {
  if (!emailToken) return url

  const hashIndex = url.indexOf('#')
  const hash = hashIndex === -1 ? '' : url.slice(hashIndex)
  const withoutHash = hashIndex === -1 ? url : url.slice(0, hashIndex)
  const queryIndex = withoutHash.indexOf('?')
  const path = queryIndex === -1 ? withoutHash : withoutHash.slice(0, queryIndex)
  const params = new URLSearchParams(queryIndex === -1 ? '' : withoutHash.slice(queryIndex + 1))
  params.set('token', emailToken)
  return `${path}?${params.toString()}${hash}`
}

const ProposalDraftsList: React.FC<ProposalDraftsListProps> = ({
  stepId,
  isAuthenticated,
  participantToken,
  emailToken,
  proposalForm,
  fetchKey,
}) => {
  const intl = useIntl()
  const { colors } = useTheme()
  const [selectedProposal, setSelectedProposal] = React.useState<any>(null)
  const [isEditModalOpen, setIsEditModalOpen] = React.useState(false)
  const shouldLoadUnpublished = isAuthenticated || !!participantToken || !!emailToken

  const data = useLazyLoadQuery<ProposalDraftsQueryType>(
    QUERY,
    {
      stepId,
      isAuthenticated,
      shouldLoadUnpublished,
      participantToken: participantToken ?? undefined,
      emailToken: emailToken ?? undefined,
    },
    {
      fetchPolicy: fetchKey ? 'network-only' : 'store-and-network',
      fetchKey,
    },
  )

  const { data: unpublishedData, loadNext, hasNext, isLoadingNext } = usePaginationFragment<
    ProposalDraftsUnpublishedPaginationQuery,
    ProposalDrafts_unpublished$key
  >(UNPUBLISHED_FRAGMENT, shouldLoadUnpublished ? data?.step ?? null : null)

  if (!data?.step || !shouldLoadUnpublished) return null

  const drafts = data.step.viewerProposalDrafts?.edges || []
  const unpublished = unpublishedData?.viewerProposalsUnpublished?.edges || []
  const awaitingModeration = unpublished.filter(edge => edge?.node?.notPublishedReason === 'WAITING_MODERATION')
  const awaitingConfirmation = unpublished.filter(edge => edge?.node?.notPublishedReason !== 'WAITING_MODERATION')
  const objectType = getContributionObjectTypeTranslationKey(proposalForm.objectType)
  const hasImage = hasProposalCardImage(proposalForm)

  if (drafts.length === 0 && unpublished.length === 0) return null

  const renderProposals = (proposals: typeof drafts, moderated = false) => (
    <Flex wrap="wrap" gap="md">
      {proposals.map(edge => {
        if (!edge?.node) return null
        const draft = edge.node
        return (
          <Card
            key={draft.id}
            id={`proposal-draft-card-${draft.id}`}
            className="cap-proposal-draft-card"
            tabIndex={0}
            hasButton
            format="horizontal"
            width={pxToRem(320)}
            maxWidth="100%"
            sx={{ alignItems: 'flex-start!important' }}
          >
            {hasImage ? (
              <CardCover width={pxToRem(100)} height={pxToRem(66)}>
                {draft.media?.url ? (
                  <CardCoverImage src={draft.media.url} />
                ) : (
                  <ProposalCoverPlaceholder
                    icon={draft.category?.icon ? convertIconToDs(draft.category.icon) : undefined}
                    color={draft.category?.color}
                  />
                )}
              </CardCover>
            ) : null}
            <CardContent primaryInfo={draft.title} gap={0}>
              {moderated ? (
                <Button
                  as="a"
                  href={getPendingProposalUrl(draft.url, isAuthenticated ? undefined : emailToken)}
                  variant="link"
                  p={0}
                  fontWeight={CapUIFontWeight.Normal}
                  sx={{ color: `${colors.text.secondary}!important` }}
                >
                  {intl.formatMessage({ id: `admin.proposal.moderation.publication.view-${objectType}` })}
                </Button>
              ) : (
                <Button
                  variant="link"
                  p={0}
                  fontWeight={CapUIFontWeight.Normal}
                  sx={{ color: `${colors.text.secondary}!important` }}
                  onClick={() => {
                    setSelectedProposal(draft)
                    setIsEditModalOpen(true)
                  }}
                >
                  {intl.formatMessage({ id: `front.contribution.${objectType}.keep-editing` })}
                </Button>
              )}
            </CardContent>
          </Card>
        )
      })}
    </Flex>
  )

  return (
    <Flex direction="column" gap="md">
      {drafts.length > 0 && (
        <>
          <Flex alignItems="center" lineHeight={CapUILineHeight.Normal} gap={2}>
            <Icon name={CapUIIcon.Lock} size={CapUIIconSize.Sm} lineHeight={CapUILineHeight.Normal} alignSelf="center" />
            <Text as="h4" fontSize={CapUIFontSize.BodyRegular} fontWeight={600} lineHeight={CapUILineHeight.Normal}>
              {intl.formatMessage({ id: `front.contribution.${objectType}.your-drafts` })}
            </Text>
            <Text fontSize={CapUIFontSize.BodySmall} color="text.secondary" lineHeight={CapUILineHeight.Normal}>
              {intl.formatMessage({ id: 'global.draft.only_visible_by_you' })}
            </Text>
            <Divider flex={1}> </Divider>
          </Flex>
          {renderProposals(drafts)}
        </>
      )}
      {awaitingModeration.length > 0 && (
        <>
          <Flex alignItems="center" lineHeight={CapUILineHeight.Normal} gap={2}>
            <Icon name={CapUIIcon.Lock} size={CapUIIconSize.Sm} lineHeight={CapUILineHeight.Normal} alignSelf="center" />
            <Text as="h4" fontSize={CapUIFontSize.BodyRegular} fontWeight={600} lineHeight={CapUILineHeight.Normal}>
              {intl.formatMessage({ id: 'front.contribution.your-awaiting-moderation' }, { objectType })}
            </Text>
            <Text fontSize={CapUIFontSize.BodySmall} color="text.secondary" lineHeight={CapUILineHeight.Normal}>
              {intl.formatMessage({ id: 'global.draft.only_visible_by_you' })}
            </Text>
            <Divider flex={1}> </Divider>
          </Flex>
          {renderProposals(awaitingModeration, true)}
        </>
      )}
      {awaitingConfirmation.length > 0 && (
        <>
          <Flex alignItems="center" lineHeight={CapUILineHeight.Normal} gap={2}>
            <Icon name={CapUIIcon.Lock} size={CapUIIconSize.Sm} lineHeight={CapUILineHeight.Normal} alignSelf="center" />
            <Text as="h4" fontSize={CapUIFontSize.BodyRegular} fontWeight={600} lineHeight={CapUILineHeight.Normal}>
              {intl.formatMessage({ id: 'front.proposal.awaiting-moderation' })}
            </Text>
            <Divider flex={1}> </Divider>
          </Flex>
          {renderProposals(awaitingConfirmation)}
        </>
      )}

      {hasNext && (
        <Button variant="link" onClick={() => loadNext(100)} disabled={isLoadingNext}>
          {intl.formatMessage({ id: 'global.more' })}
        </Button>
      )}

      {isEditModalOpen && selectedProposal && (
        <ProposalFormModal
          mode="edit"
          proposal={selectedProposal}
          proposalForm={proposalForm}
          stepId={stepId}
          onClose={() => {
            setIsEditModalOpen(false)
            setSelectedProposal(null)
          }}
        />
      )}
    </Flex>
  )
}

const ProposalDrafts: React.FC<Props> = ({ step: stepKey }) => {
  const step = useFragment(FRAGMENT, stepKey)
  const { viewerSession } = useAppContext()
  const [fetchKey, setFetchKey] = React.useState(0)
  React.useEffect(() => {
    const refresh = () => setFetchKey(key => key + 1)
    window.addEventListener('proposal-personal-list-refresh', refresh)
    return () => window.removeEventListener('proposal-personal-list-refresh', refresh)
  }, [])
  const isAuthenticated = viewerSession !== null
  const participantToken =
    isAuthenticated || typeof window === 'undefined' ? undefined : CookieMonster.getParticipantCookie()
  const emailToken =
    typeof window === 'undefined' ? undefined : new URLSearchParams(window.location.search).get('token') ?? undefined

  // Only CollectStep has viewerProposalDrafts
  if (step.__typename !== 'CollectStep') return null
  if (!step.form) return null
  // Don't display drafts section when step is closed
  if (!step.timeRange.isOpen) return null

  return (
    <React.Suspense fallback={null}>
      <ProposalDraftsList
        stepId={step.id}
        isAuthenticated={isAuthenticated}
        participantToken={participantToken}
        emailToken={emailToken}
        proposalForm={step.form}
        fetchKey={fetchKey}
      />
    </React.Suspense>
  )
}

export default ProposalDrafts
