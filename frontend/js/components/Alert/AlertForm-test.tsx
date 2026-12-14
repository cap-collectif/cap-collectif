/* eslint-env jest */
import * as React from 'react'
import { shallow } from 'enzyme'
import { FormattedHTMLMessage } from 'react-intl'
import { AlertForm } from './AlertForm'

/**
 * @jest-status legacy
 * @jest-reason Uses the historical Enzyme renderer and component-tree or instance assertions instead of
 * public DOM behavior.
 */
describe('<AlertForm />', () => {
  const customErrorMessageForm = {
    valid: false,
    invalid: true,
    submitting: false,
    submitSucceeded: true,
    submitFailed: true,
    errorMessage: 'error.test',
  }
  const submitSucceededForm = {
    valid: true,
    invalid: false,
    submitting: false,
    submitSucceeded: true,
    submitFailed: false,
  }
  const submitFailedForm = {
    valid: true,
    invalid: false,
    submitting: true,
    submitSucceeded: false,
    submitFailed: true,
  }
  const invalidForm = {
    valid: false,
    invalid: true,
    submitting: false,
    submitSucceeded: true,
    submitFailed: false,
  }
  const validForm = {
    valid: true,
    invalid: false,
    submitting: false,
    submitSucceeded: false,
    submitFailed: false,
  }
  const submittingForm = {
    valid: true,
    invalid: false,
    submitting: true,
    submitSucceeded: false,
    submitFailed: false,
  }
  it('render correctly the message with a custom error message', () => {
    const wrapper = shallow(<AlertForm {...customErrorMessageForm} />)
    expect(wrapper).toMatchSnapshot()
  })
  it('passes translation values for a structured server error', () => {
    const wrapper = shallow(
      <AlertForm
        {...customErrorMessageForm}
        errorMessage={{
          id: 'admin.proposal.moderation.already-moderated',
          values: { administrator: 'admin', date: '21/11/2026', time: '14:30' },
        }}
      />,
    )

    expect(wrapper.find(FormattedHTMLMessage).prop('id')).toBe('admin.proposal.moderation.already-moderated')
    expect(wrapper.find(FormattedHTMLMessage).prop('values')).toEqual({
      administrator: 'admin',
      date: '21/11/2026',
      time: '14:30',
    })
  })
  it('render correctly the message for submit succeeded', () => {
    const wrapper = shallow(<AlertForm {...submitSucceededForm} />)
    expect(wrapper).toMatchSnapshot()
  })
  it('render correctly the message for submit failed', () => {
    const wrapper = shallow(<AlertForm {...submitFailedForm} />)
    expect(wrapper).toMatchSnapshot()
  })
  it('render correctly the message for invalid form', () => {
    const wrapper = shallow(<AlertForm {...invalidForm} />)
    expect(wrapper).toMatchSnapshot()
  })
  it('render no message when the form is valid', () => {
    const wrapper = shallow(<AlertForm {...validForm} />)
    expect(wrapper).toMatchSnapshot()
  })
  it('render no message during submitting of form', () => {
    const wrapper = shallow(<AlertForm {...submittingForm} />)
    expect(wrapper).toMatchSnapshot()
  })
})
