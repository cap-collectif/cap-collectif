/* eslint-env jest */
import * as React from 'react'
import { shallow } from 'enzyme'
import InlineSelect from '~ui/InlineSelect'
import { ProjectAdminProposals } from './ProjectAdminProposals'
import { useProjectAdminProposalsContext } from './ProjectAdminPage.context'
import { getWordingEmpty } from './ProjectAdminProposals.utils'

jest.mock('react-redux', () => ({
  ...jest.requireActual('react-redux'),
  useSelector: selector => selector({ default: { parameters: { 'color.btn.primary.bg': '#546E7A' } } }),
}))
jest.mock('react-intl', () => ({
  ...jest.requireActual('react-intl'),
  useIntl: () => ({
    formatMessage: ({ id }, values) => `${id}:${values?.num ?? ''}`,
  }),
}))
jest.mock('react-router-dom', () => ({
  ...jest.requireActual('react-router-dom'),
  useHistory: () => ({ push: jest.fn() }),
}))
jest.mock('@shared/hooks/useFeatureFlag', () => () => false)
jest.mock('~/utils/hooks/useToastingMachine', () => () => ({ isToasting: false }))
jest.mock('./ProjectAdminPage.context', () => ({
  ...jest.requireActual('./ProjectAdminPage.context'),
  useProjectAdminProposalsContext: jest.fn(),
}))

const dispatch = jest.fn()
const moderationFilters = {
  state: 'TO_MODERATE',
  progressState: 'ALL',
  category: 'ALL',
  district: 'ALL',
  theme: 'ALL',
  step: 'collectstepIdf3',
  status: 'ALL',
  term: null,
  analysts: [],
  supervisor: null,
  decisionMaker: null,
}

const project = {
  id: 'UHJvamVjdDpwcm9qZWN0SWRm',
  title: 'Contributions',
  type: { title: 'project.types.participatoryBudgeting' },
  adminAlphaUrl: '/admin/project',
  exportableSteps: [],
  steps: [
    {
      __typename: 'CollectStep',
      id: 'collectstepIdf3',
      title: 'Collect',
      label: 'Collect',
      isProposalModerationEnabled: true,
      statuses: [],
      form: { id: 'proposalformIdfBP3', objectType: 'PROPOSAL', canContact: false },
    },
  ],
  proposals: { totalCount: 0, pageInfo: { hasNextPage: false }, edges: [] },
  proposalsAll: { totalCount: 0 },
  proposalsPublished: { totalCount: 0 },
  proposalsDraft: { totalCount: 0 },
  proposalsTrashed: { totalCount: 0 },
  proposalsArchived: { totalCount: 0 },
  proposalsToModerate: { totalCount: 3 },
}

/**
 * @jest-status compliant
 * @jest-reason Covers the Contributions filter visible to administrators without duplicating the proposal list implementation.
 */
describe('<ProjectAdminProposals /> prior moderation filter', () => {
  beforeEach(() => {
    jest.clearAllMocks()
    ;(useProjectAdminProposalsContext as jest.Mock).mockReturnValue({
      parameters: {
        filters: moderationFilters,
        filtersOrdered: [],
      },
      dispatch,
    })
  })

  it('offers the TO_MODERATE filter with its count and sends the selected state to Contributions', () => {
    const wrapper = shallow(
      <ProjectAdminProposals
        project={project as any}
        themes={[] as any}
        relay={{ hasMore: () => false, isLoading: () => false, loadMore: jest.fn() } as any}
        baseUrl="/admin/project/contributions"
        hasContributionsStep
        viewerIsAdmin
      />,
    )

    const toModerateChoice = wrapper
      .find(InlineSelect.Choice)
      .filterWhere(choice => choice.prop('value') === 'TO_MODERATE')

    expect(toModerateChoice).toHaveLength(1)
    expect(toModerateChoice.prop('children')).toEqual(['admin.proposal.state.to-moderate:', ' ', '(', 3, ')'])

    expect(
      wrapper
        .find(InlineSelect.Choice)
        .map(choice => choice.prop('value'))
        .slice(0, 4),
    ).toEqual(['ALL', 'PUBLISHED', 'TO_MODERATE', 'DRAFT'])

    wrapper.find(InlineSelect).prop('onChange')?.('TO_MODERATE')

    expect(dispatch).toHaveBeenCalledWith({
      type: 'CHANGE_STATE_FILTER',
      payload: 'TO_MODERATE',
    })
  })

  it('hides the TO_MODERATE filter when no collect step enables prior moderation', () => {
    const wrapper = shallow(
      <ProjectAdminProposals
        project={{
          ...project,
          steps: project.steps.map(step => ({ ...step, isProposalModerationEnabled: false })),
        } as any}
        themes={[] as any}
        relay={{ hasMore: () => false, isLoading: () => false, loadMore: jest.fn() } as any}
        baseUrl="/admin/project/contributions"
        hasContributionsStep
        viewerIsAdmin
      />,
    )

    expect(
      wrapper.find(InlineSelect.Choice).filterWhere(choice => choice.prop('value') === 'TO_MODERATE'),
    ).toHaveLength(0)
  })

  it('provides a translation id for an empty pending moderation list', () => {
    expect(getWordingEmpty(false, moderationFilters as any)).toBeNull()
  })

  it('provides an existing fallback id for an unknown proposal state', () => {
    expect(getWordingEmpty(false, { ...moderationFilters, state: 'UNKNOWN' } as any)).toBe(
      'proposition.list.help.text.no.search.result',
    )
  })
})
