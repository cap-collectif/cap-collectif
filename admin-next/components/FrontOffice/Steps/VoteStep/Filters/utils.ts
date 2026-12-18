import { DEFAULT_FILTERS, FilterState } from './useVoteStepFilters'

export type StepFilterDefaults = {
  defaultSort?: string | null
  defaultState?: string | null
}

/**
 * Default filters of a step: the API gives its default sort and state, the other filters show everything
 */
export const getStepDefaultFilters = ({ defaultSort, defaultState }: StepFilterDefaults): FilterState => ({
  ...DEFAULT_FILTERS,
  sort: defaultSort?.toLowerCase() ?? DEFAULT_FILTERS.sort,
  state: defaultState ?? DEFAULT_FILTERS.state,
})

/**
 * Whether a filter, the search, the sort or the map area differs from the step defaults
 */
export const differsFromDefaultFilters = (filters: FilterState, defaultFilters: FilterState): boolean =>
  (Object.keys(defaultFilters) as (keyof FilterState)[]).some(key => (filters[key] ?? null) !== defaultFilters[key])

/**
 * Convert URL filters to local state
 */
export const urlFiltersToLocalState = (urlFilters: {
  sort: string
  category: string | null
  theme: string | null
  status: string | null
  state: string | null
  userType: string
  district: string | null
  contributor: string | null
  term: string | null
  latlng: string | null
  latlngBounds: string | null
}): FilterState => ({
  sort: urlFilters.sort,
  category: urlFilters.category,
  theme: urlFilters.theme,
  status: urlFilters.status,
  state: urlFilters.state,
  userType: urlFilters.userType,
  district: urlFilters.district,
  contributor: urlFilters.contributor,
  term: urlFilters.term,
  latlng: urlFilters.latlng,
  latlngBounds: urlFilters.latlngBounds,
})

/**
 * Convert filters to URL params, removing default values
 */
export const filtersToUrlParams = (filters: FilterState, defaultFilters: FilterState) => {
  return Object.fromEntries(
    Object.entries(filters).map(([key, value]) => {
      const defaultValue = defaultFilters[key as keyof FilterState]
      return [key, value !== defaultValue ? value : null]
    }),
  )
}

/**
 * Count active filters (excluding sort, term, latlng, latlngBounds)
 */
export const getActiveFiltersCount = (
  urlFilters: {
    category: string | null
    theme: string | null
    status: string | null
    state: string | null
    userType: string
    district: string | null
    contributor: string | null
  },
  defaultFilters: FilterState,
): number => {
  let count = 0
  const filtersToCount: (keyof FilterState)[] = [
    'category',
    'theme',
    'status',
    'state',
    'userType',
    'district',
    'contributor',
  ]

  filtersToCount.forEach(key => {
    const currentValue = urlFilters[key]
    const defaultValue = defaultFilters[key]
    if (currentValue && currentValue !== defaultValue) {
      count++
    }
  })

  return count
}

/**
 * Get accordion IDs that should be open by default based on active filters
 * Always includes 'sort', plus any accordion with an active filter
 */
export const getDefaultAccordions = (
  urlFilters: {
    category: string | null
    theme: string | null
    district: string | null
    status: string | null
    state: string | null
    userType: string
  },
  defaultFilters: FilterState,
): string[] => {
  const accordions: string[] = ['sort'] // sort must always be open by default

  // Map filter keys to their corresponding accordion IDs
  const filterToAccordionMap: Record<string, string> = {
    category: 'category',
    theme: 'theme',
    district: 'district',
    status: 'status',
    state: 'state',
    userType: 'userType',
  }

  // Check each filter and open its accordion if it's currently amongst active filters
  Object.entries(filterToAccordionMap).forEach(([filterKey, accordionId]) => {
    const currentValue = urlFilters[filterKey as keyof typeof urlFilters]
    const defaultValue = defaultFilters[filterKey as keyof FilterState]
    if (currentValue && currentValue !== defaultValue) {
      accordions.push(accordionId)
    }
  })

  return accordions
}
