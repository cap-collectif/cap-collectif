import { useCallback, useState } from 'react'
import { fetchQuery, graphql, useRelayEnvironment } from 'react-relay'
import { useSelector } from 'react-redux'
import type { GlobalState } from '~/types'
import type { VocalContributionModalQuery } from '~relay/VocalContributionModalQuery.graphql'
import VocalContributionDialog from './VocalContributionDialog'
import { addVocalContribution } from './vocalContributionApi'
import type { UploadConfig } from './vocalContributionApi'

const QUERY = graphql`
  query VocalContributionModalQuery {
    vocalContributionStep {
      id
      url
    }
  }
`

type Props = {
  uploadConfig: UploadConfig
  onParticipationWorkflowRequired: (stepId: string, contributionId: string, needsConsent: boolean) => void
}

export default function VocalContributionModal(props: Props) {
  const isAuthenticated = useSelector((state: GlobalState) => state.user.user) !== null
  const environment = useRelayEnvironment()
  const [step, setStep] = useState<{ id: string; url: string } | null>(null)

  const loadStep = useCallback(() => {
    const request = fetchQuery<VocalContributionModalQuery>(environment, QUERY, {}).subscribe({
      next: data => setStep(data.vocalContributionStep ?? null),
      error: () => setStep(null),
    })
    return () => request.unsubscribe()
  }, [environment])

  return (
    <VocalContributionDialog
      {...props}
      isAuthenticated={isAuthenticated}
      step={step}
      submit={addVocalContribution}
      onOpen={loadStep}
    />
  )
}
