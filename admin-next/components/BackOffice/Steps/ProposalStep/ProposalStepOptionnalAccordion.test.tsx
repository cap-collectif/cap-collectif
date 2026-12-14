import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { CapUIProvider } from '@cap-collectif/ui'
import { FormProvider, useForm } from 'react-hook-form'
import { IntlProvider } from 'react-intl'
import { RelayEnvironmentProvider } from 'react-relay'
import { createOperationDescriptor } from 'relay-runtime'
import { createMockEnvironment } from 'relay-test-utils'
import featureFlagQuery from '@relay/useFeatureFlagQuery.graphql'
import collectQuery from '@relay/CollectStepFormQuery.graphql'
import selectionQuery from '@relay/SelectStepFormQuery.graphql'
import messages from '../../../../../translations/fr-FR.json'
import ProposalStepOptionnalAccordion from './ProposalStepOptionnalAccordion'
import { getInitialValues } from '../CollectStep/CollectStepForm.utils'
import { getDefaultValues } from '../SelectStep/SelectStepForm.utils'
import { getVoteParameterInput } from '../utils'

const confirmationEmailTitle = messages['admin.proposal-step.vote-confirmation-email']
const confirmationEmailHelp = messages['admin.proposal-step.vote-confirmation-email-help']
const confirmationEmailCheckbox = {
  name: (name: string) => name.includes(messages['admin.proposal-step.send-vote-confirmation-email']),
}

jest.mock('@components/BackOffice/Form/TextEditor/TextEditor', () => () => null)
jest.mock('@components/BackOffice/Form/TextEditor/Jodit', () => () => null)
// The parent screens are outside this component's contract; retain their exported form constants.
jest.mock('../CollectStep/CollectStepForm', () => ({
  zoomLevels: [],
  StepVisibilityTypeEnum: { PUBLIC: 'PUBLIC', RESTRICTED: 'RESTRICTED' },
}))
jest.mock('../SelectStep/SelectStepForm', () => ({
  StepDurationTypeEnum: { TIMELESS: 'TIMELESS', CUSTOM: 'CUSTOM' },
}))

const renderForm = (selection: boolean, saved = false, votesLimit: number | null = null) => {
  const environment = createMockEnvironment()
  environment.commitPayload(createOperationDescriptor(featureFlagQuery, {}), {
    featureFlags: [{ type: 'new_new_vote_step', enabled: false }],
  })
  const operation = createOperationDescriptor(selection ? selectionQuery : collectQuery, { stepId: 'step' })
  environment.commitPayload(operation, {
    step: {
      id: 'step',
      __typename: selection ? 'SelectionStep' : 'CollectStep',
      title: 'Voting step',
      voteType: 'SIMPLE',
      votesMin: null,
      votesLimit,
      sendVoteConfirmationEmail: saved,
      allRequirements: { edges: [] },
      requirements: { edges: [] },
      form: selection ? undefined : { id: 'form', nbrOfMessagesSent: 0, isListViewEnabled: true },
    },
  })
  const step = (environment.lookup(operation.fragment).data as any).step
  const initialStep = { ...step, allRequirements: { edges: [] }, requirements: { edges: [] } }
  const initialValues = selection
    ? getDefaultValues(initialStep, 'step', '#fff')
    : getInitialValues(initialStep, 'step', '#fff')
  const onSubmit = jest.fn()
  const TestForm = () => {
    const form = useForm({
      defaultValues: { ...initialValues, form: { isListViewEnabled: true }, mainView: { labels: ['LIST'] } },
    })
    return (
      <FormProvider {...form}>
        <form onSubmit={form.handleSubmit(values => onSubmit(getVoteParameterInput(values)))}>
          <label>
            Type de vote
            <select {...form.register('_voteTypeForTabs')}>
              <option value="SIMPLE">Simple</option>
              <option value="ADVANCED">Avancé</option>
              <option value="DISABLED">Désactivé</option>
            </select>
          </label>
          <section aria-label="Paramètres facultatifs">
            <ProposalStepOptionnalAccordion step={step} formMethods={form} />
          </section>
          <button type="submit">Enregistrer</button>
        </form>
      </FormProvider>
    )
  }
  render(
    <RelayEnvironmentProvider environment={environment}>
      <CapUIProvider>
        <IntlProvider locale="fr" messages={messages}>
          <TestForm />
        </IntlProvider>
      </CapUIProvider>
    </RelayEnvironmentProvider>,
  )
  return onSubmit
}

/**
 * @jest-status compliant
 * @jest-reason Checks the actual optional settings form, initial values and submitted input for both step types.
 */
describe.each([
  ['collect', false],
  ['selection', true],
] as const)('Confirmation email settings: %s', (_, selection) => {
  it('defaults to unchecked and places the translated setting last', () => {
    renderForm(selection)
    const checkbox = screen.getByRole('checkbox', confirmationEmailCheckbox) as HTMLInputElement
    expect(checkbox.checked).toBe(false)
    const section = screen.getByRole('region', { name: 'Paramètres facultatifs' })
    const title = within(section).getByText(confirmationEmailTitle)
    expect(within(section).getByText(confirmationEmailHelp)).not.toBeNull()
    const precedingSections = [
      messages['global.meta.description'],
      messages['admin.customcode'],
      ...(selection
        ? []
        : [
            messages['proposal-displays-mode'],
            messages['default.view'],
            messages['admin.proposal.form.canContact.label'],
          ]),
    ]
    for (const label of precedingSections) {
      const precedingTitle = within(section).getByText(label)
      expect(precedingTitle.compareDocumentPosition(title) & Node.DOCUMENT_POSITION_FOLLOWING).toBe(
        Node.DOCUMENT_POSITION_FOLLOWING,
      )
    }
  })

  it.each([
    ['disabled voting', 'DISABLED', null],
    ['advanced voting with votes per person', 'ADVANCED', 1],
  ] as const)('hides the option and submits false for %s', async (_, voteType, votesLimit) => {
    const onSubmit = renderForm(selection, true, votesLimit)
    if (voteType === 'DISABLED') {
      fireEvent.change(screen.getByLabelText('Type de vote'), { target: { value: voteType } })
    }
    expect(screen.queryByRole('checkbox', confirmationEmailCheckbox)).toBeNull()
    fireEvent.click(screen.getByRole('button', { name: 'Enregistrer' }))
    await waitFor(() =>
      expect(onSubmit).toHaveBeenCalledWith(expect.objectContaining({ sendVoteConfirmationEmail: false })),
    )
  })

  it.each(['SIMPLE', 'ADVANCED'])('saves an explicit opt-in for %s voting without votes per person', async voteType => {
    const onSubmit = renderForm(selection)
    fireEvent.change(screen.getByLabelText('Type de vote'), { target: { value: voteType } })
    fireEvent.click(screen.getByRole('checkbox', confirmationEmailCheckbox))
    fireEvent.click(screen.getByRole('button', { name: 'Enregistrer' }))
    await waitFor(() =>
      expect(onSubmit).toHaveBeenCalledWith(expect.objectContaining({ sendVoteConfirmationEmail: true })),
    )
  })
})
