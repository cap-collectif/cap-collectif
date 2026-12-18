import { Box } from '@cap-collectif/ui'
import * as React from 'react'
import { Suspense } from 'react'
import { createPortal } from 'react-dom'
import ModalSkeleton from './ModalSkeleton'
import ParticipationWorkflowModal from './ParticipationWorkflowModal'
import type { ParticipationWorkflowModalQuery$variables } from '@relay/ParticipationWorkflowModalQuery.graphql'

type Props = {
  stepId: string
  contributionId: string
  returnUrl?: string
  homepageVariables?: ParticipationWorkflowModalQuery$variables
}

export const CONTRIBUTION_ID_URL_PARAM = 'contributionId'

const ParticipationWorkflow: React.FC<Props> = ({ stepId, contributionId, returnUrl, homepageVariables }) => {
  return createPortal(
    <Box width="100%" height="100vh" position="absolute" top={0} left={0}>
      <Suspense fallback={<ModalSkeleton />}>
        <ParticipationWorkflowModal
          stepId={stepId}
          contributionId={contributionId}
          returnUrl={returnUrl}
          homepageVariables={homepageVariables}
        />
      </Suspense>
    </Box>,
    document.body,
  )
}

export default ParticipationWorkflow
