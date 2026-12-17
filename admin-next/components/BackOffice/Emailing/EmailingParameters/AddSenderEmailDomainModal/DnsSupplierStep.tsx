import {
  Accordion,
  Box,
  Button,
  ButtonGroup,
  CapUIFontSize,
  CapUIIcon,
  Flex,
  MultiStepModal,
  Text,
  useMultiStepModal,
} from '@cap-collectif/ui'
import * as React from 'react'
import { FormattedHTMLMessage, useIntl } from 'react-intl'
import StepHeader from './StepHeader'

const DnsSupplierStep: React.FC = () => {
  const intl = useIntl()
  const { goToPreviousStep, goToNextStep } = useMultiStepModal()

  return (
    <>
      <StepHeader title="dns-supplier" />
      <MultiStepModal.Body>
        <Accordion defaultAccordion="dns-supplier-step-connection">
          <Accordion.Item id="dns-supplier-step-connection">
            <Accordion.Button>
              <Text color="gray.900" fontSize={CapUIFontSize.BodyLarge}>
                {`1. ${intl.formatMessage({ id: 'connect-to-your-dns-supplier' })}`}
              </Text>
            </Accordion.Button>
            <Accordion.Panel>
              <Text color="gray.600">{intl.formatMessage({ id: 'if-domain-host-to' })}</Text>
              <Flex as="ul" direction="column">
                <Box as="li">
                  <FormattedHTMLMessage id="connect-here-for-ovh" />
                </Box>
                <Box as="li">
                  <FormattedHTMLMessage id="connect-here-for-gandi" />
                </Box>
              </Flex>
            </Accordion.Panel>
          </Accordion.Item>

          <Accordion.Item id="dns-supplier-step-parameters">
            <Accordion.Button>
              <Text color="gray.900" fontSize={CapUIFontSize.BodyLarge}>
                {`2. ${intl.formatMessage({ id: 'go-to-dns-parameters' })}`}
              </Text>
            </Accordion.Button>
            <Accordion.Panel>
              <Text color="gray.700">
                <FormattedHTMLMessage id="instructions-access-dns-parameters" />
              </Text>
            </Accordion.Panel>
          </Accordion.Item>
        </Accordion>
      </MultiStepModal.Body>
      <MultiStepModal.Footer>
        <ButtonGroup>
          <Button variant="secondary" variantColor="hierarchy" variantSize="big" onClick={goToPreviousStep}>
            {intl.formatMessage({ id: 'global.back' })}
          </Button>
          <Button
            id="add-sender-email-domain-modal-to-dns-registration"
            variant="secondary"
            variantColor="primary"
            variantSize="big"
            rightIcon={CapUIIcon.LongArrowRight}
            onClick={goToNextStep}
          >
            {intl.formatMessage({ id: 'dns-registration' })}
          </Button>
        </ButtonGroup>
      </MultiStepModal.Footer>
    </>
  )
}

export default DnsSupplierStep
