import { parseAsString, useQueryStates } from 'nuqs'
import { useMemo } from 'react'
import { getStepDefaultFilters, StepFilterDefaults } from './utils'

/**
 * Proposals filters of a collect or selection step, read from and written to the URL.
 * Every component of the step goes through this hook to apply the same step defaults: the list, the filters
 * modals and the refresh after a proposal creation then target the same Relay connection.
 * A value equal to its default stays out of the URL.
 */
export const useVoteStepQueryFilters = ({ defaultSort, defaultState }: StepFilterDefaults) => {
  const defaultFilters = useMemo(
    () => getStepDefaultFilters({ defaultSort, defaultState }),
    [defaultSort, defaultState],
  )

  const [filters, setFilters] = useQueryStates(
    {
      sort: parseAsString.withDefault(defaultFilters.sort),
      category: parseAsString.withDefault(defaultFilters.category),
      theme: parseAsString.withDefault(defaultFilters.theme),
      status: parseAsString.withDefault(defaultFilters.status),
      state: parseAsString.withDefault(defaultFilters.state),
      userType: parseAsString.withDefault(defaultFilters.userType),
      district: parseAsString.withDefault(defaultFilters.district),
      contributor: parseAsString.withDefault(defaultFilters.contributor),
      term: parseAsString,
      latlng: parseAsString,
      latlngBounds: parseAsString,
    },
    { history: 'push' },
  )

  return { filters, setFilters, defaultFilters }
}

export default useVoteStepQueryFilters
