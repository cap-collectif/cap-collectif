import { Box, CapUIIcon, Flex } from '@cap-collectif/ui'
import { VoteStepMobileActions_proposalStep$key } from '@relay/VoteStepMobileActions_proposalStep.graphql'
import { parseAsInteger, useQueryState } from 'nuqs'
import { useState } from 'react'
import { useIntl } from 'react-intl'
import { graphql, useFragment } from 'react-relay'
import VoteStepMobileFiltersModal from '../Filters/VoteStepMobileFiltersModal'
import ProposalFormModal from '../ProposalForm/ProposalFormModal'
import VoteStepMobileVotesModal from '../VotesPopup/VoteStepMobileVotesModal'
import StepVoteMobileActionBtn from './VoteStepMobileActionBtn'

type ActiveAction = 'search' | 'collect' | 'vote' | 'map' | null

interface Props {
  step: VoteStepMobileActions_proposalStep$key
  onWorkflowTrigger?: (contributionId: string) => void
}

const FRAGMENT = graphql`
  fragment VoteStepMobileActions_proposalStep on ProposalStep {
    id
    __typename
    votable
    allProposals: proposals {
      totalCount
    }
    form {
      isMapViewEnabled
      isGridViewEnabled
      isListViewEnabled
      contribuable
      ...ProposalFormModal_proposalForm
    }
    ... on SelectionStep {
      project {
        firstCollectStep {
          form {
            isMapViewEnabled
            isGridViewEnabled
            isListViewEnabled
          }
        }
      }
    }
    ...VoteStepMobileVotesModal_proposalStep
  }
`

const StepVoteMobileActions: React.FC<Props> = ({ step: stepKey, onWorkflowTrigger }) => {
  const intl = useIntl()
  const step = useFragment(FRAGMENT, stepKey)
  const isCollectStep = step.__typename === 'CollectStep'
  const viewForm = step.__typename === 'SelectionStep' ? step.project?.firstCollectStep?.form : step.form
  const [activeAction, setActiveAction] = useState<ActiveAction>(null)

  // Mobile: map hidden by default, shown when map_shown=1
  const [isMapShown, setIsMapShown] = useQueryState('map_shown', parseAsInteger)
  const isMapVisible = isMapShown === 1

  const handleActionClick = (action: ActiveAction) => {
    if (action === 'map') {
      setIsMapShown(isMapVisible ? null : 1)
    }
    if (action == 'vote') {
      setActiveAction(prev => (prev === action ? null : action))
    } else {
      setActiveAction(null)
    }
  }

  return (
    <Box
      position="fixed"
      zIndex={1000}
      bottom={0}
      left={0}
      width="100%"
      backgroundColor="white"
      borderTop="1px solid"
      borderColor="neutral-gray.150"
      px="xs"
      py="sm"
    >
      <Flex id="view-change-panel" width="100%">
        <VoteStepMobileFiltersModal
          stepId={step.id}
          proposalsCount={step.allProposals?.totalCount ?? 0}
          onButtonClick={() => handleActionClick('search')}
          onModalClose={() => setActiveAction(null)}
        />
        {step.form && isCollectStep && (
          <ProposalFormModal
            mode="create"
            disabled={!step.form.contribuable}
            proposalForm={step.form}
            stepId={step.id}
            onButtonClick={() => handleActionClick('collect')}
            onWorkflowTrigger={onWorkflowTrigger}
          />
        )}
        {step.votable && (
          <VoteStepMobileVotesModal
            step={step}
            isActive={activeAction === 'vote'}
            onButtonClick={() => handleActionClick('vote')}
            onClose={() => setActiveAction(null)}
          />
        )}
        {viewForm?.isMapViewEnabled && (viewForm.isGridViewEnabled !== false || viewForm.isListViewEnabled !== false) && (
          <StepVoteMobileActionBtn
            id={isMapVisible ? 'change-to-list-view' : 'change-to-map-view'}
            icon={isMapVisible ? CapUIIcon.GridO : CapUIIcon.PinO}
            onClick={() => handleActionClick('map')}
          >
            {isMapVisible
              ? intl.formatMessage({ id: 'step.vote.list-actions.thumbnail' })
              : intl.formatMessage({ id: 'global.card' })}
          </StepVoteMobileActionBtn>
        )}
      </Flex>
    </Box>
  )
}

export default StepVoteMobileActions
