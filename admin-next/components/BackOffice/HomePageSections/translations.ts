import type { TranslationLocale } from '@relay/HomePageSectionModalQuery.graphql'
import { isWYSIWYGContentEmpty } from '@shared/utils/isWYSIWYGContentEmpty'
import { normalizeLegacyTableBorders } from '@shared/utils/normalizeLegacyTableBorders'
import type { SectionFields } from './utils'

const formatTranslation = (values: Record<string, unknown>, locale: TranslationLocale, fields: SectionFields) => {
  const body = String(values[`${locale}-body`] ?? '').trim()

  return {
    locale,
    title: String(values[`${locale}-title`] ?? '').trim(),
    ...(fields.teaser ? { teaser: String(values[`${locale}-teaser`] ?? '').trim() } : {}),
    ...(fields.body ? { body: isWYSIWYGContentEmpty(body) ? '' : body } : {}),
  }
}

const normalizeBodyForComparison = (body: string): string => {
  const template = document.createElement('template')
  template.innerHTML = normalizeLegacyTableBorders(body) ?? ''

  // Jodit wraps plain text in a paragraph when opening the editor.
  return template.content.childElementCount === 0 ? `<p>${template.innerHTML}</p>` : template.innerHTML
}

/**
 * Whether the translation of a locale differs from the initial one: on an edition, only those translations are sent.
 */
export const isSectionTranslationChanged = (
  code: TranslationLocale,
  fields: SectionFields,
  values: Record<string, unknown>,
  initialValues: Record<string, unknown>,
): boolean => {
  const translation = formatTranslation(values, code, fields)
  const initial = formatTranslation(initialValues, code, fields)
  const bodyChanged =
    translation.body !== initial.body &&
    normalizeBodyForComparison(translation.body ?? '') !== normalizeBodyForComparison(initial.body ?? '')

  return translation.title !== initial.title || translation.teaser !== initial.teaser || bodyChanged
}

export const getSectionTranslations = (
  locales: ReadonlyArray<{ readonly code: TranslationLocale }>,
  fields: SectionFields,
  values: Record<string, unknown>,
  initialValues?: Record<string, unknown>,
) =>
  locales.flatMap(({ code }) =>
    !initialValues || isSectionTranslationChanged(code, fields, values, initialValues)
      ? [formatTranslation(values, code, fields)]
      : [],
  )
