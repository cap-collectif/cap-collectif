import { Select } from '@cap-collectif/form'
import { CapUIFontWeight, Flex, Text } from '@cap-collectif/ui'
import { pxToRem } from '@shared/utils/pxToRem'
import * as React from 'react'
import { useIntl } from 'react-intl'
import type { EditableLocale } from './utils'

type Props = {
  id: string
  editableLocales: ReadonlyArray<EditableLocale>
  value: string
  onChange: (localeKey: string) => void
}

// Display state of the form, driven outside react-hook-form: every locale is loaded in the form values
const ContactLocaleSelect: React.FC<Props> = ({ id, editableLocales, value, onChange }) => {
  const intl = useIntl()
  const labelId = `${id}-label`

  return (
    <Flex direction="column" gap="xs" maxWidth={pxToRem(300)}>
      <Text id={labelId} as="span" fontWeight={CapUIFontWeight.Semibold}>
        {intl.formatMessage({ id: 'global.current-content-language' })}
      </Text>
      <Select
        aria-labelledby={labelId}
        options={editableLocales.map(locale => ({ label: locale.label, value: locale.key }))}
        value={value}
        onChange={newValue => {
          if (typeof newValue === 'string' && newValue) onChange(newValue)
        }}
      />
    </Flex>
  )
}

export default ContactLocaleSelect
