import { useContributionTracking } from './useContributionTracking'
import { FieldInput, FormControl } from '@cap-collectif/form'
import { Box, Button, CapInputSize, FormLabel } from '@cap-collectif/ui'
import CookieMonster from '@shared/utils/CookieMonster'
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

type FormValues = Pick<WorkflowFormValues, 'address' | 'realAddress'>

type Props = {
  optional?: boolean
  hideGoBackArrow: boolean
}

const AddressRequirementModal: React.FC<Props> = ({ hideGoBackArrow, optional = false }) => {
  const track = useContributionTracking('address')
  const { completeStep, isCompleting } = useCompleteRequirementStep(['PostalAddressRequirement'])
  const intl = useIntl()
  const isAuthenticated = useSelector((state: GlobalState) => !!state.user.user)

  const updateParticipantMutation = useUpdateParticipantMutation()
  const updateProfilePersonalDataMutation = useUpdateProfilePersonalDataMutation()
  const isLoading = updateParticipantMutation.isLoading || updateProfilePersonalDataMutation.isLoading || isCompleting

  const { control, handleSubmit, setValue, setFocus, setError } = useFormContext<FormValues>()

  React.useEffect(() => {
    const timeout = setTimeout(() => {
      setFocus('address')
    }, 100)
    return () => clearTimeout(timeout)
  }, [setFocus])

  const updateUser = (address: string | null) => {
    const input = {
      postalAddress: address,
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

  const updateParticipant = (address: string | null) => {
    const input = {
      postalAddress: address,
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
    const isEmpty = !values.address
    const address = optional && isEmpty ? null : JSON.stringify([values.realAddress])

    if (!(optional && isEmpty) && !values.realAddress) {
      track('error')
      setError('address', {
        type: 'value',
        message: intl.formatMessage({
          id: 'fill-address-error',
        }),
      })
      return
    }

    if (isAuthenticated) {
      updateUser(address)
      return
    }

    updateParticipant(address)
  }

  return (
    <>
      <ModalLayout
        optional={optional}
        onClose={() => {}}
        title={intl.formatMessage({ id: 'participation-workflow.address' })}
        info={optional ? undefined : intl.formatMessage({ id: 'participation-workflow.address_helptext' })}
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
      >
        <Box as="form" width="100%" onSubmit={handleSubmit(onSubmit, () => track('error'))}>
          <FormControl name="address" control={control} isRequired={!optional}>
            <FormLabel
              fontWeight={[400, 600]}
              htmlFor="address"
              label={intl.formatMessage({ id: 'form.label-postal-Address' })}
            />
            <FieldInput
              id="address"
              name="address"
              required={!optional}
              control={control}
              type="address"
              getAddress={add => {
                setValue('realAddress', add)
              }}
              variantSize={CapInputSize.Md}
              variantColor="hierarchy"
              placeholder={intl.formatMessage({ id: 'searchbar.placeholder' })}
              width="100%"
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

export default AddressRequirementModal
