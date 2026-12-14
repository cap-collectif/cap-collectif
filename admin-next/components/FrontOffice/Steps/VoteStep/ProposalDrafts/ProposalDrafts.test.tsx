import { CapUIProvider } from '@cap-collectif/ui'
import { render, screen } from '@testing-library/react'
import * as React from 'react'
import { IntlProvider } from 'react-intl'
import ProposalDrafts from './ProposalDrafts'

const useFragment = jest.fn()
const useLazyLoadQuery = jest.fn()
const useAppContext = jest.fn()
const getParticipantCookie = jest.fn()

jest.mock('react-relay', () => ({
  graphql: jest.fn(),
  useFragment: (...args: unknown[]) => useFragment(...args),
  useLazyLoadQuery: (...args: unknown[]) => useLazyLoadQuery(...args),
  usePaginationFragment: () => ({
    data: useLazyLoadQuery.mock.results[useLazyLoadQuery.mock.results.length - 1]?.value?.step,
    hasNext: false,
    isLoadingNext: false,
    loadNext: jest.fn(),
  }),
}))

jest.mock('@components/BackOffice/AppProvider/App.context', () => ({
  useAppContext: () => useAppContext(),
}))

jest.mock('@shared/utils/CookieMonster', () => ({
  __esModule: true,
  default: { getParticipantCookie: () => getParticipantCookie() },
}))

jest.mock('../ProposalForm/ProposalFormModal', () => () => null)

/**
 * @jest-status compliant
 * @jest-reason Protects an anonymous author's access to a pending proposal in the new step view.
 */
describe('ProposalDrafts', () => {
  const step = {
    __typename: 'CollectStep',
    id: 'step-id',
    timeRange: { isOpen: true },
    form: { id: 'form-id', objectType: 'PROPOSAL' },
  }
  const pendingProposal = {
    id: 'pending-proposal',
    title: 'Pending anonymous proposal',
    url: '/proposal/pending',
    notPublishedReason: 'WAITING_MODERATION',
    media: null,
    category: null,
  }

  const renderProposalDrafts = () =>
    render(
      <CapUIProvider>
        <IntlProvider locale="en" messages={{}}>
          <ProposalDrafts step={{} as never} />
        </IntlProvider>
      </CapUIProvider>,
    )

  beforeEach(() => {
    useFragment.mockReturnValue({
      ...step,
    })
    useLazyLoadQuery.mockReturnValue({
      step: {
        viewerProposalsUnpublished: {
          edges: [{ node: pendingProposal }],
        },
      },
    })
  })

  afterEach(() => {
    jest.clearAllMocks()
    window.history.replaceState({}, '', '/')
  })

  it('shows a pending proposal for an anonymous author with a participant token', () => {
    useAppContext.mockReturnValue({ viewerSession: null })
    getParticipantCookie.mockReturnValue('participant-token')

    renderProposalDrafts()

    expect(screen.getByText('Pending anonymous proposal')).not.toBeNull()
    expect(screen.getByRole('link', { name: 'admin.proposal.moderation.publication.view-proposal' }).getAttribute('href')).toBe('/proposal/pending')
  })

  it('shows a private moderation section with a link to the pending proposal', () => {
    useAppContext.mockReturnValue({ viewerSession: { id: 'author-id' } })

    renderProposalDrafts()

    expect(screen.getByText('front.contribution.your-awaiting-moderation')).not.toBeNull()
    expect(screen.getByText('global.draft.only_visible_by_you')).not.toBeNull()
    expect(screen.getByRole('link', { name: 'admin.proposal.moderation.publication.view-proposal' }).getAttribute('href')).toBe('/proposal/pending')
    expect(screen.queryByText('front.contribution.proposal.keep-editing')).toBeNull()
  })

  it.each([undefined, 'other-participant-token'])(
    'links a pending proposal with an email token and participant cookie %s',
    participantToken => {
      useAppContext.mockReturnValue({ viewerSession: null })
      getParticipantCookie.mockReturnValue(participantToken)
      window.history.replaceState({}, '', '/?token=email%2Btoken')
      useLazyLoadQuery.mockReturnValue({
        step: {
          viewerProposalsUnpublished: {
            edges: [{ node: { ...pendingProposal, url: '/proposal/pending?_locale=fr-FR&token=old#details' } }],
          },
        },
      })

      renderProposalDrafts()

      expect(screen.getByRole('link', { name: 'admin.proposal.moderation.publication.view-proposal' }).getAttribute('href'))
        .toBe('/proposal/pending?_locale=fr-FR&token=email%2Btoken#details')
      expect(screen.queryByRole('button', { name: 'front.contribution.proposal.keep-editing' })).toBeNull()
    },
  )

  it('keeps editing available for proposals awaiting email confirmation', () => {
    useAppContext.mockReturnValue({ viewerSession: { id: 'author-id' } })
    useLazyLoadQuery.mockReturnValue({ step: { viewerProposalsUnpublished: { edges: [{ node: { ...pendingProposal, notPublishedReason: 'WAITING_AUTHOR_CONFIRMATION' } }] } } })

    renderProposalDrafts()

    expect(screen.getByRole('button', { name: 'front.contribution.proposal.keep-editing' })).not.toBeNull()
    expect(screen.queryByRole('link', { name: 'admin.proposal.moderation.publication.view-proposal' })).toBeNull()
  })

  it('does not show pending proposals to an anonymous visitor without a token', () => {
    useAppContext.mockReturnValue({ viewerSession: null })
    getParticipantCookie.mockReturnValue(undefined)

    renderProposalDrafts()

    expect(screen.queryByText('Pending anonymous proposal')).toBeNull()
  })

  it('shows pending proposals alongside drafts for an authenticated author', () => {
    useAppContext.mockReturnValue({ viewerSession: { id: 'author-id' } })
    useLazyLoadQuery.mockReturnValue({
      step: {
        viewerProposalDrafts: {
          edges: [{ node: { ...pendingProposal, id: 'draft-proposal', title: 'Existing draft' } }],
        },
        viewerProposalsUnpublished: {
          edges: [{ node: pendingProposal }],
        },
      },
    })

    renderProposalDrafts()

    expect(screen.getByText('Existing draft')).not.toBeNull()
    expect(screen.getByText('Pending anonymous proposal')).not.toBeNull()
  })
})
