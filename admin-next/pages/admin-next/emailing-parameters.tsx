import { CapUIIconSize, Flex, Spinner } from '@cap-collectif/ui'
import EmailingParametersPage from '@components/BackOffice/Emailing/EmailingParameters/EmailingParametersPage'
import { withEmailingParametersPageRequired } from '@components/BackOffice/Emailing/EmailingParameters/utils'
import Layout from '@components/BackOffice/Layout/Layout'
import * as React from 'react'
import { useIntl } from 'react-intl'

const EmailingParameters: React.FC = () => {
  const intl = useIntl()

  return (
    <Layout navTitle={intl.formatMessage({ id: 'admin-menu-parameters' })}>
      <React.Suspense
        fallback={
          <Flex alignItems="center" justifyContent="center">
            <Spinner size={CapUIIconSize.Xxl} color="gray.150" />
          </Flex>
        }
      >
        <EmailingParametersPage />
      </React.Suspense>
    </Layout>
  )
}

export const getServerSideProps = withEmailingParametersPageRequired

export default EmailingParameters
