import {
  Button,
  ButtonGroup,
  CapUIFontWeight,
  CapUIIcon,
  Flex,
  FormControl,
  FormLabel,
  Input,
  MultiStepModal,
  Text,
  useMultiStepModal,
} from '@cap-collectif/ui'
import * as React from 'react'
import { useFormContext } from 'react-hook-form'
import { FormattedHTMLMessage, useIntl } from 'react-intl'
import { getDkimRecord, SPF_VALUE } from '../utils'
import StepHeader from './StepHeader'
import type { AddSenderEmailDomainFormValues } from './types'

type CopyableValueProps = {
  readonly id: string
  readonly label: string
  readonly value: string
}

// A read-only value of a DNS record, with a button to copy it
const CopyableValue: React.FC<CopyableValueProps> = ({ id, label, value }) => {
  const intl = useIntl()

  return (
    <FormControl mb={0}>
      <FormLabel htmlFor={id} label={label} />
      <Input
        id={id}
        type="text"
        value={value}
        readOnly
        onClickActions={[
          {
            icon: CapUIIcon.Duplicate,
            onClick: () => navigator.clipboard.writeText(value),
            label: intl.formatMessage({ id: 'global.copy' }),
          },
        ]}
      />
    </FormControl>
  )
}

type Props = {
  readonly onSubmit: (values: AddSenderEmailDomainFormValues, hide: () => void) => Promise<void>
}

const DnsRegistrationStep: React.FC<Props> = ({ onSubmit }) => {
  const intl = useIntl()
  const { hide, goToPreviousStep } = useMultiStepModal()
  const { watch, handleSubmit, formState } = useFormContext<AddSenderEmailDomainFormValues>()
  const dkim = getDkimRecord(watch('service'), watch('domain'))

  return (
    <>
      <StepHeader title="update-dns-registration" />
      <MultiStepModal.Body>
        <Flex direction="column" spacing="lg" color="gray.900">
          <Flex direction="column" spacing="xxs">
            <Text>
              <Text as="span" fontWeight={CapUIFontWeight.Bold}>
                {`${intl.formatMessage({ id: 'spf-authentication' })}, `}
              </Text>
              <FormattedHTMLMessage id="add-entry-to-dns-area" />
            </Text>
            <CopyableValue
              id="add-sender-email-domain-modal-spf-value"
              label={intl.formatMessage({ id: 'global.value' })}
              value={SPF_VALUE}
            />
          </Flex>

          <Flex direction="column" spacing="xxs">
            <Text>
              <Text as="span" fontWeight={CapUIFontWeight.Bold}>
                {`${intl.formatMessage({ id: 'dkim-authentication' })}, `}
              </Text>
              <FormattedHTMLMessage id="add-entry-to-dns-area" />
            </Text>
            <Flex direction="row" spacing="lg">
              <Flex direction="column" width="50%">
                <CopyableValue
                  id="add-sender-email-domain-modal-dkim-sub-domain"
                  label={intl.formatMessage({ id: 'sub-domain' })}
                  value={dkim.subDomain}
                />
              </Flex>
              <Flex direction="column" width="50%">
                <CopyableValue
                  id="add-sender-email-domain-modal-dkim-value"
                  label={intl.formatMessage({ id: 'global.value' })}
                  value={dkim.value}
                />
              </Flex>
            </Flex>
          </Flex>
        </Flex>
      </MultiStepModal.Body>
      <MultiStepModal.Footer>
        <ButtonGroup>
          <Button variant="secondary" variantColor="hierarchy" variantSize="big" onClick={goToPreviousStep}>
            {intl.formatMessage({ id: 'global.back' })}
          </Button>
          <Button
            id="add-sender-email-domain-modal-submit"
            variant="primary"
            variantColor="primary"
            variantSize="big"
            isLoading={formState.isSubmitting}
            onClick={() => handleSubmit(values => onSubmit(values, hide))()}
          >
            {intl.formatMessage({ id: 'global.validate' })}
          </Button>
        </ButtonGroup>
      </MultiStepModal.Footer>
    </>
  )
}

export default DnsRegistrationStep
