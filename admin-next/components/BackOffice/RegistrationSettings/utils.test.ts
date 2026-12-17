import type { IntlShape } from 'react-intl'
import {
  FormValues,
  getChangedFeatures,
  getChangedTranslations,
  getQuestionnaireAfterSave,
  getQuestionsWithJumps,
  getRegistrationSettingsSchema,
  haveDomainsChanged,
  Questionnaire,
} from './utils'

const FEATURES = {
  registration: true,
  restrict_registration_via_email_domain: false,
  zipcode_at_register: false,
  user_type: true,
  consent_internal_communication: false,
  consent_external_communication: false,
  captcha: false,
}

/**
 * @jest-status compliant
 * @jest-reason Selects what the single save of the registration settings sends to each mutation.
 */
describe('Registration settings save', () => {
  it('only switches the features whose value changed', () => {
    expect(getChangedFeatures(FEATURES, { ...FEATURES, registration: false, captcha: true })).toEqual([
      'registration',
      'captcha',
    ])
  })

  it('requires at least one domain only while the registration is restricted to them', async () => {
    const intl = { formatMessage: ({ id }: { id: string }) => id } as IntlShape
    const schema = getRegistrationSettingsSchema(intl)
    const getValues = (restricted: boolean, domains: FormValues['domains']) =>
      ({ features: { ...FEATURES, restrict_registration_via_email_domain: restricted }, domains } as FormValues)

    await expect(schema.validate(getValues(true, []))).rejects.toThrow('admin.registration.domain-names-required')
    await expect(schema.validate(getValues(true, [{ value: ' ' }]))).rejects.toThrow('global.required')
    await expect(schema.isValid(getValues(true, [{ value: 'cap-collectif.com' }]))).resolves.toBe(true)
    await expect(schema.isValid(getValues(false, []))).resolves.toBe(true)
  })

  it('ignores the spaces around the domains', () => {
    expect(haveDomainsChanged([{ value: 'cap-collectif.com' }], [{ value: ' cap-collectif.com ' }])).toBe(false)
    expect(haveDomainsChanged([{ value: 'cap-collectif.com' }], [])).toBe(true)
  })

  it('sends both texts of a changed locale, and no locale whose empty content was only normalized', () => {
    const saved = {
      'fr-FR': { topText: '<p>Bienvenue</p>', bottomText: '<p>Merci</p>' },
      'en-GB': { topText: '', bottomText: '' },
    }
    const current = {
      'fr-FR': { topText: '<p>Bienvenue !</p>', bottomText: '<p>Merci</p>' },
      'en-GB': { topText: '<p><br></p>', bottomText: '' },
    }

    expect(getChangedTranslations(saved, current, ['fr-FR', 'en-GB'])).toEqual([
      { locale: 'fr-FR', topText: '<p>Bienvenue !</p>', bottomText: '<p>Merci</p>' },
    ])
  })

  it('keeps the questions with jumps or with an always jump destination, so that the save does not drop them', () => {
    const jump = { id: 'jump1', origin: { id: 'question1' }, destination: { id: 'question3' }, conditions: [] }
    const questions = [
      { id: 'question1', title: 'With jump', jumps: [jump], destinationJumps: [], alwaysJumpDestinationQuestion: null },
      {
        id: 'question2',
        title: 'With always jump',
        jumps: [],
        destinationJumps: [],
        alwaysJumpDestinationQuestion: { id: 'question3' },
      },
      { id: 'question3', title: 'Without jump', jumps: [], destinationJumps: [], alwaysJumpDestinationQuestion: null },
    ]

    expect(getQuestionsWithJumps(questions).map(question => question.id)).toEqual(['question1', 'question2'])
    expect(getQuestionsWithJumps(questions)[0]).toEqual({
      id: 'question1',
      title: 'With jump',
      jumps: [jump],
      destinationJumps: [],
      alwaysJumpDestinationQuestion: null,
    })
  })
})

const getTestQuestionnaire = (
  questions: Array<Record<string, unknown>>,
  questionsWithJumps: Array<Record<string, unknown>> = [],
): Questionnaire => ({ questions, questionsWithJumps } as unknown as Questionnaire)

/**
 * @jest-status compliant
 * @jest-reason Checks the questions kept after a save, from explicit sent, saved and current questionnaires.
 */
describe('Registration settings questions after a save', () => {
  const CREATED_QUESTION_ID = '1b4f8c2e-5d6a-4b7c-8d9e-0f1a2b3c4d5e'
  const age = { id: 'UXVlc3Rpb246YWdl', title: 'Age' }
  const city = { id: CREATED_QUESTION_ID, title: 'City', choices: [{ id: 'temp-paris', title: 'Paris' }] }
  // The back end returns more fields than the form sends: the saved questions are told apart by their number
  const savedAge = { ...age, number: 1 }
  const savedCity = {
    id: 'UXVlc3Rpb246Y2l0eQ==',
    title: 'City',
    number: 2,
    choices: [{ id: 'UXVlc3Rpb25DaG9pY2U6cGFyaXM=', title: 'Paris' }],
  }
  const submitted = getTestQuestionnaire([age, city])
  const saved = getTestQuestionnaire([savedAge, savedCity])

  it('takes the saved questions when nothing changed during the request', () => {
    expect(getQuestionnaireAfterSave(submitted, saved, submitted)).toEqual(saved)
  })

  it('keeps the order changed during the request', () => {
    expect(getQuestionnaireAfterSave(submitted, saved, getTestQuestionnaire([city, age])).questions).toEqual([
      savedCity,
      savedAge,
    ])
  })

  it('keeps the edits made during the request, with the saved ids of the created question and choice', () => {
    const jump = {
      id: 'temp-jump',
      origin: { id: CREATED_QUESTION_ID },
      destination: { id: age.id },
      conditions: [{ question: { id: CREATED_QUESTION_ID }, value: { id: 'temp-paris' } }],
    }
    const current = getTestQuestionnaire(
      [age, { ...city, title: 'Town' }],
      [{ id: CREATED_QUESTION_ID, title: 'Town', jumps: [jump] }],
    )

    expect(getQuestionnaireAfterSave(submitted, saved, current)).toEqual(
      getTestQuestionnaire(
        [savedAge, { id: savedCity.id, title: 'Town', choices: savedCity.choices }],
        [
          {
            id: savedCity.id,
            title: 'Town',
            jumps: [
              {
                ...jump,
                origin: { id: savedCity.id },
                conditions: [{ question: { id: savedCity.id }, value: { id: savedCity.choices[0].id } }],
              },
            ],
          },
        ],
      ),
    )
  })

  it('takes the saved questions when they cannot be matched with the questions sent', () => {
    const savedWithoutCity = getTestQuestionnaire([savedAge])

    expect(getQuestionnaireAfterSave(submitted, savedWithoutCity, getTestQuestionnaire([city, age]))).toEqual(
      savedWithoutCity,
    )
  })

  it('takes the saved questions when an existing question is not at the position it was sent', () => {
    const savedInAnotherOrder = getTestQuestionnaire([savedCity, savedAge])

    expect(getQuestionnaireAfterSave(submitted, savedInAnotherOrder, getTestQuestionnaire([city, age]))).toEqual(
      savedInAnotherOrder,
    )
  })
})
