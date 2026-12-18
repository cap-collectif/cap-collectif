/* eslint-env jest */
import { DEFAULT_FILTERS } from './useVoteStepFilters'
import {
  differsFromDefaultFilters,
  filtersToUrlParams,
  getActiveFiltersCount,
  getDefaultAccordions,
  getStepDefaultFilters,
} from './utils'

const urlFilters = (state: string) => ({
  category: 'ALL',
  theme: 'ALL',
  status: 'ALL',
  state,
  userType: 'ALL',
  district: 'ALL',
  contributor: 'ALL',
})

describe('getStepDefaultFilters', () => {
  it('uses the default sort and state the API gives for the step', () => {
    expect(getStepDefaultFilters({ defaultSort: 'LAST', defaultState: 'PUBLISHED' })).toEqual({
      ...DEFAULT_FILTERS,
      sort: 'last',
      state: 'PUBLISHED',
    })
  })

  it('shows every proposal in a random order without step defaults', () => {
    expect(getStepDefaultFilters({ defaultSort: null, defaultState: null })).toEqual(DEFAULT_FILTERS)
  })
})

describe('step default filters', () => {
  const archivingDefaults = getStepDefaultFilters({ defaultSort: 'last', defaultState: 'PUBLISHED' })

  it('keeps the default state out of the URL', () => {
    expect(filtersToUrlParams(archivingDefaults, archivingDefaults).state).toBeNull()
  })

  it('keeps "all states" in the URL when it is not the default', () => {
    expect(filtersToUrlParams({ ...archivingDefaults, state: 'ALL' }, archivingDefaults).state).toBe('ALL')
  })

  it('keeps a random order in the URL when the step sorts proposals otherwise', () => {
    expect(filtersToUrlParams({ ...archivingDefaults, sort: 'random' }, archivingDefaults).sort).toBe('random')
    expect(filtersToUrlParams(archivingDefaults, archivingDefaults).sort).toBeNull()
  })

  it('does not count the default state as an active filter', () => {
    expect(getActiveFiltersCount(urlFilters('PUBLISHED'), archivingDefaults)).toBe(0)
    expect(getActiveFiltersCount(urlFilters('ALL'), archivingDefaults)).toBe(1)
  })

  it('opens the state accordion only when the state differs from the default', () => {
    expect(getDefaultAccordions(urlFilters('PUBLISHED'), archivingDefaults)).toEqual(['sort'])
    expect(getDefaultAccordions(urlFilters('ALL'), archivingDefaults)).toEqual(['sort', 'state'])
  })
})

describe('differsFromDefaultFilters', () => {
  const archivingDefaults = getStepDefaultFilters({ defaultSort: 'random', defaultState: 'PUBLISHED' })

  it('is false for the step defaults', () => {
    expect(differsFromDefaultFilters(archivingDefaults, archivingDefaults)).toBe(false)
  })

  it('is true when only the state differs from the step default', () => {
    expect(differsFromDefaultFilters({ ...archivingDefaults, state: 'ARCHIVED' }, archivingDefaults)).toBe(true)
  })

  it('is true with a search or a map area', () => {
    expect(differsFromDefaultFilters({ ...archivingDefaults, term: 'parc' }, archivingDefaults)).toBe(true)
    expect(differsFromDefaultFilters({ ...archivingDefaults, latlngBounds: '[[1,2],[3,4]]' }, archivingDefaults)).toBe(
      true,
    )
  })
})
