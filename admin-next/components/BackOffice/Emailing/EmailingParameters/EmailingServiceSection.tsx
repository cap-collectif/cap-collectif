import { Flex, Tag } from '@cap-collectif/ui'
import Section from '@components/BackOffice/UI/Section/Section'
import UpdateExternalServiceConfigurationMutation from '@mutations/UpdateExternalServiceConfigurationMutation'
import type { EmailingServiceSection_query$key } from '@relay/EmailingServiceSection_query.graphql'
import { mutationErrorToast, successToast } from '@shared/utils/toasts'
import * as React from 'react'
import { useIntl } from 'react-intl'
import { graphql, useFragment } from 'react-relay'
import ServiceRadioCard, { EmailingService } from './ServiceRadioCard'

const FRAGMENT = graphql`
  fragment EmailingServiceSection_query on Query {
    externalServiceConfiguration(type: MAILER) {
      value
    }
  }
`

type Props = {
  readonly query: EmailingServiceSection_query$key
}

const ActiveTag: React.FC = () => {
  const intl = useIntl()

  return (
    <Tag variantColor="info" className="cap-emailing-service-section-active-tag">
      {intl.formatMessage({ id: 'global.active' })}
    </Tag>
  )
}

const EmailingServiceSection: React.FC<Props> = ({ query: queryRef }) => {
  const intl = useIntl()
  const { externalServiceConfiguration } = useFragment(FRAGMENT, queryRef)
  const isMandrill = externalServiceConfiguration.value === 'mandrill'
  const isMailjet = externalServiceConfiguration.value === 'mailjet'

  // Saved as soon as a service is chosen
  const onServiceChange = async (service: EmailingService) => {
    try {
      const response = await UpdateExternalServiceConfigurationMutation.commit({
        input: { type: 'MAILER', value: service },
      })
      if (response.updateExternalServiceConfiguration?.error) return mutationErrorToast(intl)
      successToast(intl.formatMessage({ id: 'global-saved' }))
    } catch {
      mutationErrorToast(intl)
    }
  }

  return (
    <Section id="emailing-service-section" direction="row" align="stretch" justify="space-between" spacing="md" p="lg">
      <Flex direction="column" width="30%" spacing="xs">
        <Section.Title>{intl.formatMessage({ id: 'emailing-service' })}</Section.Title>
        <Section.Description>{intl.formatMessage({ id: 'emailing-service-explanation' })}</Section.Description>
      </Flex>

      <Flex direction="row" width="70%" spacing="md">
        <ServiceRadioCard
          id="emailing-service-section-mandrill"
          name="emailing-service"
          value="mandrill"
          service="mandrill"
          checked={isMandrill}
          onChange={() => onServiceChange('mandrill')}
        >
          {isMandrill && <ActiveTag />}
        </ServiceRadioCard>
        <ServiceRadioCard
          id="emailing-service-section-mailjet"
          name="emailing-service"
          value="mailjet"
          service="mailjet"
          checked={isMailjet}
          onChange={() => onServiceChange('mailjet')}
        >
          {isMailjet && <ActiveTag />}
        </ServiceRadioCard>
      </Flex>
    </Section>
  )
}

export default EmailingServiceSection
