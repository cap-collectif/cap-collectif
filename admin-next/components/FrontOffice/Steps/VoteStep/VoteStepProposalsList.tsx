import { Box, Flex, Grid, Spinner } from '@cap-collectif/ui'
import * as React from 'react'
import InfiniteScroll from 'react-infinite-scroller'
import { graphql, usePaginationFragment } from 'react-relay'
import { VoteStepProposalsList_proposalStep$key } from '@relay/VoteStepProposalsList_proposalStep.graphql'
import ProposalCard from '@components/FrontOffice/ProposalCard/ProposalCard'
import VoteStepEmptyList from './VoteStepEmptyList'
import { useQueryState } from 'nuqs'
import { exportLatLngBounds } from '@utils/leaflet'
import ProjectsListPlaceholder from '@shared/projectCard/ProjectsListSkeleton'
import { VOTE_STEP_PROPOSALS_COUNT } from './VoteStep.queries'
import useIsMobile from '@shared/hooks/useIsMobile'
import useIsTablet from '@shared/hooks/useIsTablet'
import { useAnnounceResults } from './VoteStepResultsAnnouncer'
import useVoteStepQueryFilters from './Filters/useVoteStepQueryFilters'
import { differsFromDefaultFilters } from './Filters/utils'

type TemplateColumns = {
  base: string
  tablet: string
  desktop: string
}

type Props = {
  step: VoteStepProposalsList_proposalStep$key
  templateColumns: TemplateColumns
  isMapVisible?: boolean
  triggerRequirementModal: (id: string) => void
  selectedId: string | null
  onSelectedIdChange: (id: string | null) => void
}

const PROPOSALS_FRAGMENT = graphql`
  fragment VoteStepProposalsList_proposalStep on ProposalStep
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
    isAuthenticated: { type: "Boolean!" }
  )
  @refetchable(queryName: "VoteStepWebLayoutQuery") {
    id
    __typename
    ... on CollectStep {
      mainView
    }
    ... on SelectionStep {
      project {
        firstCollectStep {
          mainView
        }
      }
    }
    form {
      objectType
    }
    defaultSort
    defaultState
    proposals(
      first: $count
      after: $cursor
      orderBy: $orderBy
      userType: $userType
      theme: $theme
      category: $category
      district: $district
      status: $status
      geoBoundingBox: $geoBoundingBox
      term: $term
      state: $state
    )
      @connection(
        key: "ProposalsList_proposals"
        filters: ["term", "orderBy", "userType", "theme", "category", "district", "status", "state", "geoBoundingBox"]
      ) {
      totalCount
      edges {
        node {
          id
          votes(stepId: $stepId, first: 0) {
            totalCount
            totalPointsCount
          }
          ...ProposalCard_proposal @arguments(isAuthenticated: $isAuthenticated)
        }
      }
    }
    ...ProposalCard_step @arguments(isAuthenticated: $isAuthenticated)
  }
`

export const VoteStepProposalsList: React.FC<Props> = ({
  step: stepKey,
  templateColumns,
  isMapVisible,
  triggerRequirementModal,
  selectedId,
  onSelectedIdChange,
}) => {
  const { data, refetch, loadNext, hasNext, isLoadingNext } = usePaginationFragment(PROPOSALS_FRAGMENT, stepKey)
  const isMobile = useIsMobile()
  const isTablet = useIsTablet()

  const { filters, setFilters, defaultFilters } = useVoteStepQueryFilters({
    defaultSort: data.defaultSort,
    defaultState: data.defaultState,
  })
  const { latlngBounds, sort, term, category, theme, status, state, userType, district } = filters
  const announceResults = useAnnounceResults()
  const resultsConnection = data?.proposals
  // Only the filters of the proposals query: the other URL values do not change the results
  const filtersKey = JSON.stringify([sort, term, category, theme, status, state, userType, district, latlngBounds])
  const lastAnnounced = React.useRef<{ filtersKey: string; connection: unknown } | null>(null)

  // Announces the number of results once per filters change, with the data fetched for these filters:
  // the URL changes before the new data arrives, and loading the next page keeps the same filters.
  React.useEffect(() => {
    if (typeof resultsConnection?.totalCount !== 'number') return
    const last = lastAnnounced.current
    if (last && (last.filtersKey === filtersKey || last.connection === resultsConnection)) return
    lastAnnounced.current = { filtersKey, connection: resultsConnection }
    announceResults(resultsConnection.totalCount)
  }, [announceResults, filtersKey, resultsConnection])
  const mainView =
    data.__typename === 'CollectStep'
      ? data.mainView
      : data.__typename === 'SelectionStep'
      ? data.project?.firstCollectStep?.mainView
      : undefined
  const defaultView = mainView === 'LIST' ? 'list' : 'grid'
  const [requestedView] = useQueryState('list_view', { defaultValue: defaultView })
  const listView = isMobile ? 'grid' : requestedView
  const [isMapShown] = useQueryState('map_shown')

  const debounceTimerRef = React.useRef<NodeJS.Timeout | null>(null)
  const hasMountedRef = React.useRef(false)

  const handlerMouseOver = (id: string, content: string | null) => {
    if (id === selectedId) return
    window.dispatchEvent(new CustomEvent('proposal-card-hover', { detail: content }))
  }

  React.useEffect(() => {
    if (latlngBounds === null) return
    if (debounceTimerRef.current) {
      clearTimeout(debounceTimerRef.current)
    }

    debounceTimerRef.current = setTimeout(() => {
      const geoBoundingBox = exportLatLngBounds(latlngBounds)
      if (geoBoundingBox) {
        refetch({ geoBoundingBox, count: VOTE_STEP_PROPOSALS_COUNT, cursor: null }, { fetchPolicy: 'network-only' })
      }
    }, 500)

    return () => {
      if (debounceTimerRef.current) {
        clearTimeout(debounceTimerRef.current)
      }
    }
  }, [latlngBounds, refetch])

  const scrollToSelectedCard = React.useCallback((card: HTMLDivElement | null) => {
    card?.scrollIntoView({ behavior: 'smooth', block: 'center' })
  }, [])

  // The map shows every proposal, the list only the pages loaded so far: load the next pages until the card of the
  // selected proposal is there. It scrolls into view as soon as it is rendered
  const isSelectedCardLoaded = !selectedId || !!data.proposals?.edges?.some(edge => edge?.node.id === selectedId)
  React.useEffect(() => {
    if (isMobile || isSelectedCardLoaded || !hasNext || isLoadingNext) return
    loadNext(VOTE_STEP_PROPOSALS_COUNT)
  }, [isMobile, isSelectedCardLoaded, hasNext, isLoadingNext, loadNext])

  // Reset selection when map is hidden or list view changes
  React.useEffect(() => {
    if (!hasMountedRef.current) {
      hasMountedRef.current = true
      return
    }
    onSelectedIdChange(null)
  }, [isMapShown, listView, onSelectedIdChange])

  const proposalsLength = data?.proposals?.edges?.length
  const sortedEdges = React.useMemo(() => {
    const edges = data.proposals?.edges ?? []
    if (!['votes', 'least-votes', 'points', 'least-points'].includes(sort)) return edges

    const isPointsSort = sort.includes('points')
    const isAscending = sort.startsWith('least')
    return [...edges].sort((first, second) => {
      const firstCount = isPointsSort ? first.node.votes?.totalPointsCount ?? 0 : first.node.votes?.totalCount ?? 0
      const secondCount = isPointsSort ? second.node.votes?.totalPointsCount ?? 0 : second.node.votes?.totalCount ?? 0
      return (firstCount - secondCount) * (isAscending ? 1 : -1)
    })
  }, [sort, data.proposals?.edges])

  // A search or filter without results empties a list the page may be scrolled into: scroll back to the top of the
  // list, toolbar included, so that the "no results" message is visible
  const isEmpty = !!data.proposals && !proposalsLength
  React.useEffect(() => {
    if (isMobile || !isEmpty) return
    const section = document.getElementById('vote-step-proposals-section')
    if (section && section.getBoundingClientRect().top < 0)
      section.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }, [isMobile, isEmpty])

  const gridTemplateColumns =
    listView === 'grid' ? [templateColumns.base, templateColumns.tablet, templateColumns.desktop] : 'minmax(0, 1fr)'

  if (!data.proposals) {
    return <ProjectsListPlaceholder count={10} templateColumns={gridTemplateColumns} mt={0} />
  }

  return proposalsLength ? (
    <InfiniteScroll
      initialLoad={false}
      hasMore={hasNext && !isLoadingNext}
      loadMore={() => loadNext(VOTE_STEP_PROPOSALS_COUNT)}
    >
      {/* A list, so that screen readers announce the number of proposals and allow skipping them */}
      <Grid
        role="list"
        id="proposals-list"
        className="cap-vote-step-proposals-list"
        templateColumns={gridTemplateColumns}
        gap={isTablet ? 'md' : 'lg'}
        justifyItems="stretch"
      >
        {sortedEdges.map(({ node }) => (
          <Box
            role="listitem"
            className="cap-vote-step-proposals-list-item"
            key={node.id}
            ref={node.id === selectedId ? scrollToSelectedCard : undefined}
            onMouseEnter={() => handlerMouseOver(node.id, node.id)}
            onMouseLeave={() => handlerMouseOver(node.id, null)}
          >
            <ProposalCard
              proposal={node}
              step={data}
              primaryInfoTag="h3"
              minWidth="unset"
              active={node.id === selectedId}
              isMapVisible={isMapVisible}
              triggerRequirementModal={triggerRequirementModal}
            />
          </Box>
        ))}
      </Grid>
      {isLoadingNext && (
        <Flex justify="center" mt="lg">
          <Spinner />
        </Flex>
      )}
    </InfiniteScroll>
  ) : (
    <VoteStepEmptyList
      objectType={data.form?.objectType}
      hasActiveFilters={differsFromDefaultFilters(filters, defaultFilters)}
      onResetFilters={() => setFilters(null)}
    />
  )
}
export default VoteStepProposalsList
