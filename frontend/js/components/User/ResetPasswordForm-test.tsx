/* eslint-env jest */
import React from 'react'
import { mount, shallow } from 'enzyme'
import { IntlProvider } from 'react-intl'
import { onSubmit, ResetPasswordForm } from './ResetPasswordForm'
import { formMock } from '~/mocks'
import ResetPasswordMutation from '~/mutations/ResetPasswordMutation'

describe('<ResetPasswordForm />', () => {
  const props = { ...formMock, token: 'ken-le-token', requestUrl: '/resetting/request', dispatch: jest.fn() }
  /**
   * @jest-status legacy
   * @jest-reason Uses the historical Enzyme renderer and component-tree snapshot.
   */
  it('should render correctly', () => {
    const wrapper = shallow(<ResetPasswordForm {...props} />)
    expect(wrapper).toMatchSnapshot()
  })

  it.each([
    ['PASSWORD_CHANGED_LOGIN_UNAVAILABLE', { _error: 'impossible-to-login' }],
    ['INVALID_OR_EXPIRED_TOKEN', { _error: 'invalid-token' }],
    ['INVALID_PASSWORD', { new_password: 'at-least-8-characters-one-digit-one-uppercase-one-lowercase' }],
  ] as const)('maps %s without relying on the server message', async (errorCode, errors) => {
    const commit = jest.spyOn(ResetPasswordMutation, 'commit').mockResolvedValueOnce({
      resetPassword: { errorCode, user: null },
    })
    const values = { token: props.token, new_password: 'Fixture123', new_password_confirmation: 'Fixture123' }
    try {
      await expect(onSubmit(values, props.dispatch, props)).rejects.toMatchObject({ errors })
    } finally {
      commit.mockRestore()
    }
  })

  it('shows a form error when Relay rejects the request', async () => {
    const commit = jest.spyOn(ResetPasswordMutation, 'commit').mockRejectedValueOnce(new Error('Unavailable'))
    const values = { token: props.token, new_password: 'Fixture123', new_password_confirmation: 'Fixture123' }
    try {
      await expect(onSubmit(values, props.dispatch, props)).rejects.toMatchObject({
        errors: { _error: 'global.error.server.form' },
      })
    } finally {
      commit.mockRestore()
    }
  })

  it('explains that the password changed even if automatic login was declined', () => {
    const messages = { 'resetting.flash.success': 'Password changed', 'impossible-to-login': 'Unable to log in' }
    const wrapper = mount(
      <IntlProvider locale="en" messages={messages}>
        <ResetPasswordForm {...props} error="impossible-to-login" />
      </IntlProvider>,
    )
    const page = wrapper.getDOMNode()
    expect(page.querySelector('[role="alert"]')?.textContent).toBe('Password changed. Unable to log in')
    expect(page.querySelector('form')).toBeNull()
    wrapper.unmount()
  })

  it('offers a new request when the link expires while the form is open', () => {
    const messages = { 'invalid-token': 'Link expired', 'resetting.request.title': 'Reset password' }
    const wrapper = mount(
      <IntlProvider locale="en" messages={messages}>
        <ResetPasswordForm {...props} error="invalid-token" />
      </IntlProvider>,
    )
    const page = wrapper.getDOMNode()
    expect(page.querySelector('[role="alert"]')?.textContent).toBe('Link expired')
    expect(page.querySelector('a')?.getAttribute('href')).toBe('/resetting/request')
    expect(page.querySelector('form')).toBeNull()
    wrapper.unmount()
  })
})
