import type { GlobalSettingsListQuery$data } from '@relay/GlobalSettingsListQuery.graphql'
import { formatCodeToLocale } from '@utils/locale-helper'

export type GlobalSetting = GlobalSettingsListQuery$data['globalSettings'][number]
export type Timezone = GlobalSettingsListQuery$data['globalSettingsTimezones'][number]
export type Locale = GlobalSettingsListQuery$data['availableLocales'][number]

export const TIMEZONE_KEYNAME = 'global.timezone'
// SiteParameter::TYPE_JS
export const TYPE_JS = 3

export const getSettingValue = (setting: GlobalSetting, localeKey: string): string =>
  setting.isTranslatable
    ? setting.translations?.find(translation => translation?.locale === localeKey)?.value ?? ''
    : setting.value ?? ''

// Without the multilangue feature only the platform default locale is editable, whatever the admin's
// locale cookie says (the back-end stores the value under the default locale in that case)
export const getDisplayedLocale = (
  availableLocales: ReadonlyArray<Locale>,
  viewerLocale: string,
  multilangue: boolean,
): Locale => {
  const defaultLocale = availableLocales.find(locale => locale.isDefault) ?? availableLocales[0]
  if (!multilangue) return defaultLocale

  return availableLocales.find(locale => formatCodeToLocale(locale.code) === viewerLocale) ?? defaultLocale
}

// Value preselected in the modal field
export const getInitialValue = (
  setting: GlobalSetting,
  localeKey: string,
  timezones: ReadonlyArray<Timezone>,
): string => {
  const value = getSettingValue(setting, localeKey)
  if (setting.keyname !== TIMEZONE_KEYNAME || timezones.some(timezone => timezone.value === value)) {
    return value
  }
  // A bare identifier (e.g. "Europe/Paris", as in the fixtures) preselects its choice; it is only sent
  // if the admin changes it, since unchanged values are never saved.
  return timezones.find(timezone => timezone.label === value.split(' ')[0])?.value ?? value
}

// Help texts are translation keys separated by spaces
export const getHelpText = (setting: GlobalSetting, formatMessage: (descriptor: { id: string }) => string): string =>
  (setting.helpText ?? '')
    .split(' ')
    .filter(Boolean)
    .map(key => formatMessage({ id: key }))
    .join(' ')
