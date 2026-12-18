import 'server-only'

import workflowQuery from '@relay/ParticipationWorkflowModalQuery.graphql'
import type {
  ParticipationWorkflowModalQuery$data,
  ParticipationWorkflowModalQuery$variables,
} from '@relay/ParticipationWorkflowModalQuery.graphql'
import { fromGlobalId } from '@shared/utils/fromGlobalId'
import { cookies } from 'next/headers'
import type { Locale } from 'types'
import { ssrGraphqlWithLocale } from './ssr-graphql-with-locale'

export type HomepageVoiceWorkflow = {
  data: ParticipationWorkflowModalQuery$data
  variables: ParticipationWorkflowModalQuery$variables
}

export async function loadHomepageVoiceWorkflow(
  searchParams: Record<string, string | string[]>,
  voiceStepId: string | undefined,
  isAuthenticated: boolean,
  locale: Locale,
): Promise<HomepageVoiceWorkflow | null> {
  const { workflow, stepId, contributionId } = searchParams
  if (workflow === undefined || !voiceStepId || stepId !== voiceStepId || typeof contributionId !== 'string')
    return null
  if (fromGlobalId(contributionId).type !== 'VocalContribution') return null

  const participantToken = isAuthenticated ? null : cookies().get('CapcoParticipant')?.value
  if (!isAuthenticated && !participantToken) return null

  const variables = { homepageVoice: true, stepId, contributionId, isAuthenticated, participantToken }
  const data = await ssrGraphqlWithLocale<ParticipationWorkflowModalQuery$data>(workflowQuery, variables, { locale })
  if (!data?.vocalContribution || !data.step) return null
  const contributor = isAuthenticated ? data.viewer : data.participant
  if (data.vocalContribution.completionStatus === 'COMPLETED' && contributor?.consentInternalCommunication) return null

  return { variables, data }
}
