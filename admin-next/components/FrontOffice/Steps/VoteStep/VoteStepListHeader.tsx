import { Box, Flex } from '@cap-collectif/ui'
import { VoteStepListHeader_proposalStep$key } from '@relay/VoteStepListHeader_proposalStep.graphql'
import { pxToRem } from '@shared/utils/pxToRem'
import * as React from 'react'
import { graphql, useFragment } from 'react-relay'
import VoteStepSearchBar from './Filters/VoteStepSearchBar'
import VoteStepListActions from './ListActions/VoteStepListActions'
import ProposalFormModal from './ProposalForm/ProposalFormModal'
import VoteStepUserInfos from './VoteStepUserInfos'

type Props = {
  step: VoteStepListHeader_proposalStep$key
  onWorkflowTrigger?: (contributionId: string) => void
}

const FRAGMENT = graphql`
  fragment VoteStepListHeader_proposalStep on ProposalStep {
    id
    __typename
    votable
    allProposals: proposals {
      totalCount
    }
    form {
      contribuable
      objectType
      ...ProposalFormModal_proposalForm
    }
    ...VoteStepListActions_proposalStep
    ...VoteStepUserInfos_proposalStep
  }
`

const VoteStepListHeader: React.FC<Props> = ({ step: stepKey, onWorkflowTrigger }) => {
  const step = useFragment(FRAGMENT, stepKey)
  const isCollectStep = step.__typename === 'CollectStep'

  return (
    // Stretched so the vote block ends level with the toolbar
    <Flex id="vote-step-list-header" gap="lg" width="100%" align="stretch">
      <Box minWidth="0" flex="2 1 0">
        <Flex
          id="vote-step-list-header-toolbar"
          gap={step.votable ? 'lg' : 'xl'}
          width="100%"
          // Follows the vote block when its text wraps, so both stay aligned at the bottom
          height="100%"
          justifyContent={step.votable ? 'space-between' : undefined}
          alignItems="stretch"
          direction={!step.votable ? 'row' : 'column'}
        >
          <Flex gap="md" alignItems="stretch" justifyContent="flex-start" flexGrow={1} flexShrink={0}>
            {step.form && isCollectStep ? (
              <ProposalFormModal
                mode="create"
                disabled={!step.form.contribuable}
                proposalForm={step.form}
                stepId={step.id}
                onWorkflowTrigger={onWorkflowTrigger}
              />
            ) : null}
            <VoteStepSearchBar proposalsCount={step.allProposals?.totalCount ?? 0} objectType={step.form?.objectType} />
          </Flex>
          <VoteStepListActions step={step} />
        </Flex>
      </Box>
      {step.votable ? (
        // Flex container: the closed vote block stretches to the header height
        <Flex id="vote-step-list-header-user-infos" flex={`0 0 min(32%, ${pxToRem(395)})`} position="relative">
          <VoteStepUserInfos step={step} />
        </Flex>
      ) : null}
    </Flex>
  )
}

export default VoteStepListHeader
