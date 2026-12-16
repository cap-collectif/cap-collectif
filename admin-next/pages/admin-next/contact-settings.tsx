import type { GetServerSideProps } from 'next'
import { CapUIIconSize, Flex, Spinner } from '@cap-collectif/ui'
import ContactSettingsForm from '@components/BackOffice/ContactSettings/ContactSettingsForm'
import type { ConfidentialityTexts } from '@components/BackOffice/ContactSettings/utils'
import Layout from '@components/BackOffice/Layout/Layout'
import { messages, withFeatureFlagRequired } from '@utils/withPageAuthRequired'
import { getEnv } from 'config'
import * as React from 'react'
import { Suspense } from 'react'
import { useIntl } from 'react-intl'

const CONFIDENTIALITY_TEXT_KEY = 'contact-form-confidentiality-text'

type Props = {
  confidentialityTexts: ConfidentialityTexts
}

const ContactSettings: React.FC<Props> = ({ confidentialityTexts }) => {
  const intl = useIntl()

  return (
    <Layout navTitle={intl.formatMessage({ id: 'admin.label.pages.contact' })}>
      <Suspense
        fallback={
          <Flex alignItems="center" justifyContent="center">
            <Spinner size={CapUIIconSize.Xxl} color="gray.150" />
          </Flex>
        }
      >
        <ContactSettingsForm confidentialityTexts={confidentialityTexts} />
      </Suspense>
    </Layout>
  )
}

// Sonata route retained during the Admin Next migration rollout: see "URL Sonata pendant le rollout" in REFONTE_SONATA.md.
const withMigrationFlag = withFeatureFlagRequired('unstable__sonata_migration_to_admin_next', '/admin/contact/list')

// The client only loads the messages of the interface locale: the default confidentiality text of every content
// locale comes from the server
export const getServerSideProps: GetServerSideProps = async context => {
  const result = await withMigrationFlag(context)
  if (!('props' in result)) return result
  const props = await result.props
  // Props without intl (error pages) are rendered without the providers: they must stay without other props
  if (!('intl' in props)) return result

  // Translations are disabled in the test environment: the text is its key, as useIntl displays it
  const isTest = getEnv(context.req.headers.host) === 'test'
  const confidentialityTexts: ConfidentialityTexts = Object.fromEntries(
    Object.entries(messages).flatMap(([localeKey, localeMessages]) => {
      if (isTest) return [[localeKey, CONFIDENTIALITY_TEXT_KEY]]
      const text = (localeMessages as Record<string, unknown>)[CONFIDENTIALITY_TEXT_KEY]

      // A locale without translation has an empty text or its key: it gets no default text
      return typeof text === 'string' && text !== '' && text !== CONFIDENTIALITY_TEXT_KEY ? [[localeKey, text]] : []
    }),
  )

  return { props: { ...props, confidentialityTexts } }
}

export default ContactSettings
