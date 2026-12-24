import type { GetServerSideProps } from 'next'
import { NOT_FOUND_PAGE_URL, withFeatureFlagRequired } from '@utils/withPageAuthRequired'
import type { SenderEmailDomainService } from '@relay/CreateSenderEmailDomainMutation.graphql'

// Sonata route retained during the Admin Next migration rollout: see "URL Sonata pendant le rollout" in REFONTE_SONATA.md.
const withMigrationFlag = withFeatureFlagRequired(
  'unstable__sonata_migration_to_admin_next',
  '/admin/mailingParameters/list',
)

// The page needs `emailing_parameters`, and its queries and mutations also need `emailing`
export const withEmailingParametersPageRequired: GetServerSideProps = async context => {
  const result = await withMigrationFlag(context)

  if (
    'props' in result &&
    'featureFlags' in result.props &&
    (!result.props.featureFlags.emailing || !result.props.featureFlags.emailing_parameters)
  ) {
    return { redirect: { destination: NOT_FOUND_PAGE_URL, permanent: false } }
  }

  return result
}

export const SPF_VALUE = 'v=spf1 include:spf.cap-collectif.com ~all'

const DKIM_MAILJET =
  'k=rsa; p=MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQC6ZpmF5FNfV5KCMimzMVIu4zhML9DNgW9UjHc2udnzfipVCgXPP4OkKab/fxNSEXhceKLNMTLIgZD6RQWcm+5HEWTvaY5SazMjo4D3phQA/uIf22JxuTsEgLMXdSBgYHooHiwFIDBVBF6dKXNIqORtJtccsMCa0dYdgnForzaF3wIDAQAB'
const DKIM_MANDRILL =
  'v=DKIM1; k=rsa; p=MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQCrLHiExVd55zd/IQ/J/mRwSRMAocV/hMB3jXwaHH36d9NaVynQFYV8NaWi69c1veUtRzGt7yAioXqLj7Z4TeEUoOLgrKsn8YnckGs9i3B3tVFB+Ch/4mPhXWiNfNdynHWBcPcbJ8kjEQ2U8y78dHZj1YeRXXVvWob2OaKynO8/lQIDAQAB;'

export const getDkimRecord = (service: SenderEmailDomainService, domain: string) => ({
  subDomain: domain ? `${service === 'MAILJET' ? 'mailjet' : 'mandrill'}._domainkey.${domain}` : '',
  value: service === 'MAILJET' ? DKIM_MAILJET : DKIM_MANDRILL,
})
