import { FC } from 'react'
import { useIntl } from 'react-intl'
import Layout from '@components/BackOffice/Layout/Layout'
import { Suspense } from 'react'
import withPageAuthRequired from '@utils/withPageAuthRequired'
import CustomRedirection from '@components/BackOffice/Redirection/CustomRedirection'
import Domain from '@components/BackOffice/Domain/Domain'
import { CapUIIconSize, Flex, Spinner } from '@cap-collectif/ui'

const DomainUrl: FC = () => {
  const intl = useIntl()

  return (
    <Layout navTitle={intl.formatMessage({ id: 'domain.and.url' })}>
      <Suspense
        fallback={
          <Flex alignItems="center" justifyContent="center">
            <Spinner size={CapUIIconSize.Xxl} color="gray.150" />
          </Flex>
        }
      >
        <Flex direction="column" spacing="lg">
          <Domain />
          <CustomRedirection />
        </Flex>
      </Suspense>
    </Layout>
  )
}

export const getServerSideProps = withPageAuthRequired

export default DomainUrl
