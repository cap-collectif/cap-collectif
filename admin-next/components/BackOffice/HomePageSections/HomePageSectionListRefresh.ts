import { HomePageSectionListRefreshQuery } from '@relay/HomePageSectionListRefreshQuery.graphql'
import { environment } from '@utils/relay-environement'
import { graphql } from 'react-relay'
import { fetchQuery } from 'relay-runtime'
import { CONNECTION_NODES_PER_PAGE } from './utils'

// Generated artifacts cannot be imported at runtime in Next: the query is declared with a graphql tag.
// It reads the list fragment with the same arguments, so its result updates the displayed connection.
const QUERY = graphql`
  query HomePageSectionListRefreshQuery($search: String, $first: Int) {
    ...HomePageSectionList_query @arguments(search: $search, first: $first)
  }
`

/**
 * The list is sorted by position on the server: after a write that can change the order, reload its first page.
 * Unlike the refetch of the pagination fragment, fetchQuery updates the list without suspending it.
 */
export const refreshHomePageSectionList = (search: string): Promise<unknown> =>
  fetchQuery<HomePageSectionListRefreshQuery>(environment, QUERY, {
    search: search || null,
    first: CONNECTION_NODES_PER_PAGE,
  }).toPromise()
