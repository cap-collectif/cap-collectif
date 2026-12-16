import { Table } from '@cap-collectif/ui'
import { useLayoutContext } from '@components/BackOffice/Layout/Layout.context'
import { HomePageSectionList_query$key } from '@relay/HomePageSectionList_query.graphql'
import EmptyMessage from '@ui/Table/EmptyMessage'
import * as React from 'react'
import { useIntl } from 'react-intl'
import { graphql, usePaginationFragment } from 'react-relay'
import HomePageSectionItem from './HomePageSectionItem'
import { CONNECTION_NODES_PER_PAGE } from './utils'

const FRAGMENT = graphql`
  fragment HomePageSectionList_query on Query
  @argumentDefinitions(search: { type: "String" }, first: { type: "Int" }, cursor: { type: "String" })
  @refetchable(queryName: "HomePageSectionListPaginationQuery") {
    homePageSections(enabled: null, search: $search, first: $first, after: $cursor)
      @connection(key: "HomePageSectionList_homePageSections", filters: ["search"]) {
      __id
      edges {
        node {
          id
          ...HomePageSectionItem_section
        }
      }
    }
  }
`

type Props = {
  queryReference: HomePageSectionList_query$key
  term: string
  resetFilters: () => void
}

const HomePageSectionList: React.FC<Props> = ({ queryReference, term, resetFilters }) => {
  const intl = useIntl()
  const { contentRef } = useLayoutContext()
  const { data, loadNext, hasNext, refetch } = usePaginationFragment(FRAGMENT, queryReference)
  const firstRendered = React.useRef<true | null>(null)

  React.useEffect(() => {
    if (firstRendered.current) {
      refetch({ search: term || null, first: CONNECTION_NODES_PER_PAGE })
    }

    firstRendered.current = true
  }, [term, refetch])

  const sections = (data.homePageSections.edges ?? [])
    .map(edge => edge?.node)
    .filter((section): section is NonNullable<typeof section> => Boolean(section))
  // A section swaps with its neighbour in the whole list, not in the search results
  const canMove = !term

  return (
    <Table emptyMessage={<EmptyMessage onReset={resetFilters} />} style={{ border: 'none' }} onReset={resetFilters}>
      <Table.Thead>
        <Table.Tr>
          <Table.Th />
          <Table.Th>{intl.formatMessage({ id: 'admin.fields.section.title' })}</Table.Th>
          <Table.Th>{intl.formatMessage({ id: 'admin.fields.section.enabled' })}</Table.Th>
          <Table.Th>{intl.formatMessage({ id: 'admin.fields.section.created_at' })}</Table.Th>
          <Table.Th>{intl.formatMessage({ id: 'admin.fields.section.updated_at' })}</Table.Th>
          <Table.Th />
        </Table.Tr>
      </Table.Thead>
      <Table.Tbody
        useInfiniteScroll={sections.length > 0}
        onScrollToBottom={() => loadNext(CONNECTION_NODES_PER_PAGE)}
        hasMore={hasNext}
        scrollParentRef={contentRef || undefined}
      >
        {sections.map((section, index) => (
          <Table.Tr key={section.id} rowId={`home-page-section-${section.id}`}>
            <HomePageSectionItem
              section={section}
              connectionId={data.homePageSections.__id}
              search={term}
              canMoveUp={canMove && index > 0}
              canMoveDown={canMove && (index < sections.length - 1 || hasNext)}
            />
          </Table.Tr>
        ))}
      </Table.Tbody>
    </Table>
  )
}

export default HomePageSectionList
