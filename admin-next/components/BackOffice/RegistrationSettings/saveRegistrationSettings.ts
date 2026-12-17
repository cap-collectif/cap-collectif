import {
  formatQuestions,
  formatQuestionsInput,
  mergeQuestionsAndJumpsBeforeSubmit,
} from '@components/BackOffice/Steps/QuestionnaireStep/utils'
import RegisterEmailDomainsMutation from '@mutations/RegisterEmailDomainsMutation'
import ToggleFeatureMutation from '@mutations/ToggleFeatureMutation'
import UpdateRegistrationFormCommunicationMutation from '@mutations/UpdateRegistrationFormCommunicationMutation'
import UpdateRegistrationFormQuestionsMutation from '@mutations/UpdateRegistrationFormQuestionsMutation'
import type { UseFormReturn } from 'react-hook-form'
import {
  AdminQuestion,
  copyFormValues,
  FormValues,
  getChangedFeatures,
  getChangedTranslations,
  getDomainValues,
  getQuestionnaireAfterSave,
  getQuestionsWithJumps,
  hasCommunicationChanged,
  hasQuestionnaireChanged,
  haveDomainsChanged,
  Questionnaire,
} from './utils'

// Values of the question editor, which reads the questions with jumps separately
export const getQuestionnaire = (questions: ReadonlyArray<AdminQuestion>): Questionnaire => ({
  questions: formatQuestions({ questions }),
  questionsWithJumps: getQuestionsWithJumps(questions),
})

type SaveOptions = {
  localeKeys: ReadonlyArray<string>
  canEditQuestions: boolean
  // Not edited on this page, but reset to false by the back end when omitted
  topTextUsingJoditWysiwyg: boolean
  bottomTextUsingJoditWysiwyg: boolean
}

/**
 * Sends the parts of the form that differ from the saved values, one mutation after the other. Each write is recorded
 * in `savedValues` as soon as it succeeds: if a later one fails, a retry only sends what is not saved.
 * Resolves with the questions returned by the back end when they were saved: the created questions and choices get
 * their real ids, so that a later save updates them instead of creating them again.
 */
export const saveRegistrationSettings = async (
  savedValues: { current: FormValues },
  values: FormValues,
  { localeKeys, canEditQuestions, topTextUsingJoditWysiwyg, bottomTextUsingJoditWysiwyg }: SaveOptions,
): Promise<Questionnaire | null> => {
  const saved = savedValues.current

  // Saved before the features: the restriction is only enabled once its list is saved, so that a failure leaves it
  // disabled instead of filtering the registrations with the previous list
  if (values.features.restrict_registration_via_email_domain && haveDomainsChanged(saved.domains, values.domains)) {
    await RegisterEmailDomainsMutation.commit({
      input: { domains: getDomainValues(values.domains).map(value => ({ value })) },
    })
    savedValues.current = { ...savedValues.current, domains: values.domains }
  }

  for (const feature of getChangedFeatures(saved.features, values.features)) {
    const response = await ToggleFeatureMutation.commit({
      input: { type: feature, enabled: values.features[feature] },
    })
    if (!response.toggleFeature?.featureFlag) throw new Error(`The feature "${feature}" was not switched.`)
    savedValues.current = {
      ...savedValues.current,
      features: { ...savedValues.current.features, [feature]: values.features[feature] },
    }
  }

  if (hasCommunicationChanged(saved.communication, values.communication, localeKeys)) {
    await UpdateRegistrationFormCommunicationMutation.commit({
      input: {
        topTextDisplayed: values.communication.topTextDisplayed,
        bottomTextDisplayed: values.communication.bottomTextDisplayed,
        topTextUsingJoditWysiwyg,
        bottomTextUsingJoditWysiwyg,
        translations: getChangedTranslations(
          saved.communication.translations,
          values.communication.translations,
          localeKeys,
        ),
      },
    })
    savedValues.current = { ...savedValues.current, communication: values.communication }
  }

  const { questionnaire } = values.registrationForm
  if (!canEditQuestions || !hasQuestionnaireChanged(saved.registrationForm.questionnaire, questionnaire)) return null

  const response = await UpdateRegistrationFormQuestionsMutation.commit({
    input: { questions: formatQuestionsInput(mergeQuestionsAndJumpsBeforeSubmit(questionnaire)) },
  })
  const savedQuestionnaire = getQuestionnaire(response.updateRegistrationForm?.registrationForm?.questions ?? [])
  savedValues.current = { ...savedValues.current, registrationForm: { questionnaire: savedQuestionnaire } }

  return savedQuestionnaire
}

/**
 * Saves the values submitted, then makes them the default values of the form. The fields stay editable during the
 * request: the changes made since the submit are kept, and stay dirty.
 */
export const submitRegistrationSettings = async (
  form: Pick<UseFormReturn<FormValues>, 'getValues' | 'reset'>,
  savedValues: { current: FormValues },
  values: FormValues,
  options: SaveOptions,
): Promise<void> => {
  // The submitted values share their objects with the form, which changes them in place during the request: the save
  // and the matching of the saved questions read a copy, as it was submitted
  const submitted = copyFormValues(values)
  const savedQuestionnaire = await saveRegistrationSettings(savedValues, submitted, options)

  // The saved values become the default values, then the current input is restored against them
  form.reset(
    savedQuestionnaire ? { ...submitted, registrationForm: { questionnaire: savedQuestionnaire } } : submitted,
    { keepValues: true },
  )
  const currentValues = form.getValues()
  // Restored through reset, which refreshes the lists of the question editor: a setValue right after a reset
  // would only update the values, the field arrays being registered again on the next render.
  form.reset(
    savedQuestionnaire
      ? {
          ...currentValues,
          registrationForm: {
            questionnaire: getQuestionnaireAfterSave(
              submitted.registrationForm.questionnaire,
              savedQuestionnaire,
              currentValues.registrationForm.questionnaire,
            ),
          },
        }
      : currentValues,
    { keepDefaultValues: true },
  )
}
