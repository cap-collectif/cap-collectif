import { CapUIIconSize, Flex, Spinner } from '@cap-collectif/ui'
import Layout from '@components/BackOffice/Layout/Layout'
import LocalesList from '@components/BackOffice/Locales/LocalesList'
import { NOT_FOUND_PAGE_URL, withFeatureFlagRequired } from '@utils/withPageAuthRequired'
import * as React from 'react'
import { Suspense } from 'react'
import { useIntl } from 'react-intl'

const Locales: React.FC = () => {
  const intl = useIntl()

  return (
    <Layout navTitle={intl.formatMessage({ id: 'global-languages' })}>
      <Suspense
        fallback={
          <Flex alignItems="center" justifyContent="center">
            <Spinner size={CapUIIconSize.Xxl} color="gray.150" />
          </Flex>
        }
      >
        <LocalesList />
      </Suspense>
    </Layout>
  )
}

export const getServerSideProps = withFeatureFlagRequired('multilangue', NOT_FOUND_PAGE_URL)

export default Locales
