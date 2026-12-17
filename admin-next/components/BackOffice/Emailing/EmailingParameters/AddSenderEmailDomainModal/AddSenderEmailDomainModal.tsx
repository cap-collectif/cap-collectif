import { Button, CapUIModalSize, MultiStepModal } from '@cap-collectif/ui'
import { yupResolver } from '@hookform/resolvers/yup'
import CreateSenderEmailDomainMutation from '@mutations/CreateSenderEmailDomainMutation'
import { mutationErrorToast, successToast } from '@shared/utils/toasts'
import '@shared/utils/yupExtensions'
import * as React from 'react'
import { FormProvider, useForm } from 'react-hook-form'
import { IntlShape, useIntl } from 'react-intl'
import * as yup from 'yup'
import DnsRegistrationStep from './DnsRegistrationStep'
import DnsSupplierStep from './DnsSupplierStep'
import DomainStep from './DomainStep'
import type { AddSenderEmailDomainFormValues } from './types'

const DEFAULT_VALUES: AddSenderEmailDomainFormValues = { service: 'MANDRILL', domain: '' }

const getSchema = (intl: IntlShape) =>
  yup.object().shape({
    service: yup.string().oneOf(['MANDRILL', 'MAILJET']),
    domain: yup.string().notBlank(intl.formatMessage({ id: 'global.required' })),
  })

const AddSenderEmailDomainModal: React.FC = () => {
  const intl = useIntl()
  const methods = useForm<AddSenderEmailDomainFormValues>({
    defaultValues: DEFAULT_VALUES,
    resolver: yupResolver(getSchema(intl)),
  })

  const onSubmit = async (values: AddSenderEmailDomainFormValues, hide: () => void) => {
    try {
      const response = await CreateSenderEmailDomainMutation.commit({
        input: { service: values.service, value: values.domain },
      })
      if (response.createSenderEmailDomain?.errorCode) return mutationErrorToast(intl)
      successToast(intl.formatMessage({ id: 'domain-successfully-added' }))
      hide()
    } catch {
      mutationErrorToast(intl)
    }
  }

  return (
    <FormProvider {...methods}>
      <MultiStepModal
        size={CapUIModalSize.Lg}
        ariaLabel={intl.formatMessage({ id: 'authentication-sender-domains' })}
        resetStepOnClose
        onClose={() => methods.reset(DEFAULT_VALUES)}
        disclosure={
          <Button
            id="add-sender-email-domain-modal-button"
            variant="secondary"
            variantColor="primary"
            variantSize="small"
            alignSelf="flex-start"
          >
            {intl.formatMessage({ id: 'add-a-domain' })}
          </Button>
        }
      >
        <DomainStep />
        <DnsSupplierStep />
        <DnsRegistrationStep onSubmit={onSubmit} />
      </MultiStepModal>
    </FormProvider>
  )
}

export default AddSenderEmailDomainModal
