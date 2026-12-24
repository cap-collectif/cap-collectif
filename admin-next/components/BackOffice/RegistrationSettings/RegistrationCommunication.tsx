import { FieldInput, FormControl } from '@cap-collectif/form'
import { Box } from '@cap-collectif/ui'
import { Section } from '@ui/Section'
import TextEditor from '@components/BackOffice/Form/TextEditor/TextEditor'
import * as React from 'react'
import { useFormContext } from 'react-hook-form'
import { useIntl } from 'react-intl'
import type { FormValues } from './utils'

type Props = {
  currentLocaleKey: string
  defaultLocaleKey: string
}

type MessageProps = Props & {
  // Translated text of the message: `topText` above the registration form, `bottomText` below it
  field: 'topText' | 'bottomText'
  checkboxId: string
  labelKey: string
}

// Checkbox displaying the message, then its editor in the current locale
const RegistrationCommunicationMessage: React.FC<MessageProps> = ({
  field,
  checkboxId,
  labelKey,
  currentLocaleKey,
  defaultLocaleKey,
}) => {
  const intl = useIntl()
  const { control, watch } = useFormContext<FormValues>()
  const displayedName = `communication.${field}Displayed` as const
  const textName = `communication.translations.${currentLocaleKey}.${field}` as const
  const isDisplayed = watch(displayedName)

  return (
    <>
      <FormControl name={displayedName} control={control} mb="sm">
        <FieldInput type="checkbox" id={checkboxId} name={displayedName} control={control}>
          {intl.formatMessage({ id: labelKey })}
        </FieldInput>
      </FormControl>
      {/* The key remounts the editor on locale change: Jodit only re-renders when `selectedLanguage` changes */}
      {isDisplayed && (
        <FormControl name={textName} key={textName} control={control}>
          <TextEditor
            label={intl.formatMessage({ id: 'global.custom-message' })}
            name={textName}
            noModalAdvancedEditor
            platformLanguage={defaultLocaleKey}
            selectedLanguage={defaultLocaleKey}
          />
        </FormControl>
      )}
    </>
  )
}

// Messages displayed above and below the public registration form, in the locale chosen in the side panel
const RegistrationCommunication: React.FC<Props> = ({ currentLocaleKey, defaultLocaleKey }) => {
  const intl = useIntl()

  return (
    <Box as="section" aria-labelledby="registration-settings-communication">
      <Section.Title id="registration-settings-communication" mb="md">
        {intl.formatMessage({ id: 'communication' })}
      </Section.Title>
      <RegistrationCommunicationMessage
        field="topText"
        checkboxId="display-message-above-form"
        labelKey="registration.admin.topText"
        currentLocaleKey={currentLocaleKey}
        defaultLocaleKey={defaultLocaleKey}
      />
      <RegistrationCommunicationMessage
        field="bottomText"
        checkboxId="display-message-below-form"
        labelKey="registration.admin.bottomText"
        currentLocaleKey={currentLocaleKey}
        defaultLocaleKey={defaultLocaleKey}
      />
    </Box>
  )
}

export default RegistrationCommunication
