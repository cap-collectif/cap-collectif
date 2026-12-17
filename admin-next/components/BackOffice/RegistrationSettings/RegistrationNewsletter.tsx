import { FieldInput, FormControl } from '@cap-collectif/form'
import { Box, CapUIFontSize, Flex, Link, Text } from '@cap-collectif/ui'
import { useAppContext } from '@components/BackOffice/AppProvider/App.context'
import * as React from 'react'
import { useFormContext } from 'react-hook-form'
import { useIntl } from 'react-intl'
import type { FormValues } from './utils'

const RegistrationNewsletter: React.FC = () => {
  const intl = useIntl()
  const { viewerSession } = useAppContext()
  const { control } = useFormContext<FormValues>()

  // Content of the « Lettre d'information » accordion
  return (
    <Flex direction="column" gap="sm">
      {/* Only a super admin can switch this consent and the captcha */}
      <FormControl name="features.consent_internal_communication" control={control} mb={0}>
        <FieldInput
          type="switch"
          id="toggle-consent-internal-communication"
          name="features.consent_internal_communication"
          control={control}
          disabled={!viewerSession.isSuperAdmin}
        >
          {intl.formatMessage({ id: 'request-consent-to-receive-information-related-to-the-platform' })}
        </FieldInput>
      </FormControl>
      <Box>
        <FormControl name="features.consent_external_communication" control={control} mb={0}>
          <FieldInput
            type="switch"
            id="toggle-consent-external-communication"
            name="features.consent_external_communication"
            control={control}
            aria-describedby="toggle-consent-external-communication-help"
          >
            {intl.formatMessage({ id: 'registration.enable_consent_external_communication.title' })}
          </FieldInput>
        </FormControl>
        {/* The organization name is set in the global settings */}
        <Text
          id="toggle-consent-external-communication-help"
          color="gray.600"
          fontSize={CapUIFontSize.BodySmall}
          mt="xxs"
        >
          {intl.formatMessage(
            { id: 'registration.enable_consent_external_communication.subtitle' },
            {
              link: (
                <Link key="global-settings" href="/admin-next/global-settings">
                  {intl.formatMessage({ id: 'global.general' })}
                </Link>
              ),
            },
          )}
        </Text>
      </Box>
      <FormControl name="features.captcha" control={control} mb={0}>
        <FieldInput
          type="switch"
          id="toggle-captcha"
          name="features.captcha"
          control={control}
          disabled={!viewerSession.isSuperAdmin}
        >
          {intl.formatMessage({ id: 'i-am-not-a-bot' })}
        </FieldInput>
      </FormControl>
    </Flex>
  )
}

export default RegistrationNewsletter
