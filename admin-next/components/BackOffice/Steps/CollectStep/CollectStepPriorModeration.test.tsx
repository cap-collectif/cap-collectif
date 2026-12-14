import React from 'react'
import { fireEvent, render, screen } from '@testing-library/react'
import { CapUIProvider } from '@cap-collectif/ui'
import { FormProvider, useForm, useFormContext } from 'react-hook-form'
import { IntlProvider } from 'react-intl'
import ProposalSettings from '../ProposalStep/ProposalSettings'
import { getCollectStepInput } from './CollectStepForm.utils'
import type { FormValues } from './CollectStepForm'

jest.mock('react-relay', () => ({
  graphql: () => null,
  useFragment: () => ({ statuses: [] }),
}))

jest.mock('@shared/hooks/useFeatureFlag', () => () => false)

jest.mock('./CollectStepContext', () => ({
  useCollectStep: () => ({ proposalFormKey: 'form' }),
}))

jest.mock('../CollectStep/CollectStepForm', () => ({
  StepVisibilityTypeEnum: { PUBLIC: 'PUBLIC', RESTRICTED: 'RESTRICTED' },
}))

jest.mock('@components/BackOffice/Steps/CollectStep/CollectStepImapConfig', () => () => null)
jest.mock('@components/BackOffice/Steps/CollectStep/CollectStepImapConfigForm', () => () => null)
jest.mock('./ProposalFormAdminCategories', () => ({
  getFormattedCategories: () => [],
}))
jest.mock('../QuestionnaireStep/utils', () => ({
  formatQuestions: () => [],
  formatQuestionsInput: () => [],
  mergeQuestionsAndJumpsBeforeSubmit: () => [],
}))

jest.mock(
  '@cap-collectif/form',
  () => ({
    FormControl: ({ children }: { children: React.ReactNode }) => <div>{children}</div>,
    FieldInput: () => null,
  }),
  { virtual: true },
)

jest.mock('@cap-collectif/ui', () => ({
  ...jest.requireActual('@cap-collectif/ui'),
  Switch: ({
    id,
    checked,
    onChange,
  }: {
    id?: string
    checked?: boolean
    onChange?: React.ChangeEventHandler<HTMLInputElement>
  }) => <input aria-label={id} checked={checked} id={id} onChange={onChange} type="checkbox" />,
}))

const FormValue = () => {
  const { watch } = useFormContext()

  return <output data-testid="prior-moderation-value">{String(watch('isProposalModerationEnabled'))}</output>
}

const ProposalSettingsForm = ({
  objectType = 'PROPOSAL',
  canChangePriorModeration = true,
}: {
  objectType?: string
  canChangePriorModeration?: boolean
}) => {
  const formMethods = useForm({
    defaultValues: {
      isProposalModerationEnabled: false,
      allowAuthorsToAddNews: false,
      preventProposalEdit: false,
      preventProposalDelete: false,
      stepVisibilityType: { labels: ['PUBLIC'] },
      defaultSort: 'RANDOM',
      form: { objectType },
    },
  })

  return (
    <FormProvider {...formMethods}>
      <ProposalSettings step={{} as never} canChangePriorModeration={canChangePriorModeration} />
      <FormValue />
    </FormProvider>
  )
}

const formValues = {
  label: 'Collect step',
  body: null,
  stepDurationType: { labels: ['TIMELESS'] },
  endAt: null,
  startAt: null,
  enabled: { labels: ['PUBLISHED'] },
  timeless: true,
  metaDescription: '',
  customCode: '',
  requirementsReason: '',
  mainView: { labels: ['LIST'] },
  statuses: [],
  defaultStatus: null,
  defaultSort: 'RANDOM',
  votesHelpText: null,
  votesMin: null,
  votesLimit: null,
  votesRanking: false,
  voteThreshold: null,
  proposalArchivedTime: 0,
  proposalArchivedUnitTime: 'MONTHS',
  allowAuthorsToAddNews: false,
  stepVisibilityType: { labels: ['PUBLIC'] },
  isCollectByEmailEnabled: false,
  isVocalContributionEnabled: false,
  preventProposalEdit: false,
  preventProposalDelete: false,
  cover: null,
  voteBtnIcon: 'THUMB_UP',
  voteBtnAction: 'VOTE',
  requirements: [],
  _voteTypeForTabs: 'DISABLED',
  budget: null,
  secretBallot: false,
  publishedVoteDate: null,
} as unknown as FormValues

/**
 * @jest-status compliant
 * @jest-reason Exercises the moderation control and the public mutation input rather than implementation details.
 */
describe('Collect step prior moderation', () => {
  it('hides the moderation control when the viewer cannot change it', () => {
    render(
      <CapUIProvider>
        <IntlProvider locale="en">
          <ProposalSettingsForm canChangePriorModeration={false} />
        </IntlProvider>
      </CapUIProvider>,
    )

    expect(screen.queryByRole('checkbox', { name: 'isProposalModerationEnabled' })).toBeNull()
  })

  it('renders the translated moderation card and toggles its form value', () => {
    render(
      <CapUIProvider>
        <IntlProvider
          locale="en"
          messages={{
            'admin.collect-step.activate-proposal-moderation': 'Activate proposal moderation',
            'admin.collect-step.activate-proposal-moderation-help': 'New proposals are moderated before publication.',
          }}
        >
          <ProposalSettingsForm />
        </IntlProvider>
      </CapUIProvider>,
    )

    expect(screen.getByText('Activate proposal moderation')).not.toBeNull()
    expect(screen.getByText('New proposals are moderated before publication.')).not.toBeNull()

    fireEvent.click(screen.getByRole('checkbox', { name: 'isProposalModerationEnabled' }))

    expect(screen.getByTestId('prior-moderation-value').textContent).toBe('true')
  })

  it.each([false, true])('serializes prior proposal moderation as %s', isProposalModerationEnabled => {
    const input = getCollectStepInput(
      { ...formValues, isProposalModerationEnabled },
      'proposal-form-id',
      'collect-step-id',
      '#000000',
      'EDIT',
    )

    expect(input).toMatchObject({ isProposalModerationEnabled })
  })

  it('uses petition-specific moderation labels when the form object type is PETITION', () => {
    render(
      <CapUIProvider>
        <IntlProvider
          locale="en"
          messages={{
            'admin.collect-step.activate-petition-moderation': 'Activate petition moderation',
            'admin.collect-step.activate-petition-moderation-help': 'New petitions are moderated before publication.',
          }}
        >
          <ProposalSettingsForm objectType="PETITION" />
        </IntlProvider>
      </CapUIProvider>,
    )

    expect(screen.getByText('Activate petition moderation')).not.toBeNull()
    expect(screen.getByText('New petitions are moderated before publication.')).not.toBeNull()
  })
})
