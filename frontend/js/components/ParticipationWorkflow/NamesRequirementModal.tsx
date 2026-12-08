import { useContributionTracking } from './useContributionTracking'
import { formatRequirementMessage } from '@shared/utils/requirementsMessages'
import { FieldInput, FormControl } from '@cap-collectif/form'
import { Box, Button, CapInputSize, FormLabel } from '@cap-collectif/ui'
import CookieMonster from '@shared/utils/CookieMonster'
import * as React from 'react'
import { useFormContext } from 'react-hook-form'
import { useIntl } from 'react-intl'
import { HideBackArrowLayout } from './ModalLayoutHeader'
import { mutationErrorToast } from '~/components/Utils/MutationErrorToast'
import { useUpdateParticipantMutation } from '~/mutations/UpdateParticipantMutation'
import { useUpdateProfilePersonalDataMutation } from '~/mutations/UpdateProfilePersonalDataMutation'
import ModalLayout from './ModalLayout'
import { FormValues as WorkflowFormValues } from './ParticipationWorkflowModal'
import { useSelector } from 'react-redux'
import type { GlobalState } from '~/types'
import { useCompleteRequirementStep } from './useCompleteRequirementStep'

type FormValues = Pick<WorkflowFormValues, 'firstname' | 'lastname' | 'usageFirstname' | 'usageLastname'>
type Props = {
  hideGoBackArrow: boolean
  showFirstname: boolean
  showLastname: boolean
  firstnameReadOnly?: boolean
  lastnameReadOnly?: boolean
  firstnameOptional?: boolean
  lastnameOptional?: boolean
  showUsageFirstname?: boolean
  showUsageLastname?: boolean
}

const NamesRequirementModal: React.FC<Props> = ({
  hideGoBackArrow,
  showFirstname,
  showLastname,
  firstnameReadOnly = false,
  lastnameReadOnly = false,
  firstnameOptional = false,
  lastnameOptional = false,
  showUsageFirstname = false,
  showUsageLastname = false,
}) => {
  const track = useContributionTracking('names')
  const intl = useIntl()
  const fields: Array<{ name: keyof FormValues; show: boolean; optional: boolean; type: string; label: string }> = [
    {
      name: 'firstname',
      show: showFirstname,
      optional: firstnameOptional,
      type: 'FirstnameRequirement',
      label: showUsageFirstname
        ? formatRequirementMessage(intl, 'global.requirements.first-names')
        : intl.formatMessage({ id: 'form.label_firstname' }),
    },
    {
      name: 'usageFirstname',
      show: showUsageFirstname,
      optional: true,
      type: 'UsageFirstnameRequirement',
      label: formatRequirementMessage(intl, 'front.participation.usage-firstname'),
    },
    {
      name: 'lastname',
      show: showLastname,
      optional: lastnameOptional,
      type: 'LastnameRequirement',
      label: showUsageLastname
        ? formatRequirementMessage(intl, 'global.requirements.family-name')
        : intl.formatMessage({ id: 'form.label_lastname' }),
    },
    {
      name: 'usageLastname',
      show: showUsageLastname,
      optional: true,
      type: 'UsageLastnameRequirement',
      label: formatRequirementMessage(intl, 'front.participation.usage-lastname'),
    },
  ].filter(field => field.show) as Array<{
    name: keyof FormValues
    show: boolean
    optional: boolean
    type: string
    label: string
  }>
  const allOptional = fields.every(field => field.optional)
  const { completeStep, isCompleting } = useCompleteRequirementStep(fields.map(field => field.type))
  const isAuthenticated = useSelector((state: GlobalState) => !!state.user.user)
  const updateParticipantMutation = useUpdateParticipantMutation()
  const updateProfilePersonalDataMutation = useUpdateProfilePersonalDataMutation()
  const isLoading = updateParticipantMutation.isLoading || updateProfilePersonalDataMutation.isLoading || isCompleting
  const { control, handleSubmit, setFocus } = useFormContext<FormValues>()
  const firstField = fields[0]?.name

  React.useEffect(() => {
    const timeout = setTimeout(() => {
      if (firstField) setFocus(firstField)
    }, 100)
    return () => clearTimeout(timeout)
  }, [setFocus, firstField])

  const onSubmit = (values: FormValues) => {
    const input = Object.fromEntries(
      fields.map(field => [field.name, values[field.name] || null]),
    ) as Partial<FormValues>
    if (isAuthenticated) {
      updateProfilePersonalDataMutation.commit({
        variables: { input },
        onCompleted: (response, errors) => {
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
    } else {
      updateParticipantMutation.commit({
        variables: { input: { ...input, token: CookieMonster.getParticipantCookie() } },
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
  }

  return (
    <ModalLayout
      optional={allOptional}
      header={
        hideGoBackArrow
          ? ({ intl, onClose, goBackCallback, logo, isMobile, optional }) => (
              <HideBackArrowLayout
                intl={intl}
                onClose={onClose}
                goBackCallback={goBackCallback}
                logo={logo}
                isMobile={isMobile}
                optional={optional}
              />
            )
          : null
      }
      onClose={() => {}}
      title={intl.formatMessage({ id: 'participation-workflow.names' })}
      info={allOptional ? undefined : intl.formatMessage({ id: 'participation-workflow.names_helptext' })}
    >
      <Box as="form" width="100%" onSubmit={handleSubmit(onSubmit, () => track('error'))}>
        {fields.map(field => (
          <FormControl key={field.name} name={field.name} control={control} isRequired={!field.optional}>
            <FormLabel htmlFor={field.name} label={field.label}>
              {field.optional && !allOptional && (
                <Box as="span" color="text.tertiary" fontWeight={400}>
                  {intl.formatMessage({ id: 'global.optional', defaultMessage: 'facultatif' }).trim()}
                </Box>
              )}
            </FormLabel>
            {((field.name === 'firstname' && firstnameReadOnly) || (field.name === 'lastname' && lastnameReadOnly)) && (
              <Box as="span" fontSize="12px">
                {formatRequirementMessage(intl, 'global.requirements.franceconnect-imported')}
              </Box>
            )}
            <FieldInput
              readOnly={
                field.name === 'firstname' ? firstnameReadOnly : field.name === 'lastname' ? lastnameReadOnly : false
              }
              id={field.name}
              name={field.name}
              control={control}
              type="text"
              variantSize={CapInputSize.Md}
              variantColor="hierarchy"
            />
          </FormControl>
        ))}
        <Button variantSize="big" justifyContent="center" width="100%" type="submit" isLoading={isLoading}>
          {intl.formatMessage({ id: 'global.continue' })}
        </Button>
      </Box>
    </ModalLayout>
  )
}

export default NamesRequirementModal
