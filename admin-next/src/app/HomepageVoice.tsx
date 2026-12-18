'use client'

import { toast } from '@cap-collectif/ui'
import Workflow from '@components/ParticipationWorkflow/ParticipationWorkflow'
import type { HomepageVoiceAddMutation } from '@relay/HomepageVoiceAddMutation.graphql'
import type { ParticipationWorkflowModalQuery$variables } from '@relay/ParticipationWorkflowModalQuery.graphql'
import { ParticipantEmailValidationContext } from '@shared/hooks/useValidateParticipantEmail'
import { useEffect, useState } from 'react'
import { useIntl } from 'react-intl'
import { graphql, useMutation } from 'react-relay'
import Recorder from '../../../frontend/js/components/VocalContribution/VocalContributionDialog'
import { getVocalMutationError } from '../../../frontend/js/components/VocalContribution/vocalContributionUpload'
import type { VocalSubmission } from '../../../frontend/js/components/VocalContribution/vocalContributionUpload'
import { validateHomepageParticipantEmail } from './server/validate-homepage-participant-email'

const uploadConfig = { uploadUrl: '/api/voice-messages' }
const voiceToasts = ['your-participation-is-confirmed', 'thank-you-you-are-subscribed-to-newsletter']
const ADD_VOICE = graphql`
  mutation HomepageVoiceAddMutation($input: AddVocalContributionInput!) {
    addVocalContribution(input: $input) {
      contributionId
      shouldTriggerParticipationWorkflow
      shouldTriggerConsentInternalCommunication
      completionStatus
      participantToken
    }
  }
`

export default function HomepageVoice({
  isAuthenticated,
  step,
  homepageUrl,
  workflow,
}: {
  isAuthenticated: boolean
  step: { id: string; url: string }
  homepageUrl: string
  workflow?: ParticipationWorkflowModalQuery$variables
}) {
  const intl = useIntl()
  const [addVoice] = useMutation<HomepageVoiceAddMutation>(ADD_VOICE)
  const [canRenderWorkflow, setCanRenderWorkflow] = useState(false)

  useEffect(() => {
    if (workflow) setCanRenderWorkflow(true)
  }, [workflow])

  useEffect(() => {
    const url = new URL(window.location.href)
    const variant = 'success'
    const message = voiceToasts.find(message => url.searchParams.get('toast') === JSON.stringify({ variant, message }))
    if (!message) return

    url.searchParams.delete('toast')
    window.history.replaceState(window.history.state, '', url)
    toast({ variant, content: intl.formatMessage({ id: message }) })
  }, [intl])

  const submit = (vocalId: string, participantToken: string | null) =>
    new Promise<VocalSubmission>((resolve, reject) => {
      addVoice({
        variables: { input: { vocalId, participantToken } },
        onCompleted: (response, errors) => {
          if (errors?.length || !response.addVocalContribution) reject(getVocalMutationError(errors?.[0]))
          else resolve(response.addVocalContribution)
        },
        onError: error => reject(getVocalMutationError(error)),
      })
    })

  const startWorkflow = (stepId: string, contributionId: string) => {
    const url = new URL(homepageUrl, window.location.origin)
    url.searchParams.set('workflow', '')
    url.searchParams.set('stepId', stepId)
    url.searchParams.set('contributionId', contributionId)
    window.location.assign(url)
  }

  if (workflow) {
    return canRenderWorkflow ? (
      <ParticipantEmailValidationContext.Provider value={validateHomepageParticipantEmail}>
        <Workflow
          stepId={workflow.stepId}
          contributionId={workflow.contributionId}
          returnUrl={homepageUrl}
          homepageVariables={workflow}
        />
      </ParticipantEmailValidationContext.Provider>
    ) : null
  }

  return (
    <Recorder
      uploadConfig={uploadConfig}
      isAuthenticated={isAuthenticated}
      step={step}
      homepageUrl={homepageUrl}
      submit={submit}
      onParticipationWorkflowRequired={startWorkflow}
    />
  )
}
