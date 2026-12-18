import { CapUIIconSize, Flex, Spinner } from '@cap-collectif/ui'
import { SONATA_SECTION_LIST_URL } from '@components/BackOffice/HomePageSections/utils'
import Layout from '@components/BackOffice/Layout/Layout'
import ProjectsSectionForm from '@components/BackOffice/Sections/Projects/ProjectsSectionForm'
import { withFeatureFlagRequired } from '@utils/withPageAuthRequired'
import * as React from 'react'

const ProjectsSectionPage: React.FC = () => (
  <Layout navTitle="">
    <React.Suspense
      fallback={
        <Flex alignItems="center" justifyContent="center">
          <Spinner size={CapUIIconSize.Xxl} color="gray.150" />
        </Flex>
      }
    >
      <ProjectsSectionForm />
    </React.Suspense>
  </Layout>
)

// Sonata route retained during the Admin Next migration rollout: see "URL Sonata pendant le rollout" in REFONTE_SONATA.md.
// The Sonata edit page needs the section id: without the migration flag, the viewer gets back to the Sonata list
export const getServerSideProps = withFeatureFlagRequired(
  'unstable__sonata_migration_to_admin_next',
  SONATA_SECTION_LIST_URL,
)

export default ProjectsSectionPage
