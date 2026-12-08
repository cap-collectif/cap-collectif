import { useContributionTracking } from './useContributionTracking'
import { formatRequirementMessage } from '@shared/utils/requirementsMessages'
import React from 'react'
import ModalLayout from './ModalLayout'
import { Box, Button, Text, useMultiStepModal } from '@cap-collectif/ui'
import { FieldInput, FormControl } from '@cap-collectif/form'
import { useIntl } from 'react-intl'
import { useFormContext } from 'react-hook-form'
import { useUpdateParticipantRequirementMutation } from '~/mutations/UpdateParticipantRequirement'
import CookieMonster from '@shared/utils/CookieMonster'
import { useUpdateRequirementMutation } from '~/mutations/UpdateRequirementMutation'
import { mutationErrorToast } from '~/components/Utils/MutationErrorToast'
import { FormValues as WorkflowFormValues } from './ParticipationWorkflowModal'
import { HideBackArrowLayout } from './ModalLayoutHeader'
import { useSelector } from 'react-redux'
import type { GlobalState } from '~/types'

type FormValues = Pick<WorkflowFormValues, 'checkboxes'>

type CheckboxRequirement = {
  optional: boolean
  isMeetingTheRequirement: boolean
  viewerMeetsTheRequirement: any
  participantMeetsTheRequirement: any
  __typename: string
  id?: string
  label?: string
  participantValue?: string
  viewerValue?: string
}

type Props = {
  checkboxes: Array<CheckboxRequirement>
  hideGoBackArrow: boolean
}

type Requirement = { requirementId: string; value: boolean }

const CheckboxesRequirementModal: React.FC<Props> = ({ checkboxes, hideGoBackArrow }) => {
  const track = useContributionTracking('checkboxes')
  const intl = useIntl()
  const allOptional = checkboxes.every(requirement => requirement.optional)
  const isAuthenticated = useSelector((state: GlobalState) => !!state.user.user)
  const { goToNextStep } = useMultiStepModal()
  const updateParticipantRequirementMutation = useUpdateParticipantRequirementMutation()
  const updateRequirementMutation = useUpdateRequirementMutation()

  const isLoading = updateParticipantRequirementMutation.isLoading || updateRequirementMutation.isLoading

  const { control, handleSubmit, setError } = useFormContext<FormValues>()

  const buttonRef = React.useRef(null)

  React.useEffect(() => {
    if (buttonRef.current) {
      buttonRef.current.focus()
    }
  }, [])

  const updateUser = (values: Requirement[]) => {
    const input = {
      values,
    }
    updateRequirementMutation.commit({
      variables: {
        input,
      },
      onCompleted: (response, errors) => {
        if (errors && errors.length > 0) {
          track('error')
          return mutationErrorToast(intl)
        }
        track('requirement_validated')
        goToNextStep()
      },
      onError: () => {
        track('error')
        return mutationErrorToast(intl)
      },
    })
  }

  const updateParticipant = (values: Requirement[]) => {
    const input = {
      values,
      participantToken: CookieMonster.getParticipantCookie(),
    }
    updateParticipantRequirementMutation.commit({
      variables: {
        input,
      },
      onCompleted: (response, errors) => {
        if (errors && errors.length > 0) {
          track('error')
          return mutationErrorToast(intl)
        }
        track('requirement_validated')
        goToNextStep()
      },
      onError: () => {
        track('error')
        return mutationErrorToast(intl)
      },
    })
  }

  const onSubmit = ({ checkboxes: choices }: FormValues) => {
    const unchecked = checkboxes.filter(requirement => !requirement.optional && !choices?.[requirement.id])
    if (unchecked.length) {
      unchecked.forEach(requirement => {
        setError(`checkboxes.${requirement.id}`, {
          type: 'required',
          message: formatRequirementMessage(intl, 'front.participation.required-checkbox'),
        })
      })
      return
    }

    const values = checkboxes.map(requirement => ({
      requirementId: requirement.id,
      value: !!choices?.[requirement.id],
    }))

    if (isAuthenticated) {
      updateUser(values)
      return
    }
    updateParticipant(values)
  }

  return (
    <>
      <ModalLayout
        optional={allOptional}
        header={
          hideGoBackArrow
            ? ({ intl, onClose, goBackCallback, logo, isMobile, optional }) => (
                <HideBackArrowLayout
                  optional={optional}
                  intl={intl}
                  onClose={onClose}
                  goBackCallback={goBackCallback}
                  logo={logo}
                  isMobile={isMobile}
                />
              )
            : null
        }
        onClose={() => {}}
        title={intl.formatMessage({ id: 'youre-almost-there' })}
        info={
          allOptional ? undefined : intl.formatMessage({ id: 'the-project-owner-needs-you-to-accept-these-conditions' })
        }
      >
        <Box as="form" width="100%" onSubmit={handleSubmit(onSubmit, () => track('error'))}>
          {!allOptional && (
            <Text mb={0} fontWeight={400}>
              {formatRequirementMessage(intl, 'check-the-checkboxes', {
                num: checkboxes.filter(r => !r.optional).length,
              })}
            </Text>
          )}
          {checkboxes.map(requirement => {
            return (
              <FormControl mb={0} name={`checkboxes.${requirement.id}`} control={control} key={requirement.id}>
                <FieldInput
                  id={`checkboxes.${requirement.id}`}
                  name={`checkboxes.${requirement.id}`}
                  control={control}
                  type="checkbox"
                >
                  <Text mb={0} fontWeight={400}>
                    {requirement.label}
                    {requirement.optional &&
                      !allOptional &&
                      ` ${intl.formatMessage({ id: 'global.optional', defaultMessage: 'facultatif' })}`}
                  </Text>
                </FieldInput>
              </FormControl>
            )
          })}
          <Button
            ref={buttonRef}
            variantSize="big"
            justifyContent="center"
            width="100%"
            type="submit"
            mt={4}
            isLoading={isLoading}
          >
            {intl.formatMessage({ id: 'global.continue' })}
          </Button>
        </Box>
      </ModalLayout>
    </>
  )
}

export default CheckboxesRequirementModal
