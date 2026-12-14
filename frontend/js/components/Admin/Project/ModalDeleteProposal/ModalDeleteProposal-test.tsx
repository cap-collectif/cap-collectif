/* eslint-env jest */
import * as React from 'react'
import { shallow } from 'enzyme'

let mockReduxFormConfig: any

jest.mock('react-relay', () => ({
  createFragmentContainer: Component => Component,
  graphql: jest.fn(),
}))

jest.mock('redux-form', () => ({
  ...jest.requireActual('redux-form'),
  reduxForm: config => {
    mockReduxFormConfig = config
    return Component => Component
  },
  submit: jest.fn(),
}))

import { ModalDeleteProposal } from './ModalDeleteProposal'
import ChangeProposalPublicationStatusMutation from '../../../../mutations/ChangeProposalPublicationStatusMutation'

const moderationReasonRequiredKey = 'admin.proposal.moderation.reason-required'

const proposal = {
  adminUrl: 'https://capco.dev/admin/capco/app/proposal/proposal1/edit?_locale=fr-FR',
  id: 'proposal1',
  moderatedAt: null,
  updatedAt: null,
  publicationStatus: 'MODERATED',
  author: {
    id: 'author1',
    email: 'author@example.test',
    isEmailConfirmed: true,
    isViewer: false,
  },
}

const intl = {
  formatDate: jest.fn(() => '21/11/2026'),
  formatMessage: jest.fn(),
  formatTime: jest.fn(() => '11:30'),
} as any

const props = (requiresPriorModeration: boolean, overrides = {}) => ({
  proposal: {
    ...proposal,
    requiresPriorModeration,
    form: { step: { isProposalModerationEnabled: requiresPriorModeration } },
    ...overrides,
  },
  parentConnectionId: 'project1',
  parametersConnection: {},
  onClose: jest.fn(),
  show: true,
  onSubmit: jest.fn(),
  intl,
  dispatch: jest.fn(),
  handleSubmit: jest.fn(),
})

/**
 * @jest-status legacy
 * @jest-reason Keeps the Redux Form modal contract covered in the legacy frontend without changing its React stack.
 */
describe('<ModalDeleteProposal /> prior moderation reason', () => {
  beforeEach(() => {
    jest.spyOn(ChangeProposalPublicationStatusMutation, 'commit').mockResolvedValue(undefined as never)
  })

  it.each(['', '   '])('blocks a moderated refusal with a %p reason', reason => {
    const componentProps = props(true)
    const wrapper = shallow(<ModalDeleteProposal {...componentProps} />)

    expect(wrapper.find('[name="trashedReason"]').prop('ariaRequired')).toBe(true)
    expect(mockReduxFormConfig.validate).toEqual(expect.any(Function))
    expect(mockReduxFormConfig.validate({ trashedReason: reason }, componentProps)).toEqual({
      trashedReason: moderationReasonRequiredKey,
    })
  })

  it('submits a trimmed reason for a moderated refusal through the existing mutation', () => {
    const componentProps = props(true)
    shallow(<ModalDeleteProposal {...componentProps} />)

    mockReduxFormConfig.onSubmit(
      { isHidden: false, trashedReason: '  Off-topic contribution  ' },
      undefined,
      componentProps,
    )

    expect(ChangeProposalPublicationStatusMutation.commit).toHaveBeenCalledWith(
      expect.objectContaining({
        input: {
          proposalId: 'proposal1',
          publicationStatus: 'TRASHED',
          trashedReason: 'Off-topic contribution',
          expectedModeratedAt: null,
          expectedUpdatedAt: null,
        },
      }),
    )
  })

  it('allows a moderated refusal to hide its content while keeping its reason mandatory', () => {
    const componentProps = props(true)
    const wrapper = shallow(<ModalDeleteProposal {...componentProps} />)

    expect(wrapper.find('[name="isHidden"]')).toHaveLength(1)
    mockReduxFormConfig.onSubmit({ isHidden: true, trashedReason: 'Off-topic contribution' }, undefined, componentProps)

    expect(ChangeProposalPublicationStatusMutation.commit).toHaveBeenCalledWith(
      expect.objectContaining({
        input: expect.objectContaining({ publicationStatus: 'TRASHED_NOT_VISIBLE' }),
      }),
    )
  })

  it.each([true, false])('uses the current step setting independently of the deposit setting (%s)', enabled => {
    const componentProps = props(!enabled, {
      publicationStatus: 'PUBLISHED',
      form: { step: { isProposalModerationEnabled: enabled } },
    })
    const wrapper = shallow(<ModalDeleteProposal {...componentProps} />)

    expect(wrapper.find('[name="trashedReason"]').prop('ariaRequired')).toBe(enabled)
    expect(mockReduxFormConfig.validate({ trashedReason: '  ' }, componentProps)).toEqual(
      enabled ? { trashedReason: moderationReasonRequiredKey } : {},
    )
  })

  it('requires a reason for the initial decision even after moderation is disabled', () => {
    const componentProps = props(true, { form: { step: { isProposalModerationEnabled: false } } })
    const wrapper = shallow(<ModalDeleteProposal {...componentProps} />)

    expect(wrapper.find('[name="trashedReason"]').prop('ariaRequired')).toBe(true)
    expect(mockReduxFormConfig.validate({ trashedReason: '  ' }, componentProps)).toEqual({
      trashedReason: moderationReasonRequiredKey,
    })
  })

  it('keeps the reason optional for a proposal that does not require prior moderation', () => {
    const componentProps = props(false)
    shallow(<ModalDeleteProposal {...componentProps} />)

    mockReduxFormConfig.onSubmit({ isHidden: false, trashedReason: '' }, undefined, componentProps)

    expect(ChangeProposalPublicationStatusMutation.commit).toHaveBeenCalledWith(
      expect.objectContaining({
        input: {
          proposalId: 'proposal1',
          publicationStatus: 'TRASHED',
          trashedReason: undefined,
        },
      }),
    )
  })

  it('requires a reason for hidden trash after an accepted moderation', () => {
    const componentProps = props(true, {
      publicationStatus: 'PUBLISHED',
      moderatedAt: '2026-11-21T10:30:00+00:00',
    })
    const wrapper = shallow(<ModalDeleteProposal {...componentProps} />)

    expect(wrapper.find('[name="isHidden"]')).toHaveLength(1)
    expect(wrapper.find('[name="trashedReason"]').prop('ariaRequired')).toBe(true)
    expect(mockReduxFormConfig.validate({ trashedReason: '   ' }, componentProps)).toEqual({
      trashedReason: moderationReasonRequiredKey,
    })

    mockReduxFormConfig.onSubmit({ isHidden: true, trashedReason: 'Off-topic' }, undefined, componentProps)

    expect(ChangeProposalPublicationStatusMutation.commit).toHaveBeenCalledWith(
      expect.objectContaining({
        input: expect.objectContaining({
          publicationStatus: 'TRASHED_NOT_VISIBLE',
          expectedModeratedAt: '2026-11-21T10:30:00+00:00',
          expectedUpdatedAt: undefined,
        }),
      }),
    )
  })

  it('hands a stale decision to the current proposal page with a French-formatted conflict', async () => {
    const componentProps = props(true)
    const onModerationConflict = jest.fn()
    componentProps.onModerationConflict = onModerationConflict
    jest.spyOn(ChangeProposalPublicationStatusMutation, 'commit').mockRejectedValue({
      message: 'admin.proposal.moderation.already-moderated',
      extensions: {
        moderatedBy: 'admin',
        moderatedAt: '2026-11-21T10:30:00+00:00',
      },
    })
    shallow(<ModalDeleteProposal {...componentProps} />)

    await mockReduxFormConfig.onSubmit({ isHidden: false, trashedReason: 'Off-topic' }, undefined, componentProps)

    expect(onModerationConflict).toHaveBeenCalledWith(
      proposal.adminUrl,
      expect.objectContaining({
        id: 'admin.proposal.moderation.already-moderated',
        values: expect.objectContaining({ administrator: 'admin', date: '21/11/2026', time: '11:30' }),
      }),
    )
    expect(componentProps.onClose).not.toHaveBeenCalled()
  })

  it('keeps the modal open when the author updates the displayed proposal', async () => {
    const componentProps = props(true)
    jest
      .spyOn(ChangeProposalPublicationStatusMutation, 'commit')
      .mockRejectedValue(new Error('admin.proposal.moderation.updated-since-displayed'))
    shallow(<ModalDeleteProposal {...componentProps} />)

    await expect(
      mockReduxFormConfig.onSubmit({ isHidden: false, trashedReason: 'Off-topic' }, undefined, componentProps),
    ).rejects.toEqual(
      expect.objectContaining({
        errors: { _error: { id: 'admin.proposal.moderation.updated-since-displayed' } },
      }),
    )
    expect(componentProps.onClose).not.toHaveBeenCalled()
  })
})
