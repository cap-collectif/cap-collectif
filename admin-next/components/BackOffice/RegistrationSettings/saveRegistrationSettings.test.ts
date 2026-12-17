import { yupResolver } from '@hookform/resolvers/yup'
import RegisterEmailDomainsMutation from '@mutations/RegisterEmailDomainsMutation'
import ToggleFeatureMutation from '@mutations/ToggleFeatureMutation'
import UpdateRegistrationFormCommunicationMutation from '@mutations/UpdateRegistrationFormCommunicationMutation'
import UpdateRegistrationFormQuestionsMutation from '@mutations/UpdateRegistrationFormQuestionsMutation'
import { act, renderHook, waitFor } from '@testing-library/react'
import { useForm } from 'react-hook-form'
import type { IntlShape } from 'react-intl'
import { saveRegistrationSettings, submitRegistrationSettings } from './saveRegistrationSettings'
import { FormValues, getRegistrationSettingsSchema } from './utils'

jest.mock('@mutations/RegisterEmailDomainsMutation', () => ({ __esModule: true, default: { commit: jest.fn() } }))
jest.mock('@mutations/ToggleFeatureMutation', () => ({ __esModule: true, default: { commit: jest.fn() } }))
jest.mock('@mutations/UpdateRegistrationFormCommunicationMutation', () => ({
  __esModule: true,
  default: { commit: jest.fn() },
}))
jest.mock('@mutations/UpdateRegistrationFormQuestionsMutation', () => ({
  __esModule: true,
  default: { commit: jest.fn() },
}))
// Imported through the question editor helpers, but not used by the save: their dependencies are ES modules
jest.mock('@components/BackOffice/Form/TextEditor/TextEditor', () => () => null)
jest.mock('@components/BackOffice/Form/TextEditor/Jodit', () => () => null)
// The resolver of the page, from its CommonJS build: Jest does not transform the ES modules of node_modules
jest.mock('@hookform/resolvers/yup', () => jest.requireActual('@hookform/resolvers/yup/dist/yup.js'))
jest.mock('@hookform/resolvers', () => jest.requireActual('@hookform/resolvers/dist/resolvers.js'))

const registerEmailDomains = RegisterEmailDomainsMutation.commit as jest.MockedFunction<
  typeof RegisterEmailDomainsMutation.commit
>
const toggleFeature = ToggleFeatureMutation.commit as jest.MockedFunction<typeof ToggleFeatureMutation.commit>
const updateCommunication = UpdateRegistrationFormCommunicationMutation.commit as jest.MockedFunction<
  typeof UpdateRegistrationFormCommunicationMutation.commit
>
const updateQuestions = UpdateRegistrationFormQuestionsMutation.commit as jest.MockedFunction<
  typeof UpdateRegistrationFormQuestionsMutation.commit
>

const OPTIONS = {
  localeKeys: ['fr-FR'],
  canEditQuestions: false,
  topTextUsingJoditWysiwyg: false,
  bottomTextUsingJoditWysiwyg: false,
}

type Questions = FormValues['registrationForm']['questionnaire']['questions']

const getValues = (isRestrictedToDomains: boolean, domains: string[], questions: Questions = []): FormValues => ({
  features: {
    registration: true,
    restrict_registration_via_email_domain: isRestrictedToDomains,
    zipcode_at_register: false,
    user_type: false,
    consent_internal_communication: false,
    consent_external_communication: false,
    captcha: false,
  },
  domains: domains.map(value => ({ value })),
  communication: {
    topTextDisplayed: false,
    bottomTextDisplayed: false,
    translations: { 'fr-FR': { topText: '', bottomText: '' } },
  },
  registrationForm: { questionnaire: { questions, questionsWithJumps: [] } },
})

/**
 * @jest-status compliant
 * @jest-reason Checks the order and the recorded state of the registration settings writes, with mocked mutations.
 */
describe('saveRegistrationSettings', () => {
  beforeEach(() => {
    toggleFeature.mockResolvedValue({
      toggleFeature: { featureFlag: { type: 'restrict_registration_via_email_domain', enabled: true } },
    } as Awaited<ReturnType<typeof ToggleFeatureMutation.commit>>)
  })

  it('saves the new domains before restricting the registration to them', async () => {
    registerEmailDomains.mockResolvedValue({ registerEmailDomains: { domains: [] } })
    const savedValues = { current: getValues(false, []) }

    await saveRegistrationSettings(savedValues, getValues(true, ['cap-collectif.com']), OPTIONS)

    expect(registerEmailDomains).toHaveBeenCalledWith({ input: { domains: [{ value: 'cap-collectif.com' }] } })
    expect(toggleFeature).toHaveBeenCalledWith({
      input: { type: 'restrict_registration_via_email_domain', enabled: true },
    })
    expect(registerEmailDomains.mock.invocationCallOrder[0]).toBeLessThan(toggleFeature.mock.invocationCallOrder[0])
    expect(savedValues.current).toEqual(getValues(true, ['cap-collectif.com']))
  })

  it('leaves the restriction disabled when the domains cannot be saved', async () => {
    registerEmailDomains.mockRejectedValue(new Error('Network error'))
    const savedValues = { current: getValues(false, []) }

    await expect(
      saveRegistrationSettings(savedValues, getValues(true, ['cap-collectif.com']), OPTIONS),
    ).rejects.toThrow('Network error')

    expect(toggleFeature).not.toHaveBeenCalled()
    expect(savedValues.current).toEqual(getValues(false, []))
  })
})

const getDeferred = <T>() => {
  let resolve: (value: T) => void = () => {}
  const promise = new Promise<T>(resolvePromise => {
    resolve = resolvePromise
  })

  return { promise, resolve }
}

/**
 * @jest-status compliant
 * @jest-reason Submits a real form whose values change during a pending mutation, like the fields left editable.
 */
describe('submitRegistrationSettings', () => {
  const intl = { formatMessage: ({ id }: { id: string }) => id } as IntlShape
  const age = { __typename: 'SimpleQuestion', id: 'UXVlc3Rpb246YWdl', title: 'Age', type: 'text' }
  // Created in the form: it has a temporary id until it is saved
  const city = { __typename: 'SimpleQuestion', id: '1b4f8c2e-5d6a-4b7c-8d9e-0f1a2b3c4d5e', title: 'City', type: 'text' }
  const savedCity = { ...city, id: 'UXVlc3Rpb246Y2l0eQ==' }

  // The submitted values share their objects with the form, which changes them in place: a change made during the
  // request must reach the same objects as in the page
  const renderForm = (defaultValues: FormValues) =>
    renderHook(() => useForm<FormValues>({ defaultValues, resolver: yupResolver(getRegistrationSettingsSchema(intl)) }))
      .result

  const startSubmit = (
    form: ReturnType<typeof renderForm>,
    savedValues: { current: FormValues },
    options: typeof OPTIONS,
  ): Promise<void> => {
    let submitting: Promise<void> = Promise.resolve()
    act(() => {
      submitting = form.current.handleSubmit(values =>
        submitRegistrationSettings(form.current, savedValues, values, options),
      )()
    })

    return submitting
  }

  it('gives their saved ids to the created questions, even when the questions are moved during the request', async () => {
    const form = renderForm(getValues(false, [], [age] as Questions))
    const savedValues = { current: getValues(false, [], [age] as Questions) }
    const save = getDeferred<Awaited<ReturnType<typeof UpdateRegistrationFormQuestionsMutation.commit>>>()
    updateQuestions.mockReturnValue(save.promise)
    act(() => form.current.setValue('registrationForm.questionnaire.questions', [age, city] as Questions))

    const submitting = startSubmit(form, savedValues, { ...OPTIONS, canEditQuestions: true })
    await waitFor(() => expect(updateQuestions).toHaveBeenCalled())
    act(() => form.current.setValue('registrationForm.questionnaire.questions', [city, age] as Questions))
    await act(async () => {
      save.resolve({
        updateRegistrationForm: { registrationForm: { questions: [age, savedCity] } },
      } as unknown as Awaited<ReturnType<typeof UpdateRegistrationFormQuestionsMutation.commit>>)
      await submitting
    })

    expect(updateQuestions.mock.calls[0][0].input.questions.map(({ question }) => question.title)).toEqual([
      'Age',
      'City',
    ])
    expect(form.current.getValues('registrationForm.questionnaire.questions').map(({ id }) => id)).toEqual([
      savedCity.id,
      age.id,
    ])
  })

  it('records as saved the texts sent, not the ones typed during the request', async () => {
    const form = renderForm(getValues(false, []))
    const savedValues = { current: getValues(false, []) }
    const save = getDeferred<Awaited<ReturnType<typeof UpdateRegistrationFormCommunicationMutation.commit>>>()
    updateCommunication.mockReturnValue(save.promise)
    act(() => form.current.setValue('communication.translations.fr-FR.topText', '<p>Bienvenue</p>'))

    const submitting = startSubmit(form, savedValues, OPTIONS)
    await waitFor(() => expect(updateCommunication).toHaveBeenCalled())
    act(() => form.current.setValue('communication.translations.fr-FR.topText', '<p>Bienvenue !</p>'))
    await act(async () => {
      save.resolve({} as Awaited<ReturnType<typeof UpdateRegistrationFormCommunicationMutation.commit>>)
      await submitting
    })

    expect(updateCommunication.mock.calls[0][0].input.translations).toEqual([
      { locale: 'fr-FR', topText: '<p>Bienvenue</p>', bottomText: '' },
    ])
    // Still to be saved: the next save sends it
    expect(savedValues.current.communication.translations['fr-FR'].topText).toBe('<p>Bienvenue</p>')
    expect(form.current.getValues('communication.translations.fr-FR.topText')).toBe('<p>Bienvenue !</p>')
  })
})
