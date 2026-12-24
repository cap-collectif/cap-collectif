import { Button, CapUIIcon, CapUIIconSize, Flex, Search, Spinner } from '@cap-collectif/ui'
import HomePageSectionList from '@components/BackOffice/HomePageSections/HomePageSectionList'
import HomePageSectionModal from '@components/BackOffice/HomePageSections/HomePageSectionModal'
import {
  CONNECTION_NODES_PER_PAGE,
  EXPORT_URL,
  SONATA_SECTION_LIST_URL,
} from '@components/BackOffice/HomePageSections/utils'
import Layout from '@components/BackOffice/Layout/Layout'
import { useDisclosure } from '@liinkiing/react-hooks'
import { sections_Query } from '@relay/sections_Query.graphql'
import debounce from '@shared/utils/debounce-promise'
import TablePlaceholder from '@ui/Table/TablePlaceholder'
import downloadCSV from '@utils/download-csv'
import { withFeatureFlagRequired } from '@utils/withPageAuthRequired'
import * as React from 'react'
import { useIntl } from 'react-intl'
import { graphql, GraphQLTaggedNode, useLazyLoadQuery } from 'react-relay'

const QUERY: GraphQLTaggedNode = graphql`
  query sections_Query($search: String, $first: Int) {
    ...HomePageSectionList_query @arguments(search: $search, first: $first)
  }
`

const SectionsTab: React.FC = () => {
  const intl = useIntl()
  const [term, setTerm] = React.useState<string>('')
  const [isExporting, setIsExporting] = React.useState(false)
  const { isOpen, onOpen, onClose } = useDisclosure(false)

  const onTermChange = debounce((value: string) => setTerm(value), 400)

  // The search is refetched by HomePageSectionList, so that only the list suspends while the search field keeps its focus
  const queryReference = useLazyLoadQuery<sections_Query>(QUERY, {
    search: null,
    first: CONNECTION_NODES_PER_PAGE,
  })

  // The file follows the search of the list
  const onExport = async () => {
    setIsExporting(true)
    await downloadCSV(term ? `${EXPORT_URL}?search=${encodeURIComponent(term)}` : EXPORT_URL, intl)
    setIsExporting(false)
  }

  return (
    <Flex direction="column" width="100%" spacing="lg" bg="white" borderRadius="accordion" p="lg" justify="flex-start">
      <Flex alignItems="center" justify="space-between" spacing="lg">
        <Flex alignItems="center" spacing="lg">
          <Button
            variant="primary"
            variantColor="primary"
            variantSize="small"
            leftIcon={CapUIIcon.Add}
            onClick={onOpen}
          >
            {intl.formatMessage({ id: 'create-section' })}
          </Button>
          <Search
            onChange={onTermChange}
            value={term}
            placeholder={intl.formatMessage({ id: 'admin.sections.search' })}
            aria-label={intl.formatMessage({ id: 'admin.sections.search' })}
          />
        </Flex>
        <Button
          id="sections-export-button"
          variant="secondary"
          variantColor="primary"
          variantSize="small"
          leftIcon={CapUIIcon.Download}
          isLoading={isExporting}
          onClick={onExport}
        >
          {intl.formatMessage({ id: 'admin.sections.export' })}
        </Button>
      </Flex>

      <React.Suspense fallback={<TablePlaceholder rowsCount={CONNECTION_NODES_PER_PAGE} columnsCount={6} />}>
        <HomePageSectionList queryReference={queryReference} term={term} resetFilters={() => setTerm('')} />
      </React.Suspense>

      <HomePageSectionModal show={isOpen} onClose={onClose} search={term} />
    </Flex>
  )
}

const SectionsPage: React.FC = () => {
  const intl = useIntl()

  return (
    <Layout navTitle={intl.formatMessage({ id: 'admin.label.section' })}>
      <React.Suspense
        fallback={
          <Flex alignItems="center" justifyContent="center">
            <Spinner size={CapUIIconSize.Xxl} color="gray.150" />
          </Flex>
        }
      >
        <SectionsTab />
      </React.Suspense>
    </Layout>
  )
}

export const getServerSideProps = withFeatureFlagRequired(
  'unstable__sonata_migration_to_admin_next',
  SONATA_SECTION_LIST_URL,
)

export default SectionsPage
