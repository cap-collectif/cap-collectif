import { fireEvent, render, screen } from '@testing-library/react'
import workflowQuery from '@relay/ParticipationWorkflowModalQuery.graphql'
import emailQuery from '@relay/useValidateParticipantEmailQuery.graphql'
import { createOperationDescriptor } from 'relay-runtime'
import { createMockEnvironment } from 'relay-test-utils'
import { RelaySuspensFragmentTest } from 'tests/testUtils'
import HomepageVoice from './HomepageVoice'
import { ssrGraphqlWithLocale } from './server/ssr-graphql-with-locale'

jest.mock('./server/ssr-graphql-with-locale', () => ({ ssrGraphqlWithLocale: jest.fn() }))
jest.mock('../../../frontend/js/components/VocalContribution/VocalContributionDialog', () => () => null)
jest.mock('@shared/form/Captcha', () => ({ CaptchaSwitch: () => null }))
jest.mock('@components/ParticipationWorkflow/Confetti', () => () => null)

function renderVoiceWorkflow(
  completionStatus: 'MISSING_REQUIREMENTS' | 'COMPLETED',
  requirement: { __typename: string; optional: boolean },
) {
  const environment = createMockEnvironment()
  const step = { id: 'voice-step', url: '/' }
  const workflow = { homepageVoice: true, isAuthenticated: false, stepId: step.id, contributionId: 'voice' }
  environment.commitPayload(createOperationDescriptor(workflowQuery, workflow), {
    vocalContribution: { __typename: 'VocalContribution', completionStatus },
    step: {
      ...step,
      __typename: 'CollectStep',
      __isRequirementStep: 'CollectStep',
      requirements: {
        edges: [
          {
            node: {
              ...requirement,
              id: 'requirement',
              participantMeetsTheRequirement: false,
              participantHasAnswered: false,
              participantValue: null,
            },
          },
        ],
      },
    },
  })
  render(
    <RelaySuspensFragmentTest environment={environment}>
      <HomepageVoice step={step} isAuthenticated={false} homepageUrl="/" workflow={workflow} />
    </RelaySuspensFragmentTest>,
  )

  return environment
}

/**
 * @jest-status compliant
 * @jest-reason Exercises the anonymous voice workflow with preloaded requirements and a controlled server response.
 */
it('validates a voice participant email on the server and advances to CAPTCHA without a browser query', async () => {
  jest
    .mocked(ssrGraphqlWithLocale)
    .mockResolvedValueOnce({ isParticipantEmailAllowed: false })
    .mockResolvedValueOnce({ isParticipantEmailAllowed: true })

  const environment = renderVoiceWorkflow('MISSING_REQUIREMENTS', {
    __typename: 'EmailVerifiedRequirement',
    optional: false,
  })

  const email = await screen.findByRole('textbox', { name: 'user_email' })
  const submit = screen.getByRole('button', { name: 'global.continue' })
  fireEvent.change(email, { target: { value: 'participant@mailinator.com' } })
  fireEvent.click(submit)
  expect(await screen.findByText('global.constraints.email.invalid')).toBeTruthy()

  fireEvent.change(email, { target: { value: 'participant@example.net' } })
  fireEvent.click(submit)
  expect(await screen.findByText('participation-workflow.verification')).toBeTruthy()
  expect(ssrGraphqlWithLocale).toHaveBeenLastCalledWith(emailQuery, { email: 'participant@example.net' })
  expect(environment.mock.getAllOperations()).toHaveLength(0)
})

/**
 * @jest-status compliant
 * @jest-reason Checks the first visible step when an anonymous contributor returns for consent.
 */
it('opens consent directly for a completed voice submission with unanswered optional questions', async () => {
  renderVoiceWorkflow('COMPLETED', { __typename: 'FirstnameRequirement', optional: true })

  expect(await screen.findByText('participation-workflow.consent_internal_communication.helpText')).toBeTruthy()
})
