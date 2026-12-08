import React from 'react'
import { act, fireEvent, render, screen, waitFor } from '@testing-library/react'
import { MultiStepModal } from '@cap-collectif/ui'
import { FormProvider, useForm } from 'react-hook-form'
import { createMockEnvironment } from 'relay-test-utils'
import { RelaySuspensFragmentTest } from 'tests/testUtils'
import EmailParticipantForm from './EmailParticipantForm'

jest.mock(
  './ModalLayout',
  () =>
    ({ children }: { children: React.ReactNode }) =>
      children,
)

const EmailWorkflow = () => {
  const form = useForm({ defaultValues: { email: '' }, mode: 'onBlur' })

  return (
    <FormProvider {...form}>
      <MultiStepModal ariaLabel="Participation" onClose={() => {}} show>
        <EmailParticipantForm hideGoBackArrow />
        <p>CAPTCHA</p>
      </MultiStepModal>
    </FormProvider>
  )
}

/**
 * @jest-status compliant
 * @jest-reason Exercises the email field and modal navigation with a controlled GraphQL response.
 */
it('shows a rejected email on the field and advances to CAPTCHA after a valid retry', async () => {
  const environment = createMockEnvironment()
  render(
    <RelaySuspensFragmentTest environment={environment}>
      <EmailWorkflow />
    </RelaySuspensFragmentTest>,
  )

  const email = screen.getByRole('textbox', { name: 'user_email' })
  const continueButton = screen.getByRole('button', { name: 'global.continue' })
  fireEvent.change(email, { target: { value: 'participant@mailinator.com' } })
  fireEvent.blur(email)
  expect(environment.mock.getAllOperations()).toHaveLength(0)

  fireEvent.click(continueButton)
  await waitFor(() => {
    expect(environment.mock.getMostRecentOperation().request.variables).toEqual({ email: 'participant@mailinator.com' })
  })
  act(() => {
    environment.mock.resolveMostRecentOperation(() => ({ data: { isParticipantEmailAllowed: false } }))
  })

  const error = await screen.findByText('global.constraints.email.invalid')
  expect(email.getAttribute('aria-describedby')).toBe(error.id)
  expect(screen.queryByText('CAPTCHA')).toBeNull()

  fireEvent.change(email, { target: { value: 'participant@example.net' } })
  fireEvent.click(continueButton)
  await waitFor(() => {
    expect(environment.mock.getMostRecentOperation().request.variables).toEqual({ email: 'participant@example.net' })
  })
  act(() => {
    environment.mock.resolveMostRecentOperation(() => ({ data: { isParticipantEmailAllowed: true } }))
  })

  expect(await screen.findByText('CAPTCHA')).toBeTruthy()
})
