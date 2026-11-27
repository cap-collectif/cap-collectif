import { FieldInput, FormControl, Select } from '@cap-collectif/form'
import { Box, Button, CapUIFontWeight, Flex, FormGuideline, Text } from '@cap-collectif/ui'
import UpdateGlobalSettingsMutation from '@mutations/UpdateGlobalSettingsMutation'
import type { GlobalSettingsFormQuery, GlobalSettingsFormQuery$data } from '@relay/GlobalSettingsFormQuery.graphql'
import type { UpdateGlobalSettingInput } from '@relay/UpdateGlobalSettingsMutation.graphql'
import useFeatureFlag from '@shared/hooks/useFeatureFlag'
import { pxToRem } from '@shared/utils/pxToRem'
import { mutationErrorToast, successToast } from '@shared/utils/toasts'
import { formatCodeToLocale } from '@utils/locale-helper'
import * as React from 'react'
import { FormProvider, useForm } from 'react-hook-form'
import { useIntl } from 'react-intl'
import { graphql, useLazyLoadQuery } from 'react-relay'

export const QUERY = graphql`
  query GlobalSettingsFormQuery {
    globalSettings {
      id
      keyname
      type
      isEnabled
      isTranslatable
      helpText
      value
      translations {
        locale
        value
      }
    }
    globalSettingsTimezones {
      label
      value
    }
    availableLocales(includeDisabled: false) {
      code
      isDefault
      traductionKey
    }
  }
`

type GlobalSetting = GlobalSettingsFormQuery$data['globalSettings'][number]
type Timezone = GlobalSettingsFormQuery$data['globalSettingsTimezones'][number]
type AvailableLocale = GlobalSettingsFormQuery$data['availableLocales'][number]

type EditableLocale = {
  // `FR_FR`: the TranslationLocale enum value expected by the mutation.
  code: AvailableLocale['code']
  // `fr-FR`: the code stored on the translations, also used as form key.
  key: string
  label: string
}

type SettingValues = { isEnabled: boolean; values: Record<string, string> }
type FormValues = Record<string, SettingValues>

const TIMEZONE_KEYNAME = 'global.timezone'
// SiteParameter::TYPE_JS
const TYPE_JS = 3
// Width of the locale select and of the one-line fields; script textareas keep the full width
const FIELD_MAX_WIDTH = pxToRem(300)

// react-hook-form reads dots as nested paths: keynames are turned into field-safe keys
const getFieldKey = (keyname: string) => keyname.replace(/[^a-zA-Z0-9]/g, '_')

const getInitialValue = (setting: GlobalSetting, localeKey: string, timezones: ReadonlyArray<Timezone>): string => {
  if (setting.isTranslatable) {
    return setting.translations?.find(translation => translation?.locale === localeKey)?.value ?? ''
  }
  const value = setting.value ?? ''
  if (setting.keyname !== TIMEZONE_KEYNAME || timezones.some(timezone => timezone.value === value)) {
    return value
  }
  // A bare identifier (e.g. "Europe/Paris", as in the fixtures) preselects its choice; it is only sent
  // if the admin changes it, since unchanged values are never saved.
  return timezones.find(timezone => timezone.label === value.split(' ')[0])?.value ?? value
}

const GlobalSettingsForm: React.FC = () => {
  const intl = useIntl()
  const multilangue = useFeatureFlag('multilangue')
  const { globalSettings, globalSettingsTimezones, availableLocales } = useLazyLoadQuery<GlobalSettingsFormQuery>(
    QUERY,
    {},
  )

  const defaultLocale = availableLocales.find(locale => locale.isDefault) ?? availableLocales[0]
  const toEditableLocale = (locale: AvailableLocale): EditableLocale => ({
    code: locale.code,
    key: formatCodeToLocale(locale.code),
    label: intl.formatMessage({ id: locale.traductionKey }),
  })
  // Without the multilangue feature only the platform default locale can be edited.
  const editableLocales: EditableLocale[] = (multilangue ? [...availableLocales] : [defaultLocale])
    .sort((a, b) => Number(b.isDefault) - Number(a.isDefault))
    .map(toEditableLocale)
  const defaultEditableLocale = toEditableLocale(defaultLocale)
  const hasTranslatableSetting = globalSettings.some(setting => setting.isTranslatable)
  // Opens on the admin interface locale when it can be edited, on the platform default locale otherwise.
  const [currentLocaleKey, setCurrentLocaleKey] = React.useState(
    editableLocales.find(locale => locale.key === intl.locale)?.key ?? defaultEditableLocale.key,
  )
  const currentLocale = editableLocales.find(locale => locale.key === currentLocaleKey) ?? defaultEditableLocale

  // A non-translatable setting has a single value, stored under the default locale key of the form.
  const getSettingLocales = (setting: GlobalSetting) =>
    setting.isTranslatable ? editableLocales : [defaultEditableLocale]

  const defaultValues: FormValues = Object.fromEntries(
    globalSettings.map(setting => [
      getFieldKey(setting.keyname),
      {
        isEnabled: setting.isEnabled,
        values: Object.fromEntries(
          getSettingLocales(setting).map(locale => [
            locale.key,
            getInitialValue(setting, locale.key, globalSettingsTimezones),
          ]),
        ),
      },
    ]),
  )
  // Values of the last successful save: only the settings that differ from them are sent.
  const savedValuesRef = React.useRef<FormValues>(defaultValues)
  const form = useForm<FormValues>({ defaultValues })
  const { control, formState, getValues, handleSubmit, reset } = form

  const getSettingsToSave = (values: FormValues): UpdateGlobalSettingInput[] =>
    globalSettings.flatMap(setting => {
      const fieldKey = getFieldKey(setting.keyname)
      const savedSetting = savedValuesRef.current[fieldKey]
      const newSetting = values[fieldKey]
      const translations = getSettingLocales(setting)
        .filter(locale => (newSetting.values[locale.key] ?? '') !== (savedSetting.values[locale.key] ?? ''))
        .map(locale => ({ locale: locale.code, value: newSetting.values[locale.key] ?? '' }))

      if (translations.length === 0 && newSetting.isEnabled === savedSetting.isEnabled) return []

      return [{ id: setting.id, isEnabled: newSetting.isEnabled, translations }]
    })

  const onSubmit = async (values: FormValues) => {
    const settings = getSettingsToSave(values)
    if (settings.length === 0) return

    try {
      const { updateGlobalSettings } = await UpdateGlobalSettingsMutation.commit({ input: { settings } })
      if (!updateGlobalSettings || updateGlobalSettings.errorCode) {
        throw new Error(updateGlobalSettings?.errorCode ?? 'UNKNOWN_ERROR')
      }
      savedValuesRef.current = values
      // The fields stay editable during the request: reset(values) alone would bring back the values taken
      // on submit and erase what was typed meanwhile. The saved values become the default values, then the
      // current input is restored against them, so that only the changes made since the submit stay dirty.
      reset(values, { keepValues: true })
      reset(getValues(), { keepDefaultValues: true })
      successToast(intl.formatMessage({ id: 'admin.update.successful' }))
    } catch {
      mutationErrorToast(intl)
    }
  }

  const timezoneOptions = globalSettingsTimezones.map(timezone => ({ label: timezone.label, value: timezone.value }))

  const renderValueField = (setting: GlobalSetting, name: string, id: string, titleId: string) => {
    if (setting.keyname === TIMEZONE_KEYNAME) {
      // The select input is not the element with this id: it is named by the title through aria-labelledby
      return (
        <FieldInput
          type="select"
          name={name}
          id={id}
          control={control}
          options={timezoneOptions}
          aria-labelledby={titleId}
        />
      )
    }
    if (setting.type === TYPE_JS) {
      return <FieldInput type="textarea" name={name} id={id} control={control} rows={10} />
    }

    return <FieldInput type="text" name={name} id={id} control={control} />
  }

  return (
    <FormProvider {...form}>
      <Box bg="white" p="lg" borderRadius={pxToRem(8)}>
        <Flex as="form" direction="column" gap="lg" onSubmit={handleSubmit(onSubmit)}>
          {multilangue && hasTranslatableSetting && (
            <Flex direction="column" gap="xs" maxWidth={FIELD_MAX_WIDTH}>
              <Text id="global-settings-locale-label" as="span" fontWeight={CapUIFontWeight.Semibold}>
                {intl.formatMessage({ id: 'global.current-content-language' })}
              </Text>
              <Select
                aria-labelledby="global-settings-locale-label"
                options={editableLocales.map(locale => ({ label: locale.label, value: locale.key }))}
                value={currentLocaleKey}
                onChange={value => {
                  if (typeof value === 'string' && value) setCurrentLocaleKey(value)
                }}
              />
            </Flex>
          )}
          {globalSettings.map(setting => {
            const fieldKey = getFieldKey(setting.keyname)
            const localeKey = setting.isTranslatable ? currentLocale.key : defaultEditableLocale.key
            const valueName = `${fieldKey}.values.${localeKey}`
            // The DOM id includes the locale of a translatable value: "global_site_fullname-FR_FR"
            const valueId = setting.isTranslatable ? `${fieldKey}-${currentLocale.code}` : fieldKey
            const titleId = `${fieldKey}-title`
            // Script textareas take the full width; the other fields are as narrow as the locale select
            const fieldMaxWidth = setting.type === TYPE_JS ? undefined : FIELD_MAX_WIDTH
            const helpText = (setting.helpText ?? '')
              .split(' ')
              .filter(Boolean)
              .map(key => intl.formatMessage({ id: key }))
              .join(' ')

            return (
              // A group named by the setting title gives its context to the repeated "Published" switches
              <Box key={setting.id} role="group" aria-labelledby={titleId}>
                {/* Above a narrow field, the switch is aligned on the right edge of the field */}
                <Flex
                  align="center"
                  justify={fieldMaxWidth ? 'space-between' : 'flex-start'}
                  gap="md"
                  mb="xs"
                  maxWidth={fieldMaxWidth}
                >
                  <Text as="label" id={titleId} htmlFor={valueId} fontWeight={CapUIFontWeight.Semibold}>
                    {intl.formatMessage({ id: setting.keyname })}
                  </Text>
                  <FormControl name={`${fieldKey}.isEnabled`} control={control} width="auto" mb={0}>
                    <FieldInput
                      type="switch"
                      name={`${fieldKey}.isEnabled`}
                      id={`${fieldKey}-isEnabled`}
                      control={control}
                    >
                      {intl.formatMessage({ id: 'global.published' })}
                    </FieldInput>
                  </FormControl>
                </Flex>
                {/* The key remounts the field on locale change, so that it shows the value of the new locale */}
                <FormControl name={valueName} control={control} key={valueName} mb={0} maxWidth={fieldMaxWidth}>
                  {helpText && <FormGuideline>{helpText}</FormGuideline>}
                  {renderValueField(setting, valueName, valueId, titleId)}
                </FormControl>
              </Box>
            )
          })}
          <Flex>
            <Button
              type="submit"
              variant="primary"
              variantColor="primary"
              variantSize="small"
              isLoading={formState.isSubmitting}
              disabled={!formState.isDirty}
            >
              {intl.formatMessage({ id: 'global.save' })}
            </Button>
          </Flex>
        </Flex>
      </Box>
    </FormProvider>
  )
}

export default GlobalSettingsForm
