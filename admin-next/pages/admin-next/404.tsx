import { CapUISpotIcon, CapUISpotIconSize, Flex, Heading, SpotIcon } from '@cap-collectif/ui'
import Layout from '@components/BackOffice/Layout/Layout'
import { resolveViewerPageProps } from '@utils/withPageAuthRequired'
import { GetServerSideProps } from 'next'
import { useIntl } from 'react-intl'

// This page is reached via `withFeatureFlagRequired(flag, NOT_FOUND_PAGE_URL)`, which only redirects once
// `withPageAuthRequired` has accepted the viewer (valid session with at least one BO-access role) — so
// `Layout` below always has the `viewerSession`/`intl` context it needs. It's still a public URL though, so
// a visitor without a session is sent to the homepage instead of rendering `Layout` on a missing
// `viewerSession`.
export const getServerSideProps: GetServerSideProps = async ({ req, res }) => {
  const pageProps = await resolveViewerPageProps(req)

  if (!pageProps) {
    res.writeHead(302, { Location: '/' })
    res.end()
    return { props: {} }
  }

  res.statusCode = 404
  return { props: pageProps }
}

export default function Custom404() {
  const intl = useIntl()

  return (
    <Layout navTitle={'404 - Not Found'}>
      <Flex id="not-found-page" direction="column" alignItems="center" justifyContent="center" height="100%" gap="xl">
        <Heading id="not-found-page-title" as="h2">
          {intl.formatMessage({ id: 'the-page-you-are-looking-for-cant-be-found' })}
        </Heading>
        <SpotIcon name={CapUISpotIcon.ERROR} size={CapUISpotIconSize.Lg} color="gray.150" />
      </Flex>
    </Layout>
  )
}
