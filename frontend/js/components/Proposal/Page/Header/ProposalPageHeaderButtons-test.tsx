/* eslint-env jest */
import React from 'react'
import { ProposalPageHeaderButtons } from './ProposalPageHeaderButtons'
import { $refType, $fragmentRefs } from '~/mocks'
import type { ProposalPageHeaderButtons_proposal$data } from '~relay/ProposalPageHeaderButtons_proposal.graphql'

import { createRoot } from 'react-dom/client'
import type { Root } from 'react-dom/client'
import { act } from 'react-dom/test-utils'
import { Provider } from 'react-redux'
import { createStore } from 'redux'
import { IntlProvider } from 'react-intl'
import { openDeleteProposalModal } from '~/redux/modules/proposal'

// Keep unrelated Relay modals outside this local permissions contract.
jest.mock('~/components/Proposal/Report/ProposalReportButton', () => () => null)
jest.mock('~/components/Utils/ShareButtonDropdown', () => () => null)
jest.mock('../../Delete/ProposalDeleteModal', () => () => null)
jest.mock('../../Edit/ProposalEditModal', () => {
  const { ProposalEditModal } = jest.requireActual('../../Edit/ProposalEditModal')
  const { intlMock } = jest.requireActual('~/mocks')
  const { CapUIProvider } = jest.requireActual('@cap-collectif/ui')
  return (props: React.ComponentProps<typeof ProposalEditModal>) => (
    <CapUIProvider>
      <ProposalEditModal {...props} intl={intlMock} />
    </CapUIProvider>
  )
})
jest.mock('../../Form/ProposalForm', () => ({
  __esModule: true,
  EDIT_MODAL_ANCHOR: '#edit-proposal',
  default: () => <form aria-label="Edit proposal" />,
}))
jest.mock('../../Create/ProposalOtherPanelsModal', () => () => null)
jest.mock('../ProposalDraftAlert', () => () => null)
jest.mock('~/components/Proposal/Vote/ProposalVoteButtonWrapperFragment', () => () => (
  <button id="proposal-vote-btn">Vote</button>
))
jest.mock('~/components/Proposal/Vote/ProposalVoteModal', () => () => null)

const proposal = {
  ' $refType': $refType,
  ' $fragmentRefs': $fragmentRefs,
  id: 'proposalId',
  url: '/slash',
  title: 'OEEEEE',
  pendingRevisions: {
    totalCount: 0,
  },
  author: {
    id: 'authorid',
    slug: 'metal',
    displayName: 'flex',
  },
  canContactAuthor: true,
  contribuable: true,
  form: {
    contribuable: true,
  },
  publicationStatus: 'PUBLISHED',
  currentVotableStep: {
    id: 'stepid',
  },
  isArchived: false,
} as unknown as ProposalPageHeaderButtons_proposal$data
const authorViewer = {
  id: proposal.author.id,
  ' $fragmentSpreads': $fragmentRefs,
  ' $fragmentType': $refType,
}

/**
 * @jest-status compliant
 * @jest-reason Checks visible action labels and user interactions with real buttons and fresh providers.
 */
describe('<ProposalPageHeaderButtons /> author actions', () => {
  let container: HTMLDivElement
  let root: Root
  const initialUrl = window.location.href

  beforeEach(() => {
    container = document.createElement('div')
    document.body.appendChild(container)
    root = createRoot(container)
  })

  afterEach(() => {
    act(() => root.unmount())
    container.remove()
    window.history.replaceState(null, '', initialUrl)
  })

  const renderActions = (
    canEdit: boolean,
    canDelete: boolean,
    viewer: typeof authorViewer | null = authorViewer,
    open = true,
    publicationStatus: 'DRAFT' | 'MODERATED' | 'PUBLISHED' = 'DRAFT',
    votingStep = false,
    revisions = { expired: 0, pending: 0 },
  ) => {
    const dispatch = jest.fn()
    const store = createStore(() => ({ user: { user: null } }))
    act(() => {
      root.render(
        React.createElement(
          Provider,
          { store },
          React.createElement(
            IntlProvider,
            {
              locale: 'en',
              messages: {
                'global.edit': 'Edit',
                'global.delete': 'Delete',
                'expired.review.request': 'Revision expired',
              },
            },
            <ProposalPageHeaderButtons
              step={votingStep ? ({ open: true } as any) : null}
              proposal={{
                ...proposal,
                publicationStatus,
                canContactAuthor: false,
                contribuable: open,
                form: { ...proposal.form, contribuable: open },
                access: { canEdit, canDelete },
                expiredRevisions: { totalCount: revisions.expired },
                pendingRevisions: { totalCount: revisions.pending },
              }}
              viewer={viewer}
              dispatch={dispatch}
              participant={null}
              triggerRequirementsModal={jest.fn()}
            />,
          ),
        ),
      )
    })
    return dispatch
  }

  const button = (label: string) =>
    Array.from(container.querySelectorAll('button')).find(element => element.textContent === label)

  describe.each([true, false])('authenticated author: %s', authenticated => {
    it.each([
      [true, true],
      [true, false],
      [false, true],
      [false, false],
    ])('shows actions allowed by API permissions (edit=%s, delete=%s)', (canEdit, canDelete) => {
      renderActions(canEdit, canDelete, authenticated ? authorViewer : null)
      expect(Boolean(button('Edit'))).toBe(canEdit)
      expect(Boolean(button('Delete'))).toBe(canDelete)
    })
  })

  it.each([
    ['MODERATED', false],
    ['DRAFT', false],
    ['PUBLISHED', true],
  ] as const)('shows the vote action for status %s: %s', (status, visible) => {
    renderActions(true, false, authorViewer, true, status, true)
    expect(Boolean(container.querySelector('#proposal-vote-btn'))).toBe(visible)
  })

  it('does not show author actions to another authenticated user', () => {
    renderActions(true, true, { ...authorViewer, id: 'another-user' })
    expect(button('Edit')).toBeUndefined()
    expect(button('Delete')).toBeUndefined()
  })

  it('does not offer editing or deletion when the collection is closed', () => {
    renderActions(true, true, authorViewer, false)
    expect(button('Edit')).toBeUndefined()
    expect(button('Delete')).toBeUndefined()
  })

  it.each([
    { viewer: authorViewer, link: '#edit-proposal' },
    { viewer: null, link: '?token=participant#edit-proposal' },
  ])('shows only the expiry notice from $link', ({ viewer, link }) => {
    window.history.replaceState(null, '', link)
    renderActions(false, false, viewer, false, 'PUBLISHED', false, { expired: 1, pending: 0 })

    expect(document.body.textContent).toContain('Revision expired')
    expect(document.querySelector('form')).toBeNull()
    expect(container.querySelector('#proposal-edit-button')).toBeNull()
    expect(container.querySelector('#proposal-delete-button')).toBeNull()
  })

  it('allows saving a draft under revision after closure without offering publication', () => {
    window.history.replaceState(null, '', '#edit-proposal')
    renderActions(true, false, authorViewer, false, 'DRAFT', false, { expired: 0, pending: 1 })

    expect(document.querySelector('#confirm-proposal-create-as-draft')).not.toBeNull()
    expect(document.querySelector('#confirm-proposal-edit')).toBeNull()
  })

  it('keeps the form available when another revision is still pending', () => {
    window.history.replaceState(null, '', '#edit-proposal')
    renderActions(true, false, authorViewer, false, 'PUBLISHED', false, { expired: 1, pending: 1 })

    expect(document.querySelector('form[aria-label="Edit proposal"]')).not.toBeNull()
  })

  it('does not open a pending revision from a token link without edit permission', () => {
    window.history.replaceState(null, '', '?token=invalid#edit-proposal')
    renderActions(false, false, null, false, 'PUBLISHED', false, { expired: 1, pending: 1 })

    expect(document.querySelector('form')).toBeNull()
    expect(document.body.textContent).not.toContain('Revision expired')
  })

  it('opens the edit dialog when the author clicks Edit', () => {
    renderActions(true, false)
    const editButton = button('Edit')
    expect(editButton).toBeDefined()
    act(() => editButton?.click())
    expect(document.querySelector('form[aria-label="Edit proposal"]')).not.toBeNull()
  })

  it('requests deletion when the author clicks Delete', () => {
    const dispatch = renderActions(false, true)
    const deleteButton = button('Delete')
    expect(deleteButton).toBeDefined()
    act(() => deleteButton?.click())
    expect(dispatch).toHaveBeenCalledWith(openDeleteProposalModal())
  })
})
