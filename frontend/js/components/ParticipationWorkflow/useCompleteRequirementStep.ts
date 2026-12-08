import { useMultiStepModal } from '@cap-collectif/ui'
import { useIntl } from 'react-intl'
import { useSelector } from 'react-redux'
import type { GlobalState } from '~/types'
import CookieMonster from '@shared/utils/CookieMonster'
import { mutationErrorToast } from '~/components/Utils/MutationErrorToast'
import { useUpdateParticipantRequirementMutation } from '~/mutations/UpdateParticipantRequirement'
import { useUpdateRequirementMutation } from '~/mutations/UpdateRequirementMutation'
import { useParticipationWorkflow } from './ParticipationWorkflowContext'

export const useCompleteRequirementStep = (types: string[]) => {
  const { optionalRequirements = [] } = useParticipationWorkflow()
  const isAuthenticated = useSelector((state: GlobalState) => !!state.user.user)
  const { goToNextStep } = useMultiStepModal()
  const intl = useIntl()
  const userMutation = useUpdateRequirementMutation()
  const participantMutation = useUpdateParticipantRequirementMutation()

  const completeStep = () => {
    const values = optionalRequirements
      .filter(r => types.includes(r.__typename))
      .map(r => ({ requirementId: r.id, value: false }))
    if (!values.length) {
      goToNextStep()
      return
    }
    const callbacks = {
      onCompleted: (_response, errors) => (errors?.length ? mutationErrorToast(intl) : goToNextStep()),
      onError: () => mutationErrorToast(intl),
    }
    if (isAuthenticated) {
      userMutation.commit({ variables: { input: { values } }, ...callbacks })
    } else {
      participantMutation.commit({
        variables: { input: { values, participantToken: CookieMonster.getParticipantCookie() } },
        ...callbacks,
      })
    }
  }
  return { completeStep, isCompleting: userMutation.isLoading || participantMutation.isLoading }
}
