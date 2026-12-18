import { isSectionTranslationChanged } from '@components/BackOffice/HomePageSections/translations'
import { FIELDS_BY_TYPE } from '@components/BackOffice/HomePageSections/utils'
import type { TranslationLocale } from '@relay/ProjectsSectionFormQuery.graphql'
import type { IntlShape } from 'react-intl'
import * as yup from 'yup'
import {
  isMostRecent,
  MAX_PROJECTS_DISPLAYED,
  ProjectsSectionFormValues,
  TEASER_MAX_LENGTH,
  TITLE_MAX_LENGTH,
} from './utils'

const isBlank = (value: unknown): boolean => String(value ?? '').trim() === ''

// Checked on the trimmed value, as sent
const isWithinLength = (value: unknown, maxLength: number): boolean => String(value ?? '').trim().length <= maxLength

/**
 * The translations are only checked in the locales that will be sent, i.e. changed since the last save: an unchanged
 * translation that breaks a rule (e.g. an older subtitle longer than the limit) must not prevent saving the rest.
 */
export const getProjectsSectionSchema = (
  intl: IntlShape,
  locales: ReadonlyArray<{ readonly code: TranslationLocale }>,
  defaultLocaleCode: TranslationLocale,
  savedValues: { readonly current: ProjectsSectionFormValues },
) => {
  const requiredMessage = intl.formatMessage({ id: 'global.required' })
  const getMaxLengthMessage = (quantity: number) => intl.formatMessage({ id: 'characters-maximum' }, { quantity })
  const numberSchema = yup
    .number()
    .transform((value, originalValue) => (originalValue === '' ? undefined : value))
    .typeError(requiredMessage)
    .required(requiredMessage)
    .integer(intl.formatMessage({ id: 'must-be-integer' }))

  const localeFields: Record<string, yup.AnySchema> = {}
  locales.forEach(({ code }) => {
    const titleField = `${code}-title` as const
    const teaserField = `${code}-teaser` as const
    const isSent = (parent: ProjectsSectionFormValues): boolean =>
      isSectionTranslationChanged(code, FIELDS_BY_TYPE.projects, parent, savedValues.current)

    localeFields[titleField] = yup
      .string()
      .test(
        'required-when-sent',
        requiredMessage,
        (value, { parent }) =>
          !isSent(parent) ||
          !isBlank(value) ||
          // Outside the default locale, the title is only required once the locale is translated or its subtitle filled
          (code !== defaultLocaleCode && isBlank(parent[teaserField]) && isBlank(savedValues.current[titleField])),
      )
      .test(
        'max-length-when-sent',
        getMaxLengthMessage(TITLE_MAX_LENGTH),
        (value, { parent }) => !isSent(parent) || isWithinLength(value, TITLE_MAX_LENGTH),
      )
    localeFields[teaserField] = yup
      .string()
      .nullable()
      .test(
        'max-length-when-sent',
        getMaxLengthMessage(TEASER_MAX_LENGTH),
        (value, { parent }) => !isSent(parent) || isWithinLength(value, TEASER_MAX_LENGTH),
      )
  })

  return yup.object().shape({
    ...localeFields,
    position: numberSchema.min(0, intl.formatMessage({ id: 'must-be-positive-integer' })),
    // The number of projects is only displayed, and checked, with the most recent projects
    nbObjects: yup.mixed().when('displayMode', {
      is: isMostRecent,
      then: numberSchema
        .min(1, intl.formatMessage({ id: 'global.n-minimum' }, { n: 1 }))
        .max(MAX_PROJECTS_DISPLAYED, intl.formatMessage({ id: 'n-maximum' }, { n: MAX_PROJECTS_DISPLAYED })),
    }),
  })
}
