import { Button, ButtonGroup, CapUIModalSize, Flex, FormLabel, Heading, Modal } from '@cap-collectif/ui'
import { FieldInput, FormControl } from '@cap-collectif/form'
import { yupResolver } from '@hookform/resolvers/yup'
import CreateSenderEmailMutation from '@mutations/CreateSenderEmailMutation'
import type { AddSenderEmailModal_query$key } from '@relay/AddSenderEmailModal_query.graphql'
import { mutationErrorToast, successToast } from '@shared/utils/toasts'
import '@shared/utils/yupExtensions'
import * as React from 'react'
import { useForm } from 'react-hook-form'
import { IntlShape, useIntl } from 'react-intl'
import { graphql, useFragment } from 'react-relay'
import * as yup from 'yup'

const FRAGMENT = graphql`
  fragment AddSenderEmailModal_query on Query {
    senderEmailDomains {
      value
      spfValidation
      dkimValidation
    }
  }
`

type FormValues = {
  email: string
  domain: string
}

const getSchema = (intl: IntlShape) =>
  yup.object().shape({
    email: yup.string().notBlank(intl.formatMessage({ id: 'global.required' })),
    domain: yup.string().notBlank(intl.formatMessage({ id: 'global.required' })),
  })

type FormProps = {
  readonly domains: ReadonlyArray<string>
  readonly hide: () => void
}

// Rendered inside the modal: it starts from empty values at each opening
const AddSenderEmailForm: React.FC<FormProps> = ({ domains, hide }) => {
  const intl = useIntl()
  const { control, handleSubmit, formState } = useForm<FormValues>({
    defaultValues: { email: '', domain: domains[0] ?? '' },
    resolver: yupResolver(getSchema(intl)),
  })

  const onSubmit = async (values: FormValues) => {
    try {
      const response = await CreateSenderEmailMutation.commit({
        input: { locale: values.email, domain: values.domain },
      })
      if (response.createSenderEmail?.errorCode) return mutationErrorToast(intl)
      successToast(intl.formatMessage({ id: 'sender-email-successfully-added' }))
      hide()
    } catch {
      mutationErrorToast(intl)
    }
  }

  return (
    <>
      <Modal.Body>
        <Flex
          as="form"
          id="add-sender-email-modal-form"
          direction="row"
          align="flex-end"
          spacing="xs"
          onSubmit={handleSubmit(onSubmit)}
        >
          <FormControl name="email" control={control} flex={2} mb={0}>
            <FormLabel htmlFor="add-sender-email-modal-email" label={intl.formatMessage({ id: 'share.mail' })} />
            <FieldInput
              id="add-sender-email-modal-email"
              name="email"
              control={control}
              type="text"
              placeholder={intl.formatMessage({ id: 'global.placeholder.email' })}
            />
          </FormControl>
          <FormControl name="domain" control={control} flex={1} mb={0}>
            <FieldInput
              id="add-sender-email-modal-domain"
              name="domain"
              control={control}
              type="select"
              clearable={false}
              aria-label={intl.formatMessage({ id: 'global.domain' })}
              placeholder={intl.formatMessage({ id: 'global.placeholder.domain' })}
              options={domains.map(domain => ({ value: domain, label: `@${domain}` }))}
            />
          </FormControl>
        </Flex>
      </Modal.Body>
      <Modal.Footer>
        <ButtonGroup>
          <Button variant="tertiary" variantColor="hierarchy" variantSize="big" onClick={hide}>
            {intl.formatMessage({ id: 'global.cancel' })}
          </Button>
          <Button
            id="add-sender-email-modal-submit"
            type="submit"
            form="add-sender-email-modal-form"
            variant="primary"
            variantColor="primary"
            variantSize="big"
            isLoading={formState.isSubmitting}
          >
            {intl.formatMessage({ id: 'global.add' })}
          </Button>
        </ButtonGroup>
      </Modal.Footer>
    </>
  )
}

type Props = {
  readonly query: AddSenderEmailModal_query$key
}

const AddSenderEmailModal: React.FC<Props> = ({ query: queryRef }) => {
  const intl = useIntl()
  const { senderEmailDomains } = useFragment(FRAGMENT, queryRef)
  // An address can only be created on an authenticated domain (SPF and DKIM validated)
  const domains = Array.from(
    new Set(
      senderEmailDomains
        .filter(senderEmailDomain => senderEmailDomain.spfValidation && senderEmailDomain.dkimValidation)
        .map(senderEmailDomain => senderEmailDomain.value),
    ),
  )

  return (
    <Modal
      size={CapUIModalSize.Md}
      ariaLabel={intl.formatMessage({ id: 'add-sender-email-address' })}
      disclosure={
        <Button
          id="add-sender-email-modal-button"
          variant="tertiary"
          variantColor="primary"
          aria-label={intl.formatMessage({ id: 'add-sender-email-address' })}
        >
          {intl.formatMessage({ id: 'global.add' })}
        </Button>
      }
    >
      {({ hide }) => (
        <>
          <Modal.Header>
            <Modal.Header.Label>{intl.formatMessage({ id: 'notification-email' })}</Modal.Header.Label>
            <Heading>{intl.formatMessage({ id: 'add-sender-email-address' })}</Heading>
          </Modal.Header>
          <AddSenderEmailForm domains={domains} hide={hide} />
        </>
      )}
    </Modal>
  )
}

export default AddSenderEmailModal
