/* eslint-env jest */
import * as React from 'react'
import { shallow } from 'enzyme'
import { FormattedMessage } from 'react-intl'
import { ProposalFormSwitcher } from './ProposalFormSwitcher'
import ChangeProposalAssessmentMutation from '~/mutations/ChangeProposalAssessmentMutation'
import EvaluateProposalAssessmentMutation from '~/mutations/EvaluateProposalAssessmentMutation'
import { ProposalAssessmentFormPanel, createAssessmentHandlers } from './ProposalAssessmentFormPanel'
import { $fragmentRefs, $refType, formMock } from '~/mocks'

/**
 * @jest-status legacy
 * @jest-reason Uses the historical Enzyme renderer and component-tree or instance assertions instead of
 * public DOM behavior.
 */
describe('<ProposalAssessmentFormPanel  /> ', () => {
  const props = {
    ...formMock,
    onValidate: jest.fn(),
    proposalRevisionsEnabled: false,
    initialStatus: 'FAVOURABLE',
    officialResponse: 'FIGURE TOI QUE JLA COCO',
    costEstimationEnabled: true,
    proposal: {
      id: 'id',
      ' $refType': $refType,
      ' $fragmentRefs': $fragmentRefs,
      assessment: {
        id: 'assessmentid1',
        state: 'IN_PROGRESS',
        estimatedCost: 43,
        body: 'summer body lol',
        officialResponse:
          'Je ne minterdis pas de jeter un oeil sur les caméras de surveillance dès lors quaucun membre du codir ne sera présent dans le locaux.',
      },
      analysts: [{ id: 'analyst1' }],
      form: {
        analysisConfiguration: {
          costEstimationEnabled: true,
        },
      },
      authorEmail: 'toto@toto.com',
    },
  }
  const values = { body: 'Review', officialResponse: 'Approved', status: 'FAVOURABLE' as const, estimatedCost: 0 }
  const save = (validate: boolean, formValues = values) => {
    const handlers = createAssessmentHandlers()
    if (validate) return handlers.onSubmit(formValues, jest.fn(), props)
    handlers.onChange(formValues, jest.fn(), props)
    return handlers.onChange.flush()
  }
  afterEach(() => {
    jest.restoreAllMocks()
    props.onValidate.mockClear()
  })

  it.each([false, true])('keeps the form open after an unsuccessful save (final=%s)', async validate => {
    for (const payload of [
      { errorCode: 'INVALID_FORM', assessment: { id: 'assessmentid1' } },
      null,
      { assessment: null },
    ]) {
      jest
        .spyOn(ChangeProposalAssessmentMutation, 'commit')
        .mockResolvedValue({ changeProposalAssessment: payload } as never)
      jest
        .spyOn(EvaluateProposalAssessmentMutation, 'commit')
        .mockResolvedValue({ evaluateProposalAssessment: payload } as never)
      await save(validate)
      expect(props.onValidate.mock.calls).toEqual([[validate ? 'SAVING' : 'DRAFT_SAVING'], ['ERROR', false]])
      props.onValidate.mockClear()
    }
  })

  it.each([false, true])('accepts a zero cost and only leaves after final confirmation (final=%s)', async validate => {
    const payload = { assessment: { id: 'assessmentid1' }, errorCode: null }
    jest
      .spyOn(ChangeProposalAssessmentMutation, 'commit')
      .mockResolvedValue({ changeProposalAssessment: payload } as never)
    jest
      .spyOn(EvaluateProposalAssessmentMutation, 'commit')
      .mockResolvedValue({ evaluateProposalAssessment: payload } as never)
    await save(validate)
    expect(props.onValidate).toHaveBeenLastCalledWith(validate ? 'SAVED' : 'DRAFT_SAVED', validate)
  })

  it.each([false, true])('reports a failed request without leaving the form (final=%s)', async validate => {
    jest.spyOn(ChangeProposalAssessmentMutation, 'commit').mockRejectedValue(new Error('offline'))
    jest.spyOn(EvaluateProposalAssessmentMutation, 'commit').mockRejectedValue(new Error('offline'))
    await save(validate)
    expect(props.onValidate).toHaveBeenLastCalledWith('ERROR_SERVER', false)
  })

  it('retries confirmation without changing the form and cancels pending drafts', async () => {
    const handlers = createAssessmentHandlers()
    const draft = jest.spyOn(ChangeProposalAssessmentMutation, 'commit')
    const confirm = jest
      .spyOn(EvaluateProposalAssessmentMutation, 'commit')
      .mockRejectedValueOnce(new Error('offline'))
      .mockResolvedValue({ evaluateProposalAssessment: { assessment: { id: '1' } } } as never)
    handlers.onChange(values, jest.fn(), props)
    await handlers.onSubmit(values, jest.fn(), props)
    expect(props.onValidate).toHaveBeenLastCalledWith('ERROR_SERVER', false)
    await handlers.onSubmit(values, jest.fn(), props)
    await handlers.onChange.flush()
    expect(confirm).toHaveBeenCalledTimes(2)
    expect(draft).not.toHaveBeenCalled()
    expect(props.onValidate).toHaveBeenLastCalledWith('SAVED', true)
  })

  it('autosaves edits as drafts after a failed confirmation', async () => {
    const handlers = createAssessmentHandlers()
    const confirm = jest
      .spyOn(EvaluateProposalAssessmentMutation, 'commit')
      .mockResolvedValue({ evaluateProposalAssessment: { errorCode: 'INVALID_FORM', assessment: null } } as never)
    const draft = jest
      .spyOn(ChangeProposalAssessmentMutation, 'commit')
      .mockResolvedValue({ changeProposalAssessment: { assessment: { id: '1' } } } as never)
    await handlers.onSubmit(values, jest.fn(), props)
    handlers.onChange({ ...values, estimatedCost: 36 }, jest.fn(), props)
    await handlers.onChange.flush()
    expect(confirm).toHaveBeenCalledTimes(1)
    expect(draft).toHaveBeenCalledWith({ input: expect.objectContaining({ estimatedCost: 36 }) })
    expect(props.onValidate).toHaveBeenLastCalledWith('DRAFT_SAVED', false)
  })

  it('reports server failures returned in the mutation payload', async () => {
    jest.spyOn(EvaluateProposalAssessmentMutation, 'commit').mockResolvedValue({
      evaluateProposalAssessment: { assessment: null, errorCode: 'INTERNAL_ERROR' },
    } as never)
    await save(true)
    expect(props.onValidate).toHaveBeenLastCalledWith('ERROR_SERVER', false)
  })

  it('does not turn a confirmed assessment back into a draft when the form opens', async () => {
    const handlers = createAssessmentHandlers()
    const draft = jest.spyOn(ChangeProposalAssessmentMutation, 'commit')
    const confirm = jest.spyOn(EvaluateProposalAssessmentMutation, 'commit')
    const proposal = { ...props.proposal, assessment: { ...props.proposal.assessment, state: 'FAVOURABLE' } }
    handlers.onChange(values, jest.fn(), { ...props, proposal })
    await handlers.onChange.flush()
    expect(draft).not.toHaveBeenCalled()
    expect(confirm).not.toHaveBeenCalled()
  })

  it.each(['SAVED', 'ERROR_SERVER'] as const)('ignores a late %s after returning to a new editor', result => {
    const onBackClick = jest.fn()
    const wrapper = shallow(
      <ProposalFormSwitcher
        proposal={props.proposal}
        user={{ id: 'supervisor', displayName: 'Supervisor' }}
        viewer={{}}
        panelState="EDIT_ASSESSMENT"
        onClose={jest.fn()}
        onBackClick={onBackClick}
      />,
    )
    const getCallback = () =>
      wrapper
        .findWhere(node => typeof node.prop('onValidate') === 'function')
        .first()
        .prop('onValidate')
    const previous = getCallback()
    previous('SAVING')
    wrapper
      .findWhere(node => typeof node.prop('onClick') === 'function')
      .first()
      .simulate('click')
    expect(onBackClick).toHaveBeenCalledTimes(1)
    wrapper.setProps({ panelState: 'HOME' })
    wrapper.setProps({ panelState: 'EDIT_ASSESSMENT' })
    const current = getCallback()
    current('DRAFT_SAVING')
    previous(result, result === 'SAVED')
    expect(onBackClick).toHaveBeenCalledTimes(1)
    expect(wrapper.find(FormattedMessage).prop('id')).toBe('label.draft.being.saved')
    current('SAVED', true)
    expect(onBackClick).toHaveBeenCalledTimes(2)
  })

  it('uses a plain-text alert for failed saves', () => {
    const onBackClick = jest.fn()
    const wrapper = shallow(
      <ProposalFormSwitcher
        proposal={props.proposal}
        user={{ id: 'analyst1', displayName: 'Analyst' }}
        viewer={{}}
        panelState="EDIT_ASSESSMENT"
        onClose={jest.fn()}
        onBackClick={onBackClick}
      />,
    )
    wrapper
      .findWhere(node => typeof node.prop('onValidate') === 'function')
      .first()
      .prop('onValidate')('ERROR_SERVER', false)
    expect(wrapper.find(FormattedMessage).prop('id')).toBe('global.failure')
    expect(onBackClick).not.toHaveBeenCalled()
  })

  it('locks the whole form during confirmation and unlocks it after a failed save', () => {
    const wrapper = shallow(<ProposalAssessmentFormPanel {...props} submitting />)
    expect(wrapper.find('form').prop('inert')).toBe('')
    expect(wrapper.find('#validate-proposal-assessment-button').prop('disabled')).toBe(true)
    wrapper.setProps({ submitting: false, submitFailed: true })
    expect(wrapper.find('form').prop('inert')).toBeUndefined()
    expect(wrapper.find('#validate-proposal-assessment-button').prop('disabled')).toBe(false)
  })

  it('waits for an in-flight draft before confirming', async () => {
    const handlers = createAssessmentHandlers()
    let finish: () => void
    const saved = new Promise<void>(resolve => {
      finish = resolve
    })
    jest.spyOn(ChangeProposalAssessmentMutation, 'commit').mockImplementation(async () => {
      await saved
      return { changeProposalAssessment: { assessment: { id: '1' } } } as never
    })
    const confirm = jest.spyOn(EvaluateProposalAssessmentMutation, 'commit').mockResolvedValue({
      evaluateProposalAssessment: { assessment: { id: '1' } },
    } as never)
    handlers.onChange(values, jest.fn(), props)
    handlers.onChange.flush()
    await Promise.resolve()
    const result = handlers.onSubmit(values, jest.fn(), props)
    await Promise.resolve()
    expect(confirm).not.toHaveBeenCalled()
    finish()
    await result
    expect(confirm).toHaveBeenCalledTimes(1)
  })

  it.each([
    { cost: -1, expected: null },
    { cost: 0, expected: 0 },
    { cost: 35, expected: 35 },
  ])('allows draft and confirmation with a hidden cost of $cost', async ({ cost, expected }) => {
    const hidden = { ...props, costEstimationEnabled: false }
    const wrapper = shallow(<ProposalAssessmentFormPanel {...hidden} invalidEstimate={cost < 0} submitting={false} />)
    expect(wrapper.find('[name="estimatedCost"]').exists()).toBe(false)
    expect(wrapper.find('#validate-proposal-assessment-button').prop('disabled')).toBe(false)
    const input = { ...values, estimatedCost: cost }
    const handlers = createAssessmentHandlers()
    const draft = jest.spyOn(ChangeProposalAssessmentMutation, 'commit').mockResolvedValue({
      changeProposalAssessment: { assessment: { id: '1' } },
    } as never)
    const confirm = jest.spyOn(EvaluateProposalAssessmentMutation, 'commit').mockResolvedValue({
      evaluateProposalAssessment: { assessment: { id: '1' } },
    } as never)
    handlers.onChange(input, jest.fn(), hidden)
    await handlers.onChange.flush()
    await handlers.onSubmit(input, jest.fn(), hidden)
    expect(draft).toHaveBeenCalledWith({ input: expect.objectContaining({ estimatedCost: expected }) })
    expect(confirm).toHaveBeenCalledWith({ input: expect.objectContaining({ estimatedCost: expected }) })
    expect(props.onValidate).toHaveBeenLastCalledWith('SAVED', true)
  })

  it('does not send an invalid amount during autosave', async () => {
    const commit = jest.spyOn(ChangeProposalAssessmentMutation, 'commit')
    await save(false, { ...values, estimatedCost: -1 })
    expect(commit).not.toHaveBeenCalled()
    expect(props.onValidate).toHaveBeenCalledWith('ERROR', false)
  })

  it('shows the minimum next to an invalid estimate and disables confirmation', () => {
    const wrapper = shallow(<ProposalAssessmentFormPanel {...props} invalidEstimate />)
    expect(wrapper.find('[role="alert"]').text()).toContain('≥ 0')
    expect(wrapper.find('#validate-proposal-assessment-button').prop('disabled')).toBe(true)
  })

  it('renders correctly', () => {
    const wrapper = shallow(<ProposalAssessmentFormPanel {...props} />)
    expect(wrapper).toMatchSnapshot()
  })
  it('renders correctly with proposal revisions feature enabled', () => {
    const ownProps = { ...props, proposalRevisionsEnabled: true }
    const wrapper = shallow(<ProposalAssessmentFormPanel {...ownProps} />)
    expect(wrapper).toMatchSnapshot()
  })
})
