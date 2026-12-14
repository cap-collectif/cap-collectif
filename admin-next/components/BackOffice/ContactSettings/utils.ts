import { formatCodeToLocale } from '@utils/locale-helper'
import type { IntlShape } from 'react-intl'

type AvailableLocale = {
  readonly code: string
  readonly isDefault: boolean
  readonly traductionKey: string
}

export type EditableLocale = {
  // `fr-FR`: the locale stored on the translations, sent to the mutations and used as form key
  key: string
  label: string
}

// Default confidentiality text of the contact forms, by locale key (`fr-FR`): a locale without translation has none
export type ConfidentialityTexts = Readonly<Record<string, string>>

// Same limits as the image field of the legacy form: ALLOWED_IMAGE_MIMETYPES and a 25 MB limit
export const PICTO_FORMAT = '.png,.gif,.jpg,.jpeg,.webp'
export const PICTO_MAX_SIZE = 26214400

// Minimum length of a contact form title
export const CONTACT_FORM_TITLE_MIN_LENGTH = 2

// Without the multilangue feature only the platform default locale can be edited. The default locale comes first.
export const getEditableLocales = (
  availableLocales: ReadonlyArray<AvailableLocale>,
  multilangue: boolean,
  intl: IntlShape,
): EditableLocale[] => {
  const defaultLocale = availableLocales.find(locale => locale.isDefault) ?? availableLocales[0]

  return (multilangue ? [...availableLocales] : [defaultLocale])
    .sort((a, b) => Number(b.isDefault) - Number(a.isDefault))
    .map(locale => ({ key: formatCodeToLocale(locale.code), label: intl.formatMessage({ id: locale.traductionKey }) }))
}

// Opens on the admin interface locale when it can be edited, on the platform default locale otherwise
export const getInitialLocaleKey = (editableLocales: ReadonlyArray<EditableLocale>, viewerLocale: string): string =>
  editableLocales.find(locale => locale.key === viewerLocale)?.key ?? editableLocales[0].key

// Jodit wraps a plain text in a paragraph as soon as it displays it, without any input: a rich text field still
// holds its prefilled text when its value is that text, wrapped or not
export const isPrefilledText = (value: string, prefilledText: string): boolean => {
  if (value === prefilledText) return true
  // Parsed as HTML, like the editor does, in an inert template
  const template = document.createElement('template')
  template.innerHTML = `<p>${prefilledText}</p>`

  return value === template.innerHTML
}

// First locale of the form that has a validation error, so that the locale select can display it
export const getFirstInvalidLocaleKey = (
  editableLocales: ReadonlyArray<EditableLocale>,
  translationErrors: Record<string, unknown> | undefined,
): string | undefined => editableLocales.find(locale => translationErrors?.[locale.key])?.key
