import { Box, CapUIIcon, Flex, Icon, Link, Table, VisuallyHidden } from '@cap-collectif/ui'
import Section from '@components/BackOffice/UI/Section/Section'
import type { SendingDomainsSection_query$key } from '@relay/SendingDomainsSection_query.graphql'
import * as React from 'react'
import { useIntl } from 'react-intl'
import { graphql, useFragment } from 'react-relay'
import AddSenderEmailDomainModal from './AddSenderEmailDomainModal/AddSenderEmailDomainModal'
import DeleteSenderEmailDomainModal from './DeleteSenderEmailDomainModal'

const FRAGMENT = graphql`
  fragment SendingDomainsSection_query on Query {
    senderEmailDomains {
      id
      value
      service
      spfValidation
      dkimValidation
    }
    senderEmails {
      address
    }
  }
`

const ValidationIcon: React.FC<{ readonly isValidated: boolean }> = ({ isValidated }) => {
  const intl = useIntl()

  return (
    <>
      <Icon
        className="cap-sending-domains-section-validation-icon"
        name={isValidated ? CapUIIcon.Check : CapUIIcon.Cross}
        color={isValidated ? 'green.500' : 'red.500'}
        aria-hidden
      />
      <VisuallyHidden>{intl.formatMessage({ id: isValidated ? 'global.yes' : 'global.no' })}</VisuallyHidden>
    </>
  )
}

const capitalize = (text: string) => `${text.charAt(0).toUpperCase()}${text.slice(1).toLowerCase()}`

type Props = {
  readonly query: SendingDomainsSection_query$key
}

const SendingDomainsSection: React.FC<Props> = ({ query: queryRef }) => {
  const intl = useIntl()
  const { senderEmailDomains, senderEmails } = useFragment(FRAGMENT, queryRef)

  return (
    <Section id="sending-domains-section" direction="row" align="stretch" justify="space-between" spacing="md" p="lg">
      <Flex direction="column" width="30%">
        <Flex direction="column" mb="lg" spacing="xs">
          <Section.Title>{intl.formatMessage({ id: 'authentication-sender-domains-dkim-spf' })}</Section.Title>
          <Section.Description>
            {intl.formatMessage({ id: 'authentication-sender-domains-explanation' })}{' '}
            <Link
              id="sending-domains-section-help-link"
              href={intl.formatMessage({ id: 'admin.help.link.emailing-sender-domains' })}
              target="_blank"
              rel="noopener noreferrer"
            >
              {intl.formatMessage({ id: 'learn.more' })}
            </Link>
          </Section.Description>
        </Flex>

        <AddSenderEmailDomainModal />
      </Flex>

      <Flex direction="column" width="70%">
        <Table emptyMessage={<Box />}>
          <Table.Thead>
            <Table.Tr>
              <Table.Th>{intl.formatMessage({ id: 'global.domain' })}</Table.Th>
              <Table.Th>{intl.formatMessage({ id: 'global.service' })}</Table.Th>
              <Table.Th>{intl.formatMessage({ id: 'global.spf' })}</Table.Th>
              <Table.Th>{intl.formatMessage({ id: 'global.dkim' })}</Table.Th>
              <Table.Th />
            </Table.Tr>
          </Table.Thead>
          <Table.Tbody>
            {senderEmailDomains.map(senderEmailDomain => (
              <Table.Tr
                key={senderEmailDomain.id}
                rowId={`sender-email-domain-${senderEmailDomain.id}`}
                className="cap-sending-domains-section-row"
              >
                <Table.Td>{senderEmailDomain.value}</Table.Td>
                <Table.Td>{capitalize(senderEmailDomain.service)}</Table.Td>
                <Table.Td>
                  <ValidationIcon isValidated={senderEmailDomain.spfValidation} />
                </Table.Td>
                <Table.Td>
                  <ValidationIcon isValidated={senderEmailDomain.dkimValidation} />
                </Table.Td>
                <Table.Td>
                  {/* A domain used by a sender email cannot be deleted */}
                  {!senderEmails.some(senderEmail => senderEmail.address.includes(senderEmailDomain.value)) && (
                    <Flex justifyContent="center">
                      <DeleteSenderEmailDomainModal senderEmailDomain={senderEmailDomain} />
                    </Flex>
                  )}
                </Table.Td>
              </Table.Tr>
            ))}
          </Table.Tbody>
        </Table>
      </Flex>
    </Section>
  )
}

export default SendingDomainsSection
