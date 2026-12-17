import { FieldInput, FormControl } from '@cap-collectif/form'
import {
  Box,
  Button,
  ButtonQuickAction,
  CapUIFontSize,
  CapUIFontWeight,
  CapUIIcon,
  CapUILineHeight,
  Flex,
  Text,
} from '@cap-collectif/ui'
import * as React from 'react'
import { useFieldArray, useFormContext } from 'react-hook-form'
import { useIntl } from 'react-intl'
import type { FormValues } from './utils'

// Authorized email domains: only edited while the registration is restricted to them
const RegistrationEmailDomains: React.FC = () => {
  const intl = useIntl()
  const {
    control,
    formState: { errors },
  } = useFormContext<FormValues>()
  const { fields, append, remove } = useFieldArray({ control, name: 'domains' })
  // Error of the whole list (no domain), the errors of each domain being displayed under its field. Hidden as soon as
  // a domain is added: the field array does not validate the list again until the next submit.
  const listError = fields.length === 0 ? errors.domains?.message : undefined

  return (
    <Box role="group" aria-labelledby="registration-domain-names" mt="xs">
      <Text id="registration-domain-names" fontWeight={CapUIFontWeight.Semibold} mb="xs">
        {intl.formatMessage({ id: 'admin.registration.domain-names' })}
      </Text>
      {fields.map((field, index) => (
        <Flex key={field.id} className="cap-registration-domain" align="flex-start" gap="xs">
          <FormControl name={`domains.${index}.value`} control={control} mb="xs">
            <FieldInput
              type="text"
              id={`registration-domain-${index}`}
              name={`domains.${index}.value`}
              control={control}
              aria-label={intl.formatMessage({ id: 'domain.name' })}
            />
          </FormControl>
          <ButtonQuickAction
            id={`registration-domain-delete-${index}`}
            className="cap-registration-domain-delete"
            type="button"
            variantColor="danger"
            icon={CapUIIcon.Trash}
            label={intl.formatMessage({ id: 'admin.registration.delete-domain-name' })}
            onClick={() => remove(index)}
          />
        </Flex>
      ))}
      <Button
        id="registration-domain-add"
        variant="secondary"
        variantColor="primary"
        variantSize="small"
        leftIcon={CapUIIcon.Add}
        onClick={() => append({ value: '' })}
        aria-describedby={listError ? 'registration-domains-error' : undefined}
      >
        {intl.formatMessage({ id: 'admin.registration.add-domain-name' })}
      </Button>
      {/* Not a FormErrorMessage: it reads the context of a FormControl, and throws outside of one */}
      {listError && (
        <Text
          id="registration-domains-error"
          color="red.700"
          fontSize={CapUIFontSize.BodySmall}
          lineHeight={CapUILineHeight.S}
          mt="xs"
        >
          {listError}
        </Text>
      )}
    </Box>
  )
}

const RegistrationAuthorization: React.FC = () => {
  const intl = useIntl()
  const { control, watch } = useFormContext<FormValues>()
  const isRestrictedToDomains = watch('features.restrict_registration_via_email_domain')

  return (
    <Flex direction="column" gap="sm">
      <FormControl name="features.registration" control={control} mb={0}>
        <FieldInput type="switch" id="toggle-registration" name="features.registration" control={control}>
          {intl.formatMessage({ id: 'allow-registration' })}
        </FieldInput>
      </FormControl>
      <FormControl name="features.restrict_registration_via_email_domain" control={control} mb={0}>
        <FieldInput
          type="switch"
          id="toggle-restrict-registration-email-domain"
          name="features.restrict_registration_via_email_domain"
          control={control}
        >
          {intl.formatMessage({ id: 'limit-registration-to-some-domains' })}
        </FieldInput>
      </FormControl>
      {isRestrictedToDomains && <RegistrationEmailDomains />}
    </Flex>
  )
}

export default RegistrationAuthorization
