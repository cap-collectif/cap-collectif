import { CapUIIconSize, Flex, Spinner } from '@cap-collectif/ui'
import GlobalSettingsList from '@components/BackOffice/GlobalSettings/GlobalSettingsList'
import Layout from '@components/BackOffice/Layout/Layout'
import { withFeatureFlagRequired } from '@utils/withPageAuthRequired'
import * as React from 'react'
import { Suspense } from 'react'
import { useIntl } from 'react-intl'

const GlobalSettings: React.FC = () => {
  const intl = useIntl()

  return (
    <Layout navTitle={intl.formatMessage({ id: 'admin.label.settings.global' })}>
      <Suspense
        fallback={
          <Flex alignItems="center" justifyContent="center">
            <Spinner size={CapUIIconSize.Xxl} color="gray.150" />
          </Flex>
        }
      >
        <GlobalSettingsList />
      </Suspense>
    </Layout>
  )
}

// Sonata route retained during the Admin Next migration rollout: see "URL Sonata pendant le rollout" in REFONTE_SONATA.md.
export const getServerSideProps = withFeatureFlagRequired(
  'unstable__sonata_migration_to_admin_next',
  '/admin/settings/settings.global/list',
)

export default GlobalSettings
