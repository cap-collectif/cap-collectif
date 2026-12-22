import { Box, Button, CapUIFontWeight, CapUIIcon, Flex, Tag, useTheme } from '@cap-collectif/ui'
import { VoteStepListActions_proposalStep$key } from '@relay/VoteStepListActions_proposalStep.graphql'
import { useMatchMedia } from '@liinkiing/react-hooks'
import useIsTablet from '@shared/hooks/useIsTablet'
import { isFeminineObjectType } from '@shared/constants/proposalStepObjectType'
import { parseAsInteger, useQueryState } from 'nuqs'
import { useIntl } from 'react-intl'
import { graphql, useFragment } from 'react-relay'
import VoteStepFiltersModal from '../Filters/VoteStepFiltersModal'
import ListActionsQuickFilter, { QuickFilter } from './VoteStepQuickFilter'

/**
 * Toolbar layouts of a votable step, by window width (the toolbar is not shown on mobile):
 * - tablet (< 1200px, see useIsTablet): "Grille | Liste" with labels, "Filtrer", map toggle; sorts are only in "Filtrer"
 * - desktop (≥ 1200px): labelled quick sorts, "Grille | Liste" as icons, "Filtrer", map toggle
 * - wide desktop (≥ 1260px): same as desktop, with more space between quick sorts
 * Non-votable steps always use the desktop layout without quick sorts.
 */

interface ListViewButton {
  id: 'grid' | 'list'
  icon: CapUIIcon
  label: string
}

interface Props {
  step: VoteStepListActions_proposalStep$key
}

const FRAGMENT = graphql`
  fragment VoteStepListActions_proposalStep on ProposalStep {
    id
    __typename
    votable
    ... on CollectStep {
      mainView
      mapShownByDefault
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
    ...VoteStepQuickFilter_proposalStep
    form {
      objectType
      commentable
      isMapViewEnabled
      isGridViewEnabled
      isListViewEnabled
      usingCategories
      categories(order: ALPHABETICAL) {
        id
        name
      }
      usingThemes
    }
  }
`

const VoteStepListActions: React.FC<Props> = ({ step: stepKey }) => {
  const intl = useIntl()
  const isTablet = useIsTablet()
  const isWideDesktop = useMatchMedia('screen and (min-width: 1260px)')
  const { colors } = useTheme()

  const step = useFragment(FRAGMENT, stepKey)

  const viewStep =
    step.__typename === 'CollectStep'
      ? step
      : step.__typename === 'SelectionStep'
      ? step.project?.firstCollectStep
      : null
  const viewForm = viewStep?.form ?? step.form
  const hasMapView = viewForm?.isMapViewEnabled
  const hasGridView = viewForm?.isGridViewEnabled
  const hasListView = viewForm?.isListViewEnabled
  const hasBothViews = hasGridView && hasListView

  const defaultView = viewStep?.mainView === 'LIST' ? 'list' : hasGridView ? 'grid' : 'list'

  const mapShownByDefault = viewStep?.mapShownByDefault ?? true
  const [mapShown, setIsMapShown] = useQueryState('map_shown', parseAsInteger)
  const [listView, setListView] = useQueryState('list_view', { defaultValue: defaultView })
  const [, setIsMapExpanded] = useQueryState('map_expanded', parseAsInteger)
  const isMapShown = mapShown ?? (viewStep?.mainView === 'MAP' ? 1 : mapShownByDefault ? 1 : 0)
  const showQuickFilters = step.votable && !isTablet
  const showViewLabels = step.votable && isTablet

  const quickFilterButtons: QuickFilter[] = [
    {
      label: intl.formatMessage({ id: 'step.vote.list_actions.quick_filter.famous' }),
      filter: 'votes',
      icon: CapUIIcon.ThumbUpO,
    },
    // Sorting by comments is meaningless when comments are disabled on the form
    ...(step.form?.commentable
      ? [
          {
            label: intl.formatMessage({
              id: isFeminineObjectType(step.form?.objectType)
                ? 'step.vote.list_actions.quick_filter.comments_f'
                : 'step.vote.list_actions.quick_filter.comments',
            }),
            filter: 'comments',
            icon: CapUIIcon.BubbleO,
          },
        ]
      : []),
    {
      label: intl.formatMessage({ id: 'step.vote.list_actions.quick_filter.news' }),
      filter: 'last',
      icon: CapUIIcon.ClockO,
    },
  ]

  const listViewButtons = (): ListViewButton[] => [
    { id: 'grid', icon: CapUIIcon.GridO, label: intl.formatMessage({ id: 'step.vote.list_actions.view_btn.grid' }) },
    { id: 'list', icon: CapUIIcon.List, label: intl.formatMessage({ id: 'step.vote.list_actions.view_btn.list' }) },
  ]

  return (
    <Flex
      id="view-change-panel"
      flexGrow={step.votable ? 1 : 0}
      flexShrink={0}
      justify="space-between"
      align="stretch"
      height={40}
      gap="xl"
    >
      {showQuickFilters && (
        <Flex gap={isWideDesktop ? 'md' : 'xs'}>
          {quickFilterButtons.map((filter, index) => (
            <ListActionsQuickFilter key={`quick-filter-${index}`} quickFilterBtn={filter} step={step} />
          ))}
        </Flex>
      )}

      {hasBothViews && (
        <Flex direction="row">
          {listViewButtons().map(viewButton => (
            <Tag
              key={viewButton.id}
              id={viewButton.id === 'list' ? 'change-to-list-view' : undefined}
              variantColor="info"
              variantSize="medium"
              color={listView !== viewButton.id ? colors.infoMessage.text.infoGray : undefined}
              transparent={listView !== viewButton.id}
              label={viewButton.icon}
              aria-label={`Vue ${viewButton.label}`}
              fontWeight={CapUIFontWeight.Semibold}
              height="100%"
              justifyContent="center"
              tooltipLabel={viewButton.label}
              sx={{
                aspectRatio: showViewLabels ? 'none' : '1 / 1',
                cursor: 'pointer',
                '&:first-child': { borderTopRightRadius: 0, borderBottomRightRadius: 0 },
                '&:last-child': { borderTopLeftRadius: 0, borderBottomLeftRadius: 0 },
              }}
              onClick={() => setListView(viewButton.id)}
            >
              <Tag.LeftIcon name={viewButton.icon} />
              {showViewLabels && <Tag.Label>{viewButton.label}</Tag.Label>}
            </Tag>
          ))}
        </Flex>
      )}

      <VoteStepFiltersModal stepId={step.id} />

      {hasMapView && (hasGridView || hasListView) ? (
        <Button
          id="change-to-map-view"
          height="100%"
          variant="tertiary"
          variantColor="hierarchy"
          minWidth="160px"
          leftIcon={CapUIIcon.PinO}
          onClick={() => {
            setIsMapExpanded(0)
            setIsMapShown(isMapShown === 1 ? 0 : 1)
          }}
        >
          {isMapShown !== 0 ? intl.formatMessage({ id: 'map.hide' }) : intl.formatMessage({ id: 'map.display' })}
        </Button>
      ) : null}
    </Flex>
  )
}

export default VoteStepListActions
