import React from 'react'
import { Field, reduxForm, SubmissionError, submit } from 'redux-form'
import { FormattedMessage } from 'react-intl'

import styled from 'styled-components'
import { Panel } from 'react-bootstrap'
import UserPasswordField from '~/components/User/UserPasswordField'
import component from '~/components/Form/Field'
import type { Dispatch } from '~/types'
import { asyncPasswordValidate } from '~/components/User/UserPasswordComplexityUtils'
import SubmitButton from '~/components/Form/SubmitButton'
import ResetPasswordMutation from '~/mutations/ResetPasswordMutation'

export type Props = ReduxFormFormProps & {
  token: string
  requestUrl: string
}
type FormValues = {
  token: string
  new_password: string
  new_password_confirmation: string
}
export const validate = (values: FormValues) => {
  const errors: any = {}

  if (!values.new_password && !values.new_password_confirmation) {
    return {}
  }

  if (!values.new_password || values.new_password.length < 1) {
    errors.new_password = 'at-least-8-characters-one-digit-one-uppercase-one-lowercase'
  }

  if (!values.new_password_confirmation || values.new_password_confirmation.length < 1) {
    errors.new_password_confirmation = 'user.password.mismatch'
  }

  if (
    values.new_password &&
    values.new_password_confirmation &&
    values.new_password_confirmation !== values.new_password
  ) {
    errors.new_password_confirmation = 'user.password.mismatch'
  }

  return errors
}

export const onSubmit = async (values: FormValues, dispatch: Dispatch, { token }: { token: string }) => {
  const response = await ResetPasswordMutation.commit({
    input: { token, password: values.new_password },
  }).catch(() => {
    throw new SubmissionError({ _error: 'global.error.server.form' })
  })

  const result = response?.resetPassword
  if (result?.errorCode === 'PASSWORD_CHANGED_LOGIN_UNAVAILABLE') {
    throw new SubmissionError({ _error: 'impossible-to-login' })
  }
  if (result?.errorCode === 'INVALID_OR_EXPIRED_TOKEN') {
    throw new SubmissionError({ _error: 'invalid-token' })
  }
  if (result?.errorCode === 'INVALID_PASSWORD') {
    throw new SubmissionError({ new_password: 'at-least-8-characters-one-digit-one-uppercase-one-lowercase' })
  }
  if (!result?.user || result.errorCode) {
    throw new SubmissionError({ _error: 'global.error.server.form' })
  }

  window.location.href = '/'
}

export const formName = 'recreate_password_form'
const Container = styled.div`
  width: 50%;
  margin: 20px auto;

  .reset-password-form {
    margin: auto;
  }

  .flex-column {
    display: flex;
    flex-direction: column;
  }
`
export const ResetPasswordForm = ({
  submitting,
  pristine,
  dispatch,
  invalid,
  handleSubmit,
  error,
  requestUrl,
}: Props) => {
  if (error === 'impossible-to-login') {
    return (
      <Container>
        <div className="alert alert-warning" role="alert">
          <FormattedMessage id="resetting.flash.success" />. <FormattedMessage id="impossible-to-login" />
        </div>
      </Container>
    )
  }

  if (error === 'invalid-token') {
    return (
      <Container>
        <div className="alert alert-danger" role="alert">
          <FormattedMessage id="invalid-token" />
        </div>
        <a href={requestUrl}>
          <FormattedMessage id="resetting.request.title" />
        </a>
      </Container>
    )
  }

  return (
    <Container>
      <form className="reset-password-form" onSubmit={handleSubmit}>
        <Panel>
          <Panel.Body>
            <div className="flex-column ml-10 mr-10">
              {error && (
                <div className="alert alert-danger" role="alert">
                  <FormattedMessage id="global.error.server.form" />
                </div>
              )}
              <label htmlFor="password-form-new">
                <FormattedMessage id="change_password.form.password" />
              </label>
              <UserPasswordField formName={formName} id="password-form-new" name="new_password" />
              <label htmlFor="password-form-confirmation">
                <FormattedMessage id="change_password.form.password_confirmation" />
              </label>
              <Field
                type="password"
                component={component}
                name="new_password_confirmation"
                id="password-form-confirmation"
              />
              <SubmitButton
                label="global.confirm"
                bsStyle="success"
                id="reset-content-confirm"
                disabled={pristine || submitting || invalid}
                isSubmitting={submitting}
                onSubmit={() => dispatch(submit(formName))}
              />
            </div>
          </Panel.Body>
        </Panel>
      </form>
    </Container>
  )
}

const asyncValidate = (values: FormValues, dispatch: Dispatch) => {
  return asyncPasswordValidate(formName, 'new_password', values, dispatch)
}

export default reduxForm({
  onSubmit,
  validate,
  asyncValidate,
  form: formName,
})(ResetPasswordForm)
