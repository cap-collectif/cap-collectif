import { Flex } from '@cap-collectif/ui'
import type { EmailingParametersPageQuery } from '@relay/EmailingParametersPageQuery.graphql'
import * as React from 'react'
import { graphql, useLazyLoadQuery } from 'react-relay'
import MailjetSandboxMessage from '../MailjetSandboxMessage'
import EmailingServiceSection from './EmailingServiceSection'
import EmailNotificationSection from './EmailNotificationSection'
import SendingDomainsSection from './SendingDomainsSection'

const QUERY = graphql`
  query EmailingParametersPageQuery {
    ...EmailingServiceSection_query
    ...EmailNotificationSection_query
    ...SendingDomainsSection_query
  }
`

const EmailingParametersPage: React.FC = () => {
  const query = useLazyLoadQuery<EmailingParametersPageQuery>(QUERY, {})

  return (
    <Flex direction="column" spacing="lg">
      <MailjetSandboxMessage />
      <EmailingServiceSection query={query} />
      <EmailNotificationSection query={query} />
      <SendingDomainsSection query={query} />
    </Flex>
  )
}

export default EmailingParametersPage
