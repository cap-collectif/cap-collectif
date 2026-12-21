import { FieldInput, FormControl, Select } from '@cap-collectif/form'
import {
  Button,
  ButtonGroup,
  ButtonQuickAction,
  CapUIFontWeight,
  CapUIIcon,
  CapUIIconSize,
  CapUIModalSize,
  Flex,
  FormGuideline,
  FormLabel,
  Heading,
  Modal,
  Text,
} from '@cap-collectif/ui'
import UpdateGlobalSettingsMutation from '@mutations/UpdateGlobalSettingsMutation'
import type { TranslationLocale } from '@relay/UpdateGlobalSettingsMutation.graphql'
import { useFeatureFlag } from '@shared/hooks/useFeatureFlag'
import { pxToRem } from '@shared/utils/pxToRem'
import { mutationErrorToast, successToast } from '@shared/utils/toasts'
import { formatCodeToLocale } from '@utils/locale-helper'
import * as React from 'react'
import { useForm } from 'react-hook-form'
import { useIntl } from 'react-intl'
import {
  getDisplayedLocale,
  getHelpText,
  getInitialValue,
  GlobalSetting,
  Locale,
  Timezone,
  TIMEZONE_KEYNAME,
  TYPE_JS,
} from './utils'

type FormValues = { isEnabled: boolean } & Record<string, string | boolean>

type Props = {
  setting: GlobalSetting
  availableLocales: ReadonlyArray<Locale>
  timezones: ReadonlyArray<Timezone>
}

type FormProps = Props & { hide: () => void }

// One field per locale, so switching language only changes which field is displayed
const getFieldName = (code: TranslationLocale) => `${code}-value`

// Rendered inside the Modal: its content is unmounted on hide, so the form starts from the last saved
// values each time the modal is opened.
const GlobalSettingForm: React.FC<FormProps> = ({ setting, availableLocales, timezones, hide }) => {
  const intl = useIntl()
  const formId = React.useId()
  const multilangue = useFeatureFlag('multilangue')
  const displayedLocale = getDisplayedLocale(availableLocales, intl.locale, multilangue)
  const [currentLocaleCode, setCurrentLocaleCode] = React.useState<TranslationLocale>(displayedLocale.code)
  // A non-translatable setting has a single value
  const editableLocales = setting.isTranslatable ? availableLocales : [displayedLocale]
  // Initial values of the form, also used to find the locales whose value changed
  const [defaultValues] = React.useState(() => {
    const values: FormValues = { isEnabled: setting.isEnabled }
    editableLocales.forEach(({ code }) => {
      values[getFieldName(code)] = getInitialValue(setting, formatCodeToLocale(code), timezones)
    })
    return values
  })
  const { control, handleSubmit, formState } = useForm<FormValues>({ defaultValues })
  const fieldName = getFieldName(setting.isTranslatable ? currentLocaleCode : displayedLocale.code)
  const helpText = getHelpText(setting, intl.formatMessage)

  // Only the locales whose value changed are sent
  const getTranslationsToSave = (values: FormValues) =>
    editableLocales
      .filter(({ code }) => String(values[getFieldName(code)] ?? '') !== String(defaultValues[getFieldName(code)]))
      .map(({ code }) => ({ locale: code, value: String(values[getFieldName(code)] ?? '') }))

  const onSubmit = async (values: FormValues) => {
    try {
      const { updateGlobalSettings } = await UpdateGlobalSettingsMutation.commit({
        input: {
          settings: [
            { id: setting.id, isEnabled: Boolean(values.isEnabled), translations: getTranslationsToSave(values) },
          ],
        },
      })
      if (!updateGlobalSettings || updateGlobalSettings.errorCode) {
        mutationErrorToast(intl)
        return
      }
      successToast(intl.formatMessage({ id: 'admin.update.successful' }))
      hide()
    } catch {
      mutationErrorToast(intl)
    }
  }

  const renderValueField = () => {
    if (setting.keyname === TIMEZONE_KEYNAME) {
      // The select input is not the element with this id: it is named by the label through aria-labelledby
      return (
        <FieldInput
          type="select"
          name={fieldName}
          id="global-setting-modal-value"
          control={control}
          options={timezones.map(timezone => ({ label: timezone.label, value: timezone.value }))}
          aria-labelledby="global-setting-modal-value-label"
        />
      )
    }
    if (setting.type === TYPE_JS) {
      return <FieldInput type="textarea" name={fieldName} id="global-setting-modal-value" control={control} rows={15} />
    }

    return <FieldInput type="text" name={fieldName} id="global-setting-modal-value" control={control} />
  }

  return (
    <>
      <Modal.Body direction="column">
        <Flex as="form" id={formId} direction="column" onSubmit={handleSubmit(onSubmit)}>
          {setting.isTranslatable && multilangue && (
            <Flex direction="column" gap="xs" mb="md" maxWidth={pxToRem(180)}>
              <Text id="global-setting-modal-locale-label" as="span" fontWeight={CapUIFontWeight.Semibold}>
                {intl.formatMessage({ id: 'global.current-content-language' })}
              </Text>
              <Select
                aria-labelledby="global-setting-modal-locale-label"
                options={availableLocales.map(locale => ({
                  label: intl.formatMessage({ id: locale.traductionKey }),
                  value: locale.code,
                }))}
                value={currentLocaleCode}
                onChange={value => {
                  const locale = availableLocales.find(({ code }) => code === value)
                  if (locale) setCurrentLocaleCode(locale.code)
                }}
              />
            </Flex>
          )}
          {/* The key remounts the field on locale change, so that it shows the value of the new locale */}
          <FormControl name={fieldName} control={control} key={fieldName}>
            <FormLabel
              id="global-setting-modal-value-label"
              htmlFor="global-setting-modal-value"
              label={intl.formatMessage({ id: 'global.value' })}
            />
            {helpText && <FormGuideline>{helpText}</FormGuideline>}
            {renderValueField()}
          </FormControl>
          <FormControl name="isEnabled" control={control}>
            <FormLabel
              htmlFor="global-setting-modal-is-enabled"
              label={intl.formatMessage({ id: 'global.published' })}
            />
            <FieldInput type="switch" name="isEnabled" id="global-setting-modal-is-enabled" control={control} />
          </FormControl>
        </Flex>
      </Modal.Body>
      <Modal.Footer>
        <ButtonGroup>
          <Button id="global-setting-modal-cancel-button" variant="secondary" variantColor="hierarchy" onClick={hide}>
            {intl.formatMessage({ id: 'global.cancel' })}
          </Button>
          <Button id="global-setting-modal-save-button" type="submit" form={formId} isLoading={formState.isSubmitting}>
            {intl.formatMessage({ id: 'global.save' })}
          </Button>
        </ButtonGroup>
      </Modal.Footer>
    </>
  )
}

const GlobalSettingModal: React.FC<Props> = ({ setting, availableLocales, timezones }) => {
  const intl = useIntl()
  const settingName = intl.formatMessage({ id: setting.keyname })

  return (
    <Modal
      ariaLabel={settingName}
      // Scripts are easier to read in a wide field
      size={setting.type === TYPE_JS ? CapUIModalSize.Lg : CapUIModalSize.Md}
      // A click next to the modal must not lose a script being edited
      hideOnClickOutside={false}
      disclosure={
        <ButtonQuickAction
          className="cap-global-settings-list-edit-button"
          icon={CapUIIcon.Pencil}
          size={CapUIIconSize.Md}
          variantColor="primary"
          label={intl.formatMessage({ id: 'admin.settings.edit' }, { name: settingName })}
        />
      }
    >
      {({ hide }) => (
        <>
          <Modal.Header>
            <Modal.Header.Label>{intl.formatMessage({ id: 'admin.label.settings.global' })}</Modal.Header.Label>
            <Heading>{settingName}</Heading>
          </Modal.Header>
          <GlobalSettingForm setting={setting} availableLocales={availableLocales} timezones={timezones} hide={hide} />
        </>
      )}
    </Modal>
  )
}

export default GlobalSettingModal
