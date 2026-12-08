import { useContributionTracking } from './useContributionTracking'
import { FieldInput, FormControl } from '@cap-collectif/form'
import { Box, Button, CapInputSize, FormLabel } from '@cap-collectif/ui'
import { useSelector } from 'react-redux'
import type { GlobalState } from '~/types'
import CookieMonster from '@shared/utils/CookieMonster'
import { mutationErrorToast } from '~/components/Utils/MutationErrorToast'
import { ONLY_NUMBER_REGEX } from '@shared/utils/validators'
import React from 'react'
import { useFormContext } from 'react-hook-form'
import { useIntl } from 'react-intl'
import ModalLayout from './ModalLayout'
import { useCompleteRequirementStep } from './useCompleteRequirementStep'
import { HideBackArrowLayout } from './ModalLayoutHeader'
import { useUpdateParticipantMutation } from '~/mutations/UpdateParticipantMutation'
import { useUpdateProfilePersonalDataMutation } from '~/mutations/UpdateProfilePersonalDataMutation'
import { FormValues as WorkflowFormValues } from './ParticipationWorkflowModal'

type FormValues = Pick<WorkflowFormValues, 'zipCode'>

type Props = {
  optional?: boolean
  hideGoBackArrow: boolean
}

const ZIP_CODE_LENGTH = 5

const ZipCodeRequirement: React.FC<Props> = ({ hideGoBackArrow, optional = false }) => {
  const track = useContributionTracking('zip_code')
  const { completeStep, isCompleting } = useCompleteRequirementStep(['ZipCodeRequirement'])
  const intl = useIntl()
  const isAuthenticated = useSelector((state: GlobalState) => !!state.user.user)
  const updateParticipantMutation = useUpdateParticipantMutation()
  const updateProfilePersonalDataMutation = useUpdateProfilePersonalDataMutation()
  const isLoading = updateParticipantMutation.isLoading || updateProfilePersonalDataMutation.isLoading || isCompleting

  const { control, handleSubmit, setFocus } = useFormContext<FormValues>()

  React.useEffect(() => {
    const timeout = setTimeout(() => {
      setFocus('zipCode')
    }, 100)
    return () => clearTimeout(timeout)
  }, [setFocus])

  const updateUser = (zipCode: string | null) => {
    const input = {
      zipCode,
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

  const updateParticipant = (zipCode: string | null) => {
    const input = {
      zipCode,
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
    const zipCode = values.zipCode?.toString() || null
    if (isAuthenticated) {
      updateUser(zipCode)
    } else {
      updateParticipant(zipCode)
    }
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
        title={intl.formatMessage({ id: 'participation-workflow.zipCode' })}
        info={optional ? undefined : intl.formatMessage({ id: 'participation-workflow.zipCode_helptext' })}
      >
        <Box as="form" width="100%" onSubmit={handleSubmit(onSubmit, () => track('error'))}>
          <FormControl name="zipCode" control={control} isRequired={!optional}>
            <FormLabel fontWeight={[400, 600]} htmlFor="zipCode" label={intl.formatMessage({ id: 'user_zipCode' })} />
            <FieldInput
              id="zipCode"
              name="zipCode"
              control={control}
              type="text"
              variantSize={CapInputSize.Md}
              variantColor="hierarchy"
              placeholder="75100"
              maxLength={ZIP_CODE_LENGTH}
              rules={{
                pattern: {
                  value: ONLY_NUMBER_REGEX,
                  message: intl.formatMessage({
                    id: 'field-must-contains-number',
                  }),
                },
                validate: {
                  exact: v =>
                    (optional && !v) ||
                    v?.length === ZIP_CODE_LENGTH ||
                    intl.formatMessage({ id: 'characters-required' }, { length: ZIP_CODE_LENGTH }),
                },
              }}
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

export default ZipCodeRequirement
