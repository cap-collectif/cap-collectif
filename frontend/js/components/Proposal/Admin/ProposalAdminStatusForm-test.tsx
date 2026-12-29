/* eslint-env jest */
import * as React from 'react'
import { shallow } from 'enzyme'
import { createRoot } from 'react-dom/client'
import { act } from 'react-dom/test-utils'
import { IntlProvider } from 'react-intl'
import { Provider } from 'react-redux'
import { combineReducers, createStore } from 'redux'
import { reducer as formReducer, initialize } from 'redux-form'
import {
  onSubmit,
  mapStateToProps,
  ProposalAdminStatusForm,
  StatusFormWithConnect,
  StatusFormWithIntl,
  validateProposalAdminStatusForm,
} from './ProposalAdminStatusForm'
import ChangeProposalPublicationStatusMutation from '../../../mutations/ChangeProposalPublicationStatusMutation'
import DeleteProposalMutation from '../../../mutations/DeleteProposalMutation'
import { intlMock, $refType } from '../../../mocks'
import { toast } from '~ds/Toast'

jest.mock('~ds/Toast', () => ({ toast: jest.fn() }))

/**
 * @jest-status legacy
 * @jest-reason Uses the historical Enzyme renderer and component-tree or instance assertions instead of
 * public DOM behavior.
 */
describe('<ProposalAdminStatusForm />', () => {
  /**
   * @jest-status compliant
   * @jest-reason Exercises the confirmed back-office deletion for both proposal ownerships.
   */
  it.each([
    { isViewer: true, rejected: false },
    { isViewer: false, rejected: false },
    { isViewer: false, rejected: true },
  ])('requests administrative deletion (author: $isViewer, rejected: $rejected)', async ({ isViewer, rejected }) => {
    const container = document.createElement('div')
    const root = createRoot(container)
    const store = createStore(combineReducers({ form: formReducer, user: () => ({ user: { roles: ['ROLE_ADMIN'] } }) }))
    const proposal = {
      id: 'proposal1',
      author: { isViewer, isEmailConfirmed: true },
      adminAccess: { canDelete: true },
      publicationStatus: 'PUBLISHED',
    }
    const confirm = jest.spyOn(window, 'confirm').mockReturnValue(true)
    const commit = jest.spyOn(DeleteProposalMutation, 'commit').mockResolvedValue({ deleteProposal: null })
    if (rejected) commit.mockRejectedValueOnce(new Error("Can't delete proposal"))
    try {
      act(() => {
        root.render(
          React.createElement(
            Provider,
            { store },
            React.createElement(
              IntlProvider,
              { locale: 'fr', messages: { 'global.delete': 'Supprimer', 'global.failure': 'Échec' } },
              <StatusFormWithIntl proposal={proposal as any} />,
            ),
          ),
        )
      })
      const button = Array.from(container.querySelectorAll('button')).find(node => node.textContent === 'Supprimer')
      await act(async () => button?.click())
      expect(confirm).toHaveBeenCalledTimes(1)
      expect(commit).toHaveBeenCalledWith({ input: { proposalId: proposal.id, asAdmin: true } })
      if (rejected) expect(toast).toHaveBeenCalledWith({ content: 'Échec', variant: 'warning' })
      else expect(toast).not.toHaveBeenCalled()
    } finally {
      act(() => root.unmount())
      confirm.mockRestore()
      commit.mockRestore()
      jest.clearAllMocks()
    }
  })

  it('injects Intl outside Redux Form so its submit callback receives the active locale', () => {
    expect(StatusFormWithConnect.displayName).toBe('Connect(ReduxForm)')
    expect(StatusFormWithIntl.displayName).toBe('injectIntl(Connect(ReduxForm))')
  })

  it('renders the server status selected after Redux Form is initialized', () => {
    const container = document.createElement('div')
    const root = createRoot(container)
    const store = createStore(
      combineReducers({
        form: formReducer,
        user: () => ({ user: { roles: ['ROLE_SUPER_ADMIN'] } }),
      }),
    )
    const proposal = {
      id: 'proposal1',
      ' $refType': $refType,
      trashedReason: null,
      requiresPriorModeration: true,
      moderatedAt: '2026-11-25T14:01:12+00:00',
      updatedAt: '2026-11-25T14:01:12+00:00',
      author: { id: 'author1', isViewer: false, isEmailConfirmed: true },
      authorEmail: 'soon@yopmail.com',
      deletedAt: null,
      publicationStatus: 'PUBLISHED',
    }

    document.body.appendChild(container)
    try {
      act(() => {
        root.render(
          <Provider store={store}>
            <IntlProvider locale="fr" messages={{}}>
              <StatusFormWithIntl proposal={proposal as any} />
            </IntlProvider>
          </Provider>,
        )
      })
      act(() => {
        store.dispatch(initialize('proposal-admin-status', { publicationStatus: 'PUBLISHED', trashedReason: null }))
      })

      const published = Array.from(container.querySelectorAll<HTMLInputElement>('input')).find(
        input => input.value === 'PUBLISHED',
      )
      expect(published?.checked).toBe(true)
    } finally {
      act(() => root.unmount())
      container.remove()
    }
  })

  /**
   * @jest-status compliant
   * @jest-reason Verifies the selected state in the rendered form.
   */
  it.each(['UNPUBLISHED', 'DRAFT'])('hides deletion while the author confirms their email (%s)', publicationStatus => {
    const container = document.createElement('div')
    const root = createRoot(container)
    const store = createStore(
      combineReducers({
        form: formReducer,
        user: () => ({ user: { roles: ['ROLE_ADMIN'] } }),
      }),
    )
    const proposal = {
      id: 'proposal1',
      requiresPriorModeration: true,
      moderatedAt: null,
      author: { id: 'author1', isViewer: false, isEmailConfirmed: false },
      authorEmail: 'author@example.com',
      adminAccess: { canDelete: false },
      publicationStatus,
      trashedReason: null,
      deletedAt: null,
    }
    document.body.appendChild(container)
    try {
      act(() => {
        root.render(
          <Provider store={store}>
            <IntlProvider locale="fr" messages={{}}>
              <StatusFormWithIntl proposal={proposal as any} />
            </IntlProvider>
          </Provider>,
        )
      })
      expect(container.querySelector('button.btn-danger')).toBeNull()
      if (publicationStatus === 'DRAFT') return
      expect(container.querySelector<HTMLInputElement>('input[value="UNPUBLISHED"]')?.checked).toBe(true)
      act(() => {
        container.querySelector<HTMLInputElement>('input[value="PUBLISHED"]')?.click()
      })
      expect(container.querySelector<HTMLInputElement>('input[value="UNPUBLISHED"]')).not.toBeNull()
      act(() => {
        container.querySelector<HTMLInputElement>('input[value="UNPUBLISHED"]')?.click()
      })
      expect(container.querySelector<HTMLInputElement>('input[value="UNPUBLISHED"]')?.checked).toBe(true)
    } finally {
      act(() => root.unmount())
      container.remove()
    }
  })

  /**
   * @jest-status compliant
   * @jest-reason Exercises returning to the initial moderation state through the form.
   */
  it('disables saving when returning to pending moderation after entering a refusal reason', () => {
    const container = document.createElement('div')
    const root = createRoot(container)
    const store = createStore(
      combineReducers({ form: formReducer, user: () => ({ user: { roles: ['ROLE_SUPER_ADMIN'] } }) }),
    )
    const proposal = {
      id: 'proposal1',
      requiresPriorModeration: true,
      moderatedAt: null,
      author: { id: 'author1', isViewer: false, isEmailConfirmed: true },
      authorEmail: 'author@example.com',
      publicationStatus: 'MODERATED',
      trashedReason: null,
      deletedAt: null,
    }
    document.body.appendChild(container)
    try {
      act(() => {
        root.render(
          <Provider store={store}>
            <IntlProvider locale="fr" messages={{}}>
              <StatusFormWithIntl proposal={proposal as any} />
            </IntlProvider>
          </Provider>,
        )
      })
      act(() => {
        container.querySelector<HTMLInputElement>('input[value="TRASHED"]')?.click()
      })
      const reason = container.querySelector<HTMLTextAreaElement>('#trashedReason')
      expect(reason).not.toBeNull()
      act(() => {
        const setter = Object.getOwnPropertyDescriptor(HTMLTextAreaElement.prototype, 'value')?.set
        setter?.call(reason, 'Refusal reason')
        reason?.dispatchEvent(new Event('input', { bubbles: true }))
      })
      expect(container.querySelector<HTMLButtonElement>('#proposal-change-state')?.disabled).toBe(false)
      act(() => {
        container.querySelector<HTMLInputElement>('input[value="MODERATED"]')?.click()
      })
      expect(container.querySelector<HTMLButtonElement>('#proposal-change-state')?.disabled).toBe(true)
      act(() => {
        container.querySelector<HTMLInputElement>('input[value="TRASHED"]')?.click()
      })
      expect(container.querySelector<HTMLTextAreaElement>('#trashedReason')?.value).toBe('')
    } finally {
      act(() => root.unmount())
      container.remove()
    }
  })

  it('keeps the server status while Redux Form is temporarily reset during a Relay refresh', () => {
    const proposal = {
      id: 'proposal1',
      publicationStatus: 'PUBLISHED',
      trashedReason: null,
    }

    expect(
      mapStateToProps({ form: {}, user: { user: { roles: ['ROLE_SUPER_ADMIN'] } } } as any, { proposal } as any)
        .publicationStatus,
    ).toBe('PUBLISHED')
  })

  it('allows an administrator to change a pending moderation status', () => {
    const proposal = {
      id: 'proposal1',
      publicationStatus: 'MODERATED',
    }

    expect(
      mapStateToProps({ form: {}, user: { user: { roles: ['ROLE_ADMIN'] } } } as any, { proposal } as any)
        .canChangeStatus,
    ).toBe(true)
  })

  /**
   * @jest-status compliant
   * @jest-reason Checks the first hidden refusal in the rendered status form.
   */
  it('offers hidden content on the first moderation decision and requires a reason', () => {
    const container = document.createElement('div')
    const root = createRoot(container)
    const store = createStore(combineReducers({ form: formReducer, user: () => ({ user: { roles: ['ROLE_ADMIN'] } }) }))
    const proposal = {
      id: 'proposal1',
      requiresPriorModeration: true,
      form: { step: { isProposalModerationEnabled: true } },
      moderatedAt: null,
      publicationStatus: 'MODERATED',
      adminAccess: { canDelete: false },
      trashedReason: null,
      deletedAt: null,
      author: { id: 'author1', isViewer: false, isEmailConfirmed: true },
      authorEmail: 'author@example.com',
    }
    document.body.appendChild(container)
    try {
      act(() => {
        root.render(
          <Provider store={store}>
            <IntlProvider
              locale="fr"
              messages={{ 'author-will-be-notified-of-this-message': 'L’auteur sera notifié de votre choix' }}
            >
              <StatusFormWithIntl proposal={proposal as any} />
            </IntlProvider>
          </Provider>,
        )
      })
      const hidden = container.querySelector<HTMLInputElement>('input[value="TRASHED_NOT_VISIBLE"]')
      expect(hidden).not.toBeNull()
      act(() => {
        hidden?.click()
      })
      expect(container.querySelector('button.btn-danger')).toBeNull()
      expect(container.querySelector<HTMLButtonElement>('#proposal-change-state')?.disabled).toBe(true)
      expect(container.textContent).toContain(
        "Obligatoire. Affiché publiquement dans la corbeille du projet et envoyé à l'auteur.",
      )
      expect(
        validateProposalAdminStatusForm({ publicationStatus: 'TRASHED_NOT_VISIBLE', trashedReason: ' ' }, {
          proposal,
        } as any),
      ).toEqual({ trashedReason: 'admin.proposal.moderation.reason-required' })
      act(() => {
        root.render(
          <Provider store={store}>
            <IntlProvider
              locale="fr"
              messages={{ 'author-will-be-notified-of-this-message': 'L’auteur sera notifié de votre choix' }}
            >
              <StatusFormWithIntl proposal={{ ...proposal, authorEmail: null } as any} />
            </IntlProvider>
          </Provider>,
        )
      })
      expect(container.textContent).toContain(
        "Obligatoire. Affiché publiquement dans la corbeille du projet et envoyé à l'auteur.",
      )
      act(() => {
        container.querySelector<HTMLInputElement>('input[value="TRASHED"]')?.click()
      })
      expect(container.textContent).toContain(
        "Obligatoire. Affiché publiquement dans la corbeille du projet et envoyé à l'auteur.",
      )
    } finally {
      act(() => root.unmount())
      container.remove()
    }
  })

  /**
   * @jest-status compliant
   * @jest-reason Verifies the administrator cannot change the state of a deleted proposal.
   */
  it('disables publication status for an administrator when the proposal is deleted', () => {
    const container = document.createElement('div')
    const root = createRoot(container)
    const store = createStore(combineReducers({ form: formReducer, user: () => ({ user: { roles: ['ROLE_ADMIN'] } }) }))
    const proposal = {
      id: 'proposal1',
      requiresPriorModeration: false,
      moderatedAt: null,
      author: { id: 'author1', isViewer: false, isEmailConfirmed: true },
      authorEmail: 'author@example.com',
      publicationStatus: 'DELETED',
      trashedReason: null,
      deletedAt: '2026-11-25T14:00:00+00:00',
    }
    document.body.appendChild(container)
    try {
      act(() => {
        root.render(
          <Provider store={store}>
            <IntlProvider locale="fr" messages={{}}>
              <StatusFormWithIntl proposal={proposal as any} />
            </IntlProvider>
          </Provider>,
        )
      })
      expect(container.querySelector<HTMLInputElement>('input[value="DELETED"]')?.checked).toBe(true)
      expect(container.querySelector('.btn-group.disabled')).not.toBeNull()
    } finally {
      act(() => root.unmount())
      container.remove()
    }
  })

  it('render correctly if unpublished', () => {
    const proposalUnpulished = {
      id: 'proposal1',
      adminAccess: { canDelete: true },
      ' $refType': $refType,
      trashedReason: null,
      author: {
        id: 'author1',
        isViewer: false,
        isEmailConfirmed: false,
      },
      authorEmail: 'soon@yopmail.com',
      deletedAt: null,
      publicationStatus: 'UNPUBLISHED',
    }
    const wrapper = shallow(
      <ProposalAdminStatusForm
        publicationStatus="UNPUBLISHED"
        isSuperAdmin
        pristine
        invalid={false}
        valid={false}
        submitSucceeded={false}
        submitFailed={false}
        submitting={false}
        dispatch={jest.fn()}
        proposal={proposalUnpulished}
        handleSubmit={jest.fn()}
        intl={intlMock}
      />,
    )
    expect(wrapper).toMatchSnapshot()
  })
  it('render correctly if published', () => {
    const proposalPubblished = {
      id: 'proposal1',
      adminAccess: { canDelete: true },
      ' $refType': $refType,
      author: {
        id: 'author1',
        isEmailConfirmed: true,
        isViewer: false,
      },
      authorEmail: 'soon@yopmail.com',
      trashedReason: null,
      deletedAt: null,
      publicationStatus: 'PUBLISHED',
    }
    const wrapper = shallow(
      <ProposalAdminStatusForm
        publicationStatus="PUBLISHED"
        isSuperAdmin
        pristine
        invalid={false}
        valid={false}
        submitSucceeded={false}
        submitFailed={false}
        submitting={false}
        dispatch={jest.fn()}
        proposal={proposalPubblished}
        handleSubmit={jest.fn()}
        intl={intlMock}
      />,
    )
    expect(wrapper).toMatchSnapshot()
  })

  it('does not offer pending moderation after a decision', () => {
    const proposal = {
      id: 'proposal1',
      ' $refType': $refType,
      trashedReason: null,
      requiresPriorModeration: true,
      moderatedAt: '2026-11-23T15:30:00+00:00',
      author: {
        id: 'author1',
        isViewer: true,
        isEmailConfirmed: true,
      },
      authorEmail: 'soon@yopmail.com',
      deletedAt: null,
      publicationStatus: 'TRASHED',
    }
    const dispatch = jest.fn()
    const wrapper = shallow(
      <ProposalAdminStatusForm
        publicationStatus="TRASHED"
        isSuperAdmin
        pristine
        invalid={false}
        valid={false}
        submitSucceeded={false}
        submitFailed={false}
        submitting={false}
        dispatch={dispatch}
        proposal={proposal}
        handleSubmit={jest.fn()}
        intl={intlMock}
      />,
    )

    expect(wrapper.find({ value: 'MODERATED' })).toHaveLength(0)
  })

  it('reports an author update and sends the displayed update timestamp with a moderation decision', async () => {
    const onProposalConflict = jest.fn()
    const proposal = {
      id: 'proposal1',
      requiresPriorModeration: true,
      moderatedAt: null,
      updatedAt: '2026-11-25T10:30:00+00:00',
      author: { id: 'author1', isViewer: false, isEmailConfirmed: true },
      authorEmail: 'soon@yopmail.com',
      publicationStatus: 'MODERATED',
    }
    jest
      .spyOn(ChangeProposalPublicationStatusMutation, 'commit')
      .mockRejectedValue(new Error('admin.proposal.moderation.updated-since-displayed'))

    await onSubmit({ publicationStatus: 'PUBLISHED', trashedReason: null }, jest.fn(), {
      proposal,
      onProposalConflict,
    } as any)

    expect(ChangeProposalPublicationStatusMutation.commit).toHaveBeenCalledWith(
      expect.objectContaining({
        input: expect.objectContaining({ expectedUpdatedAt: '2026-11-25T10:30:00+00:00' }),
      }),
    )
    expect(onProposalConflict).toHaveBeenCalledWith({
      id: 'admin.proposal.moderation.updated-since-displayed',
    })
  })

  it('formats an obsolete moderation decision with the active interface locale', async () => {
    const onProposalConflict = jest.fn()
    const intl = {
      ...intlMock,
      formatDate: jest.fn(() => '25/11/2026'),
      formatTime: jest.fn(() => '11:01'),
    }
    const proposal = {
      id: 'proposal1',
      requiresPriorModeration: true,
      moderatedAt: null,
      updatedAt: '2026-11-25T10:30:00+00:00',
      author: { id: 'author1', isViewer: false, isEmailConfirmed: true },
      authorEmail: 'soon@yopmail.com',
      publicationStatus: 'MODERATED',
    }
    jest.spyOn(ChangeProposalPublicationStatusMutation, 'commit').mockRejectedValue({
      message: 'admin.proposal.moderation.already-moderated',
      extensions: { moderatedBy: 'admin', moderatedAt: '2026-11-25T11:01:00+00:00' },
    })

    await onSubmit({ publicationStatus: 'PUBLISHED', trashedReason: null }, jest.fn(), {
      proposal,
      intl,
      onProposalConflict,
    } as any)

    expect(onProposalConflict).toHaveBeenCalledWith({
      id: 'admin.proposal.moderation.already-moderated',
      values: {
        administrator: 'admin',
        date: '25/11/2026',
        time: '11:01',
      },
    })
  })

  it('keeps the reason optional for a non-moderated proposal', () => {
    const proposal = {
      id: 'proposal1',
      ' $refType': $refType,
      trashedReason: null,
      requiresPriorModeration: false,
      author: {
        id: 'author1',
        isViewer: false,
        isEmailConfirmed: true,
      },
      authorEmail: 'soon@yopmail.com',
      deletedAt: null,
      publicationStatus: 'PUBLISHED',
    }

    expect(
      validateProposalAdminStatusForm({ publicationStatus: 'TRASHED', trashedReason: '   ' }, { proposal }),
    ).toEqual({})
  })

  it.each([true, false])('uses the current step setting independently of the deposit setting (%s)', enabled => {
    const proposal = {
      requiresPriorModeration: !enabled,
      form: { step: { isProposalModerationEnabled: enabled } },
    } as any
    for (const publicationStatus of ['TRASHED', 'TRASHED_NOT_VISIBLE'] as const) {
      expect(validateProposalAdminStatusForm({ publicationStatus, trashedReason: '  ' }, { proposal })).toEqual(
        enabled ? { trashedReason: 'admin.proposal.moderation.reason-required' } : {},
      )
    }
  })

  it('requires a reason for the initial decision even after moderation is disabled', () => {
    const proposal = {
      requiresPriorModeration: true,
      publicationStatus: 'MODERATED',
      moderatedAt: null,
      form: { step: { isProposalModerationEnabled: false } },
    } as any
    for (const publicationStatus of ['TRASHED', 'TRASHED_NOT_VISIBLE'] as const) {
      expect(validateProposalAdminStatusForm({ publicationStatus, trashedReason: '  ' }, { proposal })).toEqual({
        trashedReason: 'admin.proposal.moderation.reason-required',
      })
    }
  })

  it('requires a reason for every visible trash action on a moderated proposal', () => {
    const proposal = {
      id: 'proposal1',
      ' $refType': $refType,
      trashedReason: null,
      requiresPriorModeration: true,
      form: { step: { isProposalModerationEnabled: true } },
      moderatedAt: '2026-11-21T10:30:00+00:00',
      author: {
        id: 'author1',
        isViewer: false,
        isEmailConfirmed: true,
      },
      authorEmail: 'soon@yopmail.com',
      deletedAt: null,
      publicationStatus: 'PUBLISHED',
    }
    const wrapper = shallow(
      <ProposalAdminStatusForm
        publicationStatus="TRASHED"
        isSuperAdmin
        pristine={false}
        invalid={false}
        valid
        submitSucceeded={false}
        submitFailed={false}
        submitting={false}
        dispatch={jest.fn()}
        proposal={proposal}
        handleSubmit={jest.fn()}
        intl={intlMock}
      />,
    )

    expect(wrapper.find({ value: 'TRASHED_NOT_VISIBLE' })).toHaveLength(1)
    expect(wrapper.find({ name: 'trashedReason' }).prop('required')).toBe(true)
    wrapper.setProps({ publicationStatus: 'TRASHED_NOT_VISIBLE' })
    expect(wrapper.find({ name: 'trashedReason' }).prop('required')).toBe(true)
    for (const publicationStatus of ['TRASHED', 'TRASHED_NOT_VISIBLE'] as const) {
      expect(validateProposalAdminStatusForm({ publicationStatus, trashedReason: '   ' }, { proposal })).toEqual({
        trashedReason: 'admin.proposal.moderation.reason-required',
      })
      expect(validateProposalAdminStatusForm({ publicationStatus, trashedReason: 'Reason' }, { proposal })).toEqual({})
    }
  })
})
