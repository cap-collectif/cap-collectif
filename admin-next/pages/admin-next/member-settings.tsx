import Layout from '@components/BackOffice/Layout/Layout'
import MemberSettingsList from '@components/BackOffice/MemberSettings/MemberSettingsList'
import { Spinner } from '@cap-collectif/ui'
import { NOT_FOUND_PAGE_URL, withFeatureFlagRequired } from '@utils/withPageAuthRequired'
import { Suspense } from 'react'
import { useIntl } from 'react-intl'

const MemberSettings = () => {
  const intl = useIntl()

  return (
    <Layout navTitle={intl.formatMessage({ id: 'admin.label.pages.members' })}>
      <Suspense fallback={<Spinner m="auto" />}>
        <MemberSettingsList />
      </Suspense>
    </Layout>
  )
}

export const getServerSideProps = withFeatureFlagRequired('members_list', NOT_FOUND_PAGE_URL)

export default MemberSettings
