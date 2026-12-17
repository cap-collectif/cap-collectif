import {
  Button,
  ButtonGroup,
  CapUIFontWeight,
  CapUIIcon,
  Flex,
  FormLabel,
  InfoMessage,
  MultiStepModal,
  Text,
  useMultiStepModal,
} from '@cap-collectif/ui'
import { FieldInput, FormControl } from '@cap-collectif/form'
import * as React from 'react'
import { useFormContext } from 'react-hook-form'
import { useIntl } from 'react-intl'
import ServiceRadioCard from '../ServiceRadioCard'
import StepHeader from './StepHeader'
import type { AddSenderEmailDomainFormValues } from './types'

const DomainStep: React.FC = () => {
  const intl = useIntl()
  const { hide, goToNextStep } = useMultiStepModal()
  const { control, watch, setValue, trigger } = useFormContext<AddSenderEmailDomainFormValues>()
  const service = watch('service')
  const domain = watch('domain')

  const onContinue = async () => {
    if (await trigger('domain')) goToNextStep()
  }

  return (
    <>
      <StepHeader title="add-a-domain" />
      <MultiStepModal.Body>
        <Flex direction="column" spacing="xl">
          <InfoMessage variant="warning">
            <InfoMessage.Title>{intl.formatMessage({ id: 'global.prerequisite' })}</InfoMessage.Title>
            <InfoMessage.Content>
              {intl.formatMessage({ id: 'get-access-to-customer-area-dns-supplier' })}
            </InfoMessage.Content>
          </InfoMessage>

          <Flex as="fieldset" direction="column" spacing="xxs" border="none" p={0} m={0}>
            <Text as="legend" fontWeight={CapUIFontWeight.Semibold} color="gray.900" mb="xxs">
              {intl.formatMessage({ id: 'which-kind-domain-service-added' })}
            </Text>
            <Flex direction="row" spacing="md">
              <ServiceRadioCard
                id="add-sender-email-domain-modal-mandrill"
                name="add-sender-email-domain-modal-service"
                value="MANDRILL"
                service="mandrill"
                checked={service === 'MANDRILL'}
                onChange={() => setValue('service', 'MANDRILL')}
              />
              <ServiceRadioCard
                id="add-sender-email-domain-modal-mailjet"
                name="add-sender-email-domain-modal-service"
                value="MAILJET"
                service="mailjet"
                checked={service === 'MAILJET'}
                onChange={() => setValue('service', 'MAILJET')}
              />
            </Flex>
          </Flex>

          <FormControl name="domain" control={control} mb={0}>
            <FormLabel
              htmlFor="add-sender-email-domain-modal-domain"
              label={intl.formatMessage({ id: 'inform-domain-to-authenticate' })}
            />
            <FieldInput
              id="add-sender-email-domain-modal-domain"
              name="domain"
              control={control}
              type="text"
              placeholder={intl.formatMessage({ id: 'global.placeholder.domain' })}
            />
          </FormControl>
        </Flex>
      </MultiStepModal.Body>
      <MultiStepModal.Footer>
        <ButtonGroup>
          <Button variant="secondary" variantColor="hierarchy" variantSize="big" onClick={hide}>
            {intl.formatMessage({ id: 'global.cancel' })}
          </Button>
          <Button
            id="add-sender-email-domain-modal-to-dns-supplier"
            variant="secondary"
            variantColor="primary"
            variantSize="big"
            rightIcon={CapUIIcon.LongArrowRight}
            disabled={!domain}
            onClick={onContinue}
          >
            {intl.formatMessage({ id: 'dns-supplier' })}
          </Button>
        </ButtonGroup>
      </MultiStepModal.Footer>
    </>
  )
}

export default DomainStep
