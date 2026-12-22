import { AbstractCard, Box, Flex } from '@cap-collectif/ui'
import { useAppContext } from '@components/BackOffice/AppProvider/App.context'
import ParticipationWorkflow, {
  CONTRIBUTION_ID_URL_PARAM,
} from '@components/ParticipationWorkflow/ParticipationWorkflow'
import { VoteStepWebLayout_proposalStep$key } from '@relay/VoteStepWebLayout_proposalStep.graphql'
import { getContributionObjectTypeTranslationKey } from '@shared/constants/proposalStepObjectType'
import WYSIWYGRender from '@shared/form/WYSIWYGRender'
import useIsMobile from '@shared/hooks/useIsMobile'
import ProjectsListPlaceholder from '@shared/projectCard/ProjectsListSkeleton'
import { isWYSIWYGContentEmpty } from '@shared/utils/isWYSIWYGContentEmpty'
import { pxToRem } from '@shared/utils/pxToRem'
import { parseAsInteger, parseAsString, useQueryState, useQueryStates } from 'nuqs'
import * as React from 'react'
import { useIntl } from 'react-intl'
import { graphql, useFragment } from 'react-relay'
import { evalCustomCode } from 'src/app/custom-code'
import StepLinkedEvents from '../StepLinkedEvents'
import StepVoteMobileActions from './ListActions/VoteStepMobileActions'
import VoteStepMap from './Map/VoteStepMap'
import ProposalDrafts from './ProposalDrafts/ProposalDrafts'
import VoteStepListHeader from './VoteStepListHeader'
import VoteStepPrivateLogin from './VoteStepPrivateLogin'
import VoteStepProjectHeroStepInfo from './VoteStepProjectHeroStepInfo'
import VoteStepProposalsList from './VoteStepProposalsList'
import VoteStepUserInfos from './VoteStepUserInfos'

type Props = {
  customCode?: string
  hasMultipleSteps: boolean
  projectCustomCode?: string
  step: VoteStepWebLayout_proposalStep$key
}

const FRAGMENT = graphql`
  fragment VoteStepWebLayout_proposalStep on ProposalStep
  @argumentDefinitions(
    count: { type: "Int!" }
    orderBy: { type: "[ProposalOrder]" }
    userType: { type: "ID" }
    theme: { type: "ID" }
    category: { type: "ID" }
    district: { type: "ID" }
    status: { type: "ID" }
    state: { type: "ProposalsState" }
    geoBoundingBox: { type: "GeoBoundingBox" }
    term: { type: "String" }
    isAuthenticated: { type: "Boolean!" }
  ) {
    id
    __typename
    label
    state
    timeRange {
      startAt
      endAt
    }
    ...VoteStepProposalsList_proposalStep
      @arguments(
        count: $count
        term: $term
        orderBy: $orderBy
        userType: $userType
        theme: $theme
        category: $category
        district: $district
        status: $status
        state: $state
        geoBoundingBox: $geoBoundingBox
        isAuthenticated: $isAuthenticated
      )
    ...VoteStepMap_proposalStep
      @arguments(
        count: $count
        term: $term
        orderBy: $orderBy
        userType: $userType
        theme: $theme
        category: $category
        district: $district
        status: $status
        state: $state
        geoBoundingBox: $geoBoundingBox
      )
    ...VoteStepListHeader_proposalStep
    ...StepLinkedEvents_step
    linkedEvents: events(first: 0) {
      totalCount
    }
    id
    ... on CollectStep {
      mainView
      mapShownByDefault
      private
    }
    ... on SelectionStep {
      project {
        firstCollectStep {
          mainView
          mapShownByDefault
          form {
            isMapViewEnabled
            isGridViewEnabled
            isListViewEnabled
          }
        }
      }
    }
    ...VoteStepMobileActions_proposalStep
    ...VoteStepUserInfos_proposalStep
    ...ProposalDrafts_step
    body
    open
    votable
    form {
      id
      objectType
      contribuable
      isMapViewEnabled
      isGridViewEnabled
      isListViewEnabled
    }
  }
`

// Grid columns based on map visibility:
// - Mobile: always 1 column
// - Tablet: 2 columns without map, 1 column with map
// - Desktop: 3 columns without map, 2 columns with map
// minmax(0, 1fr) and not 1fr (minmax(auto, 1fr)): a card with unbreakable content (long status label) would
// otherwise widen its column, and every card of the list with it, beyond the page
const getTemplateColumns = (isMapVisible: boolean) => ({
  base: 'minmax(0, 1fr)',
  tablet: isMapVisible ? 'repeat(2, minmax(0, 1fr))' : 'repeat(3, minmax(0, 1fr))',
  desktop: isMapVisible ? 'repeat(2, minmax(0, 1fr))' : 'repeat(3, minmax(0, 1fr))',
})

export const VoteStepWebLayout: React.FC<Props> = ({
  step: stepKey,
  customCode,
  hasMultipleSteps,
  projectCustomCode,
}) => {
  const step = useFragment(FRAGMENT, stepKey)
  const intl = useIntl()
  const isMobile = useIsMobile()
  const { viewerSession } = useAppContext()

  const [voteContributionId, setVoteContributionId] = React.useState<string | null>(null)
  const [{ workflow, contributionId: proposalContributionId }, setProposalWorkflow] = useQueryStates(
    { workflow: parseAsString, [CONTRIBUTION_ID_URL_PARAM]: parseAsString },
    { history: 'push' },
  )
  const [showMapPlaceholder, setShowMapPlaceholder] = React.useState(true)
  const [selectedProposalId, setSelectedProposalId] = React.useState<string | null>(null)

  React.useEffect(() => {
    const handler = (event: CustomEvent<string | null>) => setSelectedProposalId(event.detail)
    window.addEventListener('proposal-selected', handler as EventListener)
    return () => window.removeEventListener('proposal-selected', handler as EventListener)
  }, [])

  const viewStep =
    step.__typename === 'CollectStep'
      ? step
      : step.__typename === 'SelectionStep'
      ? step.project?.firstCollectStep
      : null
  const viewForm = viewStep?.form ?? step.form
  const mapShownByDefault = viewStep?.mapShownByDefault ?? true
  const mapExpandedByDefault = viewStep?.mainView === 'MAP'
  const [mapShown] = useQueryState('map_shown', parseAsInteger)
  const [isMapExpanded] = useQueryState('map_expanded', parseAsInteger.withDefault(mapExpandedByDefault ? 1 : 0))
  const isMapShown = mapShown ?? (viewStep?.mainView === 'MAP' ? 1 : mapShownByDefault ? 1 : 0)
  // Mobile: map hidden by default, only shown when map_shown=1 explicitly in URL
  const [mobileMapShown] = useQueryState('map_shown', parseAsInteger)

  if (!step) return null

  const isMapOnlyView =
    isMapShown !== 0 &&
    (isMapExpanded || (viewForm?.isMapViewEnabled && !viewForm?.isGridViewEnabled && !viewForm?.isListViewEnabled))

  const isMobileMapVisible = isMobile && mobileMapShown === 1
  // Map shown next to the proposals list
  const isMapVisible = !!viewForm?.isMapViewEnabled && !isMobile && isMapShown !== 0

  // Private collect step: proposals are only visible to their authors and admins, so anonymous viewers must log in
  const isPrivateForAnonymous = step.__typename === 'CollectStep' && !!step.private && !viewerSession

  // The size of the filter block, including the padding. Bigger when the vote component is there
  const mapStickyPositionFromTop = step.votable ? 156 : 88
  // We add bottom padding, otherwise the map is fullsize minus its top position
  const mapHeight = `calc(100vh - ${pxToRem(mapStickyPositionFromTop + 24)})`

  React.useEffect(() => {
    evalCustomCode(customCode)
  }, [customCode])

  React.useEffect(() => {
    evalCustomCode(projectCustomCode)
  }, [projectCustomCode])
  const contributionId =
    step.__typename === 'CollectStep' && workflow !== null && proposalContributionId
      ? proposalContributionId
      : voteContributionId
  if (contributionId) {
    const returnUrl = new URL(window.location.href)
    returnUrl.searchParams.delete('workflow')
    returnUrl.searchParams.delete(CONTRIBUTION_ID_URL_PARAM)
    return <ParticipationWorkflow stepId={step.id} contributionId={contributionId} returnUrl={returnUrl.href} />
  }

  const triggerRequirementModal = (id: string) => {
    setVoteContributionId(id)
  }

  const triggerProposalWorkflow = (id: string) => {
    void setProposalWorkflow({ workflow: '', [CONTRIBUTION_ID_URL_PARAM]: id })
  }

  return (
    <Box backgroundColor="neutral-gray.50">
      {/* Desktop: the frieze overlaps the content by 32px (72px negative margin minus the hero's 40px bottom padding).
          It is not shown for a single-step project. */}
      <Box
        id="vote-step-body"
        maxWidth={pxToRem(1280)}
        width="100%"
        margin="auto"
        pt={[8, hasMultipleSteps ? pxToRem(32 + 48) : 'xxl']}
        pb={8}
        px={[4, 6]}
      >
        {/* Headings for screen reader navigation: the step name is already visible in the frieze and breadcrumb */}
        <h2 className="sr-only">{step.label}</h2>
        <Flex direction="column" gap={['md', 'xxl']}>
          {step.linkedEvents.totalCount > 0 ? (
            // Dates stay close to the events below them
            <Flex direction="column" gap="md">
              <VoteStepProjectHeroStepInfo state={step.state} timeRange={step.timeRange} />
              <StepLinkedEvents step={step} />
            </Flex>
          ) : (
            <VoteStepProjectHeroStepInfo state={step.state} timeRange={step.timeRange} />
          )}
          {!isWYSIWYGContentEmpty(step.body ?? undefined) && (
            <AbstractCard width="100%" border="none" backgroundColor="white">
              <WYSIWYGRender value={step.body} />
            </AbstractCard>
          )}
          <ProposalDrafts step={step} />
          {/* Toolbar and list share one item so the sticky toolbar stays within the list while scrolling.
              Desktop: -24px offsets the toolbar's own top padding, which it needs once stuck to the top. */}
          <Box id="vote-step-proposals-section" mt={['md', pxToRem(-24)]}>
            {!isMobile ? (
              // Above the card badges (private badge: absolute, zIndex 1), which would otherwise be painted
              // over the open votes basket and over the toolbar once stuck
              <Box position="sticky" top={0} zIndex={2} backgroundColor="neutral-gray.50" py="lg">
                <VoteStepListHeader step={step} onWorkflowTrigger={triggerProposalWorkflow} />
              </Box>
            ) : step.votable ? (
              <Box flex={`0 1 100%`} position="relative" minHeight={pxToRem(64)} pb={4}>
                <VoteStepUserInfos step={step} />
              </Box>
            ) : null}

            <h2 className="sr-only">
              {intl.formatMessage({
                id: `front.contribution.${getContributionObjectTypeTranslationKey(step.form?.objectType)}.back`,
              })}
            </h2>
            {isPrivateForAnonymous ? (
              <Box mb="md">
                <VoteStepPrivateLogin />
              </Box>
            ) : (
              <Box mb="md">
                <Flex id="vote-step-proposals-and-map" justifyContent="space-between" gap="lg">
                  {((!isMapExpanded && !isMobile) || isMobile) && !isMapOnlyView ? (
                    // minWidth 0: the list takes the width left by the map, whatever the width of its cards' content
                    <Box id="vote-step-proposals" flex="2 1 0" minWidth={0}>
                      <React.Suspense
                        fallback={
                          <Box width="100%">
                            <ProjectsListPlaceholder
                              count={10}
                              templateColumns={(() => {
                                const cols = getTemplateColumns(isMapVisible)
                                return [cols.base, cols.tablet, cols.desktop]
                              })()}
                              mt={0}
                            />
                          </Box>
                        }
                      >
                        <VoteStepProposalsList
                          step={step}
                          templateColumns={getTemplateColumns(isMapVisible)}
                          isMapVisible={isMapVisible}
                          triggerRequirementModal={triggerRequirementModal}
                          selectedId={selectedProposalId}
                          onSelectedIdChange={setSelectedProposalId}
                        />
                      </React.Suspense>
                    </Box>
                  ) : null}
                  {viewForm?.isMapViewEnabled && (isMapOnlyView || isMapShown !== 0) && !isMobile ? (
                    <Box
                      id="vote-step-map"
                      flex={isMapOnlyView ? '1 1 100%' : `0 1 ${pxToRem(395)}`}
                      position="sticky"
                      top={pxToRem(mapStickyPositionFromTop)}
                      height={mapHeight}
                    >
                      <VoteStepMap
                        step={step}
                        showMapPlaceholder={isMapOnlyView ? false : showMapPlaceholder}
                        removePlaceholderAndShowMap={() => setShowMapPlaceholder(false)}
                        onWorkflowTrigger={triggerProposalWorkflow}
                      />
                    </Box>
                  ) : null}
                </Flex>
              </Box>
            )}
            {viewForm?.isMapViewEnabled &&
            (isMapOnlyView || isMobileMapVisible) &&
            isMobile &&
            !isPrivateForAnonymous ? (
              <Box
                id="vote-step-mobile-map"
                position="fixed"
                top={0}
                left={0}
                right={0}
                bottom="72px"
                zIndex={999}
                backgroundColor="white"
              >
                <VoteStepMap
                  step={step}
                  showMapPlaceholder={false}
                  removePlaceholderAndShowMap={() => {}}
                  onWorkflowTrigger={triggerProposalWorkflow}
                />
              </Box>
            ) : null}
          </Box>
        </Flex>
      </Box>
      {isMobile && <StepVoteMobileActions step={step} onWorkflowTrigger={triggerProposalWorkflow} />}
    </Box>
  )
}
export default VoteStepWebLayout
