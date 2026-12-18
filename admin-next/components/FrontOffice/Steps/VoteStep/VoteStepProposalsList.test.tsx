import React from 'react'
import { render, screen } from '@testing-library/react'
import { IntlProvider } from 'react-intl'
import { usePaginationFragment } from 'react-relay'
import VoteStepProposalsList from './VoteStepProposalsList'
import VoteStepResultsAnnouncer from './VoteStepResultsAnnouncer'

jest.mock('@cap-collectif/ui', () => ({
  Box: ({ children }) => <div>{children}</div>,
  Grid: ({ children }) => <div>{children}</div>,
}))
jest.mock('react-relay', () => ({ graphql: jest.fn(), usePaginationFragment: jest.fn() }))
jest.mock('nuqs', () => jest.requireActual('tests/nuqsUrlMock').nuqsUrlMock)
jest.mock('@shared/projectCard/ProjectsListSkeleton', () => () => <div data-testid="proposals-skeleton" />)
jest.mock('@components/FrontOffice/ProposalCard/ProposalCard', () => ({ proposal }) => (
  <div data-testid="proposal-card">{proposal.id}</div>
))
jest.mock('./VoteStepEmptyList', () => () => <div data-testid="empty-list" />)

describe('VoteStepProposalsList', () => {
  afterEach(() => {
    window.history.replaceState(null, '', '/')
  })

  it('keeps the list skeleton while the proposals connection is unavailable', () => {
    ;(usePaginationFragment as jest.Mock).mockReturnValue({
      data: { __typename: 'CollectStep', mainView: 'GRID', proposals: undefined },
      refetch: jest.fn(),
    })

    render(
      <VoteStepProposalsList
        step={{} as any}
        templateColumns={{ base: '1fr', tablet: 'repeat(2, 1fr)', desktop: 'repeat(3, 1fr)' }}
        triggerRequirementModal={jest.fn()}
      />,
    )

    expect(screen.getByTestId('proposals-skeleton')).toBeTruthy()
    expect(screen.queryByTestId('empty-list')).toBeNull()
  })

  it('reorders the cards when optimistic vote counters change', () => {
    const data = {
      __typename: 'CollectStep',
      mainView: 'GRID',
      defaultSort: 'VOTES',
      form: { objectType: 'PROPOSAL' },
      proposals: {
        edges: [
          { node: { id: 'proposal-a', votes: { totalCount: 1, totalPointsCount: 1 } } },
          { node: { id: 'proposal-b', votes: { totalCount: 2, totalPointsCount: 2 } } },
        ],
      },
    }
    ;(usePaginationFragment as jest.Mock).mockReturnValue({ data, refetch: jest.fn() })

    const { rerender } = render(
      <VoteStepProposalsList
        step={{} as any}
        templateColumns={{ base: '1fr', tablet: 'repeat(2, 1fr)', desktop: 'repeat(3, 1fr)' }}
        triggerRequirementModal={jest.fn()}
      />,
    )

    expect(screen.getAllByTestId('proposal-card').map(card => card.textContent)).toEqual(['proposal-b', 'proposal-a'])

    data.proposals = {
      ...data.proposals,
      edges: [{ node: { id: 'proposal-a', votes: { totalCount: 3, totalPointsCount: 1 } } }, data.proposals.edges[1]],
    }
    rerender(
      <VoteStepProposalsList
        step={{} as any}
        templateColumns={{ base: '1fr', tablet: 'repeat(2, 1fr)', desktop: 'repeat(3, 1fr)' }}
        triggerRequirementModal={jest.fn()}
      />,
    )

    expect(screen.getAllByTestId('proposal-card').map(card => card.textContent)).toEqual(['proposal-a', 'proposal-b'])

    window.history.replaceState(null, '', '/?sort=points')
    data.proposals = {
      ...data.proposals,
      edges: [
        { node: { id: 'proposal-a', votes: { totalCount: 3, totalPointsCount: 1 } } },
        { node: { id: 'proposal-b', votes: { totalCount: 2, totalPointsCount: 4 } } },
      ],
    }
    rerender(
      <VoteStepProposalsList
        step={{} as any}
        templateColumns={{ base: '1fr', tablet: 'repeat(2, 1fr)', desktop: 'repeat(3, 1fr)' }}
        triggerRequirementModal={jest.fn()}
      />,
    )

    expect(screen.getAllByTestId('proposal-card').map(card => card.textContent)).toEqual(['proposal-b', 'proposal-a'])
  })

  it('announces the number of results when only the state filter changes', () => {
    const stepWithResults = (totalCount: number) => ({
      __typename: 'CollectStep',
      mainView: 'GRID',
      defaultSort: 'RANDOM',
      defaultState: 'PUBLISHED',
      form: { objectType: 'PROPOSAL' },
      proposals: {
        totalCount,
        edges: [{ node: { id: 'proposal-a', votes: { totalCount: 0, totalPointsCount: 0 } } }],
      },
    })
    const renderList = () => (
      <IntlProvider locale="fr" messages={{ 'search-results-count': '{count} résultats' }}>
        <VoteStepResultsAnnouncer>
          <VoteStepProposalsList
            step={{} as any}
            templateColumns={{ base: '1fr', tablet: 'repeat(2, 1fr)', desktop: 'repeat(3, 1fr)' }}
            triggerRequirementModal={jest.fn()}
          />
        </VoteStepResultsAnnouncer>
      </IntlProvider>
    )
    ;(usePaginationFragment as jest.Mock).mockReturnValue({ data: stepWithResults(7), refetch: jest.fn() })
    const { rerender } = render(renderList())

    window.history.replaceState(null, '', '/?state=ARCHIVED')
    ;(usePaginationFragment as jest.Mock).mockReturnValue({ data: stepWithResults(3), refetch: jest.fn() })
    rerender(renderList())

    expect(screen.getByRole('status').textContent).toBe('3 résultats')
  })
})
