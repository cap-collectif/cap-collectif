import { useContributionTracking } from './useContributionTracking'
import { FieldInput, FormControl } from '@cap-collectif/form'
import { Box, Button, CapInputSize, FormLabel } from '@cap-collectif/ui'
import CookieMonster from '@shared/utils/CookieMonster'
import moment from 'moment'
import * as React from 'react'
import { useFormContext } from 'react-hook-form'
import { useIntl } from 'react-intl'
import { useCompleteRequirementStep } from './useCompleteRequirementStep'
import { HideBackArrowLayout } from './ModalLayoutHeader'
import { mutationErrorToast } from '~/components/Utils/MutationErrorToast'
import { useUpdateParticipantMutation } from '~/mutations/UpdateParticipantMutation'
import { useUpdateProfilePersonalDataMutation } from '~/mutations/UpdateProfilePersonalDataMutation'
import ModalLayout from './ModalLayout'
import { FormValues as WorkflowFormValues } from './ParticipationWorkflowModal'
import { useSelector } from 'react-redux'
import type { GlobalState } from '~/types'

type FormValues = Pick<WorkflowFormValues, 'birthday'>

type Props = {
  optional?: boolean
  hideGoBackArrow: boolean
}

const BirthdayRequirementModal: React.FC<Props> = ({ hideGoBackArrow, optional = false }) => {
  const track = useContributionTracking('birthday')
  const { completeStep, isCompleting } = useCompleteRequirementStep(['DateOfBirthRequirement'])
  const intl = useIntl()
  const isAuthenticated = useSelector((state: GlobalState) => !!state.user.user)
  const updateParticipantMutation = useUpdateParticipantMutation()
  const updateProfilePersonalDataMutation = useUpdateProfilePersonalDataMutation()
  const isLoading = updateParticipantMutation.isLoading || updateProfilePersonalDataMutation.isLoading || isCompleting

  const { control, handleSubmit, setFocus, setError } = useFormContext<FormValues>()

  React.useEffect(() => {
    const timeout = setTimeout(() => {
      setFocus('birthday')
    }, 100)
    return () => clearTimeout(timeout)
  }, [setFocus])

  const updateUser = (dateOfBirth: string | null) => {
    const input = {
      dateOfBirth,
    }
    updateProfilePersonalDataMutation.commit({
      variables: {
        input,
      },
      onCompleted: async (response, errors) => {
        if (errors?.length || response.updateProfilePersonalData?.errorCode) {
          track('error')
          return mutationErrorToast(intl)
        }
        track('requirement_validated')
        completeStep()
      },
      onError: () => {
        track('error')
        return mutationErrorToast(intl)
      },
    })
  }

  const updateParticipant = (dateOfBirth: string | null) => {
    const input = {
      dateOfBirth,
      token: CookieMonster.getParticipantCookie(),
    }
    updateParticipantMutation.commit({
      variables: {
        input,
      },
      onCompleted: (response, errors) => {
        if (errors?.length || response.updateParticipant?.validationErrors) {
          track('error')
          return mutationErrorToast(intl)
        }
        track('requirement_validated')
        completeStep()
      },
      onError: () => {
        track('error')
        return mutationErrorToast(intl)
      },
    })
  }

  const onSubmit = (values: FormValues) => {
    const dateOfBirth =
      values.birthday && moment(values.birthday).isValid()
        ? moment(values.birthday).format(isAuthenticated ? 'YYYY-MM-DD' : 'YYYY-MM-DDTHH:mm')
        : null
    if (!dateOfBirth && !optional) {
      setError('birthday', { type: 'required', message: intl.formatMessage({ id: 'fill-field' }) })
      return
    }
    if (isAuthenticated) {
      updateUser(dateOfBirth)
      return
    }
    updateParticipant(dateOfBirth)
  }

  return (
    <>
      <ModalLayout
        optional={optional}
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
        title={intl.formatMessage({ id: 'participation-workflow.birthday' })}
        info={optional ? undefined : intl.formatMessage({ id: 'participation-workflow.birthday_helptext' })}
      >
        <Box as="form" width="100%" onSubmit={handleSubmit(onSubmit, () => track('error'))}>
          <FormControl name="birthday" control={control} isRequired={!optional}>
            <FormLabel
              fontWeight={[400, 600]}
              htmlFor="birthday"
              label={intl.formatMessage({ id: 'form.label_date_of_birth' })}
            />
            <FieldInput
              id="birthday"
              name="birthday"
              control={control}
              type="date"
              max={moment().format('YYYY-MM-DD')}
              variantSize={CapInputSize.Md}
              variantColor="hierarchy"
              placeholder={intl.formatMessage({ id: 'date.placeholder' })}
            />
          </FormControl>
          <Button variantSize="big" justifyContent="center" width="100%" type="submit" isLoading={isLoading}>
            {intl.formatMessage({ id: 'global.continue' })}
          </Button>
        </Box>
      </ModalLayout>
    </>
  )
}

export default BirthdayRequirementModal
