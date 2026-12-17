import { Flex, FormLabel } from '@cap-collectif/ui'
import { FieldInput, FormControl } from '@cap-collectif/form'
import { yupResolver } from '@hookform/resolvers/yup'
import Section from '@components/BackOffice/UI/Section/Section'
import SelectSenderEmailMutation from '@mutations/SelectSenderEmailMutation'
import UpdateSiteParameterMutation from '@mutations/UpdateSiteParameterMutation'
import type { EmailNotificationSection_query$key } from '@relay/EmailNotificationSection_query.graphql'
import type { UpdateSiteParameterKeyname } from '@relay/UpdateSiteParameterMutation.graphql'
import debounce from '@shared/utils/debounce-promise'
import { pxToRem } from '@shared/utils/pxToRem'
import { dangerToast, mutationErrorToast, successToast } from '@shared/utils/toasts'
import '@shared/utils/yupExtensions'
import * as React from 'react'
import { useForm } from 'react-hook-form'
import { IntlShape, useIntl } from 'react-intl'
import { graphql, useFragment } from 'react-relay'
import * as yup from 'yup'
import AddSenderEmailModal from './AddSenderEmailModal'

const FRAGMENT = graphql`
  fragment EmailNotificationSection_query on Query {
    senderEmails {
      id
      address
      isDefault
    }
    receiveAddress: siteParameter(keyname: "admin.mail.notifications.receive_address") {
      value
    }
    senderName: siteParameter(keyname: "admin.mail.notifications.send_name") {
      value
    }
    ...AddSenderEmailModal_query
  }
`

// Each text field is saved once the administrator has stopped typing for this delay
const SAVE_DELAY = 2000

type FormValues = {
  recipientEmail: string
  senderEmail: string
  senderName: string
}

type SiteParameterField = 'recipientEmail' | 'senderName'

const KEYNAME_BY_FIELD: Record<SiteParameterField, UpdateSiteParameterKeyname> = {
  recipientEmail: 'RECEIVE_ADDRESS',
  senderName: 'SEND_NAME',
}

const getSchema = (intl: IntlShape) =>
  yup.object().shape({
    recipientEmail: yup
      .string()
      .notBlank(intl.formatMessage({ id: 'global.required' }))
      .email(intl.formatMessage({ id: 'global.constraints.email.invalid' })),
    senderEmail: yup.string(),
    senderName: yup.string(),
  })

type Props = {
  readonly query: EmailNotificationSection_query$key
}

const EmailNotificationSection: React.FC<Props> = ({ query: queryRef }) => {
  const intl = useIntl()
  const query = useFragment(FRAGMENT, queryRef)
  const { senderEmails } = query

  const { control, trigger, getValues } = useForm<FormValues>({
    defaultValues: {
      recipientEmail: query.receiveAddress?.value ?? '',
      senderEmail: senderEmails.find(senderEmail => senderEmail.isDefault)?.id ?? '',
      senderName: query.senderName?.value ?? '',
    },
    resolver: yupResolver(getSchema(intl)),
  })

  // One debounced save per field, so that editing another field does not cancel a pending save.
  // Created once, so that a new render does not restart the delay.
  const saveAfterDelay = React.useMemo(() => {
    const saveSiteParameter = async (field: SiteParameterField) => {
      if (!(await trigger(field))) return
      try {
        const response = await UpdateSiteParameterMutation.commit({
          input: { keyname: KEYNAME_BY_FIELD[field], value: getValues(field) },
        })
        const errorCode = response.updateSiteParameter?.errorCode
        if (errorCode === 'INVALID_VALUE')
          return dangerToast(intl.formatMessage({ id: 'global.constraints.email.invalid' }))
        if (errorCode) return mutationErrorToast(intl)
        successToast(intl.formatMessage({ id: 'global-saved' }))
      } catch {
        mutationErrorToast(intl)
      }
    }

    return {
      recipientEmail: debounce(() => saveSiteParameter('recipientEmail'), SAVE_DELAY),
      senderName: debounce(() => saveSiteParameter('senderName'), SAVE_DELAY),
    }
  }, [intl, trigger, getValues])

  const onSenderEmailChange = async (senderEmailId: string) => {
    try {
      const response = await SelectSenderEmailMutation.commit({ input: { senderEmail: senderEmailId } })
      if (response.selectSenderEmail?.errorCode) return mutationErrorToast(intl)
      successToast(intl.formatMessage({ id: 'global-saved' }))
    } catch {
      mutationErrorToast(intl)
    }
  }

  return (
    <Section
      id="email-notification-section"
      direction="row"
      align="stretch"
      justify="space-between"
      spacing="md"
      p="lg"
    >
      <Flex direction="column" width="30%" spacing="xs">
        <Section.Title>{intl.formatMessage({ id: 'notification-email' })}</Section.Title>
        <Section.Description>{intl.formatMessage({ id: 'notification-email-explanation' })}</Section.Description>
      </Flex>

      <Flex direction="column" width="70%" align="flex-start">
        <FormControl name="recipientEmail" control={control} width={pxToRem(280)}>
          <FormLabel
            htmlFor="email-notification-section-recipient-email"
            label={intl.formatMessage({ id: 'recipient-email' })}
          />
          <FieldInput
            id="email-notification-section-recipient-email"
            name="recipientEmail"
            control={control}
            type="text"
            placeholder={intl.formatMessage({ id: 'global.placeholder.email' })}
            onChange={() => saveAfterDelay.recipientEmail()}
          />
        </FormControl>

        <Flex direction="row" spacing="md">
          <FormControl name="senderEmail" control={control} width={pxToRem(280)}>
            <FormLabel
              htmlFor="email-notification-section-sender-email"
              label={intl.formatMessage({ id: 'sender-email' })}
            />
            <FieldInput
              id="email-notification-section-sender-email"
              name="senderEmail"
              control={control}
              type="select"
              clearable={false}
              placeholder={intl.formatMessage({ id: 'global.placeholder.email' })}
              options={senderEmails.map(senderEmail => ({ value: senderEmail.id, label: senderEmail.address }))}
              onChange={value => onSenderEmailChange(String(value))}
            />
          </FormControl>

          <FormControl name="senderName" control={control} width={pxToRem(280)}>
            <FormLabel
              htmlFor="email-notification-section-sender-name"
              label={intl.formatMessage({ id: 'sender-name' })}
            />
            <FieldInput
              id="email-notification-section-sender-name"
              name="senderName"
              control={control}
              type="text"
              placeholder={intl.formatMessage({ id: 'global.placeholder.name' })}
              onChange={() => saveAfterDelay.senderName()}
            />
          </FormControl>
        </Flex>

        <AddSenderEmailModal query={query} />
      </Flex>
    </Section>
  )
}

export default EmailNotificationSection
