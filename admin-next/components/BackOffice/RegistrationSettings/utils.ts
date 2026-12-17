import type { Questionnaire as StepQuestionnaire } from '@components/BackOffice/Steps/QuestionnaireStep/utils'
import type { RegistrationFormCommunicationInput } from '@relay/UpdateRegistrationFormCommunicationMutation.graphql'
import { isWYSIWYGContentEmpty } from '@shared/utils/isWYSIWYGContentEmpty'
import { isUuidOrTmp } from '@shared/utils/uuid'
import '@shared/utils/yupExtensions'
import type { IntlShape } from 'react-intl'
import * as yup from 'yup'

// Features switched on this page: they are saved with the rest of the form
export const REGISTRATION_FEATURES = [
  'registration',
  'restrict_registration_via_email_domain',
  'zipcode_at_register',
  'user_type',
  'consent_internal_communication',
  'consent_external_communication',
  'captcha',
] as const

export type RegistrationFeature = typeof REGISTRATION_FEATURES[number]

export type CommunicationTranslation = {
  topText: string
  bottomText: string
}

export type Communication = {
  topTextDisplayed: boolean
  bottomTextDisplayed: boolean
  // Indexed by locale key (`fr-FR`)
  translations: Record<string, CommunicationTranslation>
}

// Values read by the question editor
export type Questionnaire = Pick<StepQuestionnaire, 'questions' | 'questionsWithJumps'>

export type FormValues = {
  features: Record<RegistrationFeature, boolean>
  domains: Array<{ value: string }>
  communication: Communication
  // The question editor reads its questions under `<key>.questionnaire`
  registrationForm: { questionnaire: Questionnaire }
  // Question being edited in the question modal
  temporaryQuestion?: any
}

// The form values are plain data, read from the API or typed in the fields: a JSON copy is a deep copy of them
export const copyFormValues = (values: FormValues): FormValues => JSON.parse(JSON.stringify(values))

export type AdminQuestion = {
  readonly id: string
  readonly title: string
  readonly jumps?: ReadonlyArray<unknown> | null
  readonly destinationJumps?: ReadonlyArray<unknown> | null
  readonly alwaysJumpDestinationQuestion?: unknown
}

// The domains are only validated while the registration is restricted to them: the list is hidden otherwise. At least
// one is required, since an empty list would then refuse every registration by email.
export const getRegistrationSettingsSchema = (intl: IntlShape) =>
  yup.lazy((values: FormValues) =>
    yup.object({
      domains: values?.features?.restrict_registration_via_email_domain
        ? yup
            .array()
            .of(yup.object({ value: yup.string().notBlank(intl.formatMessage({ id: 'global.required' })) }))
            .min(1, intl.formatMessage({ id: 'admin.registration.domain-names-required' }))
        : yup.array(),
    }),
  )

export const getChangedFeatures = (
  saved: FormValues['features'],
  current: FormValues['features'],
): RegistrationFeature[] => REGISTRATION_FEATURES.filter(feature => saved[feature] !== current[feature])

export const getDomainValues = (domains: FormValues['domains']): string[] => domains.map(({ value }) => value.trim())

export const haveDomainsChanged = (saved: FormValues['domains'], current: FormValues['domains']): boolean =>
  JSON.stringify(getDomainValues(saved)) !== JSON.stringify(getDomainValues(current))

// Rich text editors normalize an empty content to markup like "<p><br></p>"
const hasTextChanged = (saved: string, current: string): boolean =>
  saved !== current && !(isWYSIWYGContentEmpty(saved) && isWYSIWYGContentEmpty(current))

// The back end replaces both texts of each translation it receives: a changed locale is sent with its two texts
export const getChangedTranslations = (
  saved: Communication['translations'],
  current: Communication['translations'],
  localeKeys: ReadonlyArray<string>,
): RegistrationFormCommunicationInput[] =>
  localeKeys
    .filter(
      localeKey =>
        hasTextChanged(saved[localeKey].topText, current[localeKey].topText) ||
        hasTextChanged(saved[localeKey].bottomText, current[localeKey].bottomText),
    )
    .map(localeKey => ({
      locale: localeKey,
      topText: current[localeKey].topText,
      bottomText: current[localeKey].bottomText,
    }))

export const hasCommunicationChanged = (
  saved: Communication,
  current: Communication,
  localeKeys: ReadonlyArray<string>,
): boolean =>
  saved.topTextDisplayed !== current.topTextDisplayed ||
  saved.bottomTextDisplayed !== current.bottomTextDisplayed ||
  getChangedTranslations(saved.translations, current.translations, localeKeys).length > 0

export const hasQuestionnaireChanged = (saved: Questionnaire, current: Questionnaire): boolean =>
  JSON.stringify(saved) !== JSON.stringify(current)

// Ids given by the back end to the questions and choices created by the form, by temporary id. The back end saves
// them in the order sent: null when the lists cannot be matched that way.
const getSavedIds = (submitted: Questionnaire, saved: Questionnaire): Map<string, string> | null => {
  if (submitted.questions.length !== saved.questions.length) return null

  const ids = new Map<string, string>()
  // An existing question or choice keeps its id: another id at its position means another order
  let isSameOrder = true
  const match = (sentId: string | null | undefined, savedId: string | null | undefined) => {
    if (!sentId || !savedId) return
    if (isUuidOrTmp(sentId)) ids.set(sentId, savedId)
    else if (sentId !== savedId) isSameOrder = false
  }
  submitted.questions.forEach((question, index) => {
    const savedQuestion = saved.questions[index]
    match(question.id, savedQuestion.id)
    question.choices?.forEach((choice, choiceIndex) => match(choice.id, savedQuestion.choices?.[choiceIndex]?.id))
  })

  return isSameOrder ? ids : null
}

// Replaces the temporary ids wherever they are referenced: questions, choices, jumps and their conditions
const replaceIds = (questionnaire: Questionnaire, ids: Map<string, string>): Questionnaire =>
  JSON.parse(JSON.stringify(questionnaire), (_key, value) =>
    typeof value === 'string' && ids.has(value) ? ids.get(value) : value,
  )

/**
 * Questions of the form after a save: the questions returned by the back end, with the changes made since the submit
 * (questions edited, created, removed or moved during the request). The questions created by the submit get their
 * saved ids, so that a later save updates them instead of creating them again.
 */
export const getQuestionnaireAfterSave = (
  submitted: Questionnaire,
  saved: Questionnaire,
  current: Questionnaire,
): Questionnaire => {
  const ids = getSavedIds(submitted, saved)
  // Without the saved ids, the created questions would be sent again: the changes made since the submit are dropped
  if (!ids) return saved

  const submittedWithSavedIds = replaceIds(submitted, ids)
  const currentWithSavedIds = replaceIds(current, ids)
  const isUnchanged = (value: unknown, submittedValue: unknown) =>
    JSON.stringify(value) === JSON.stringify(submittedValue)

  return {
    questions: currentWithSavedIds.questions.map(question => {
      const submittedQuestion = submittedWithSavedIds.questions.find(({ id }) => id === question.id)
      const savedQuestion = saved.questions.find(({ id }) => id === question.id)

      return savedQuestion && submittedQuestion && isUnchanged(question, submittedQuestion) ? savedQuestion : question
    }),
    questionsWithJumps: isUnchanged(currentWithSavedIds.questionsWithJumps, submittedWithSavedIds.questionsWithJumps)
      ? saved.questionsWithJumps
      : currentWithSavedIds.questionsWithJumps,
  }
}

// The registration form has no `questions(filter: JUMPS_ONLY)`: its questions with jumps are selected here. The save
// merges the jumps of these questions into the questions sent, so a question missing here would lose its jumps.
export const getQuestionsWithJumps = (questions: ReadonlyArray<AdminQuestion>): Questionnaire['questionsWithJumps'] =>
  questions
    .filter(question => (question.jumps?.length ?? 0) > 0 || !!question.alwaysJumpDestinationQuestion)
    .map(({ id, title, jumps, destinationJumps, alwaysJumpDestinationQuestion }) => ({
      id,
      title,
      jumps,
      destinationJumps,
      alwaysJumpDestinationQuestion,
    }))
