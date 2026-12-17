import {
  Accordion,
  Box,
  Button,
  CapUIAccordionColor,
  CapUIAccordionSize,
  CapUIFontWeight,
  Flex,
} from '@cap-collectif/ui'
import { useAppContext } from '@components/BackOffice/AppProvider/App.context'
import ContactLocaleSelect from '@components/BackOffice/ContactSettings/ContactLocaleSelect'
import { getEditableLocales, getInitialLocaleKey } from '@components/BackOffice/ContactSettings/utils'
import { yupResolver } from '@hookform/resolvers/yup'
import type { RegistrationSettingsFormQuery } from '@relay/RegistrationSettingsFormQuery.graphql'
import { useAllFeatureFlags } from '@shared/hooks/useFeatureFlag'
import { pxToRem } from '@shared/utils/pxToRem'
import { mutationErrorToast, successToast } from '@shared/utils/toasts'
import { formatCodeToLocale } from '@utils/locale-helper'
import * as React from 'react'
import { FormProvider, useForm } from 'react-hook-form'
import { useIntl } from 'react-intl'
import { graphql, useLazyLoadQuery } from 'react-relay'
import RegistrationAuthorization from './RegistrationAuthorization'
import RegistrationCollectedData from './RegistrationCollectedData'
import RegistrationCommunication from './RegistrationCommunication'
import RegistrationNewsletter from './RegistrationNewsletter'
import { getQuestionnaire, submitRegistrationSettings } from './saveRegistrationSettings'
import { FormValues, getRegistrationSettingsSchema, REGISTRATION_FEATURES } from './utils'

export const QUERY = graphql`
  query RegistrationSettingsFormQuery {
    registrationForm {
      id
      topTextDisplayed
      bottomTextDisplayed
      topTextUsingJoditWysiwyg
      bottomTextUsingJoditWysiwyg
      translations {
        locale
        topText
        bottomText
      }
      domains {
        id
        value
      }
      questions {
        id
        ...responsesHelper_adminQuestion @relay(mask: false)
      }
    }
    availableLocales(includeDisabled: false) {
      code
      isDefault
      traductionKey
    }
  }
`

const RegistrationSettingsForm: React.FC = () => {
  const intl = useIntl()
  const { viewerSession } = useAppContext()
  const featureFlags = useAllFeatureFlags()
  const { registrationForm, availableLocales } = useLazyLoadQuery<RegistrationSettingsFormQuery>(QUERY, {})

  const editableLocales = getEditableLocales(availableLocales, featureFlags.multilangue, intl)
  const localeKeys = editableLocales.map(locale => locale.key)
  const defaultLocaleKey = formatCodeToLocale(
    (availableLocales.find(locale => locale.isDefault) ?? availableLocales[0]).code,
  )
  const [currentLocaleKey, setCurrentLocaleKey] = React.useState(() =>
    getInitialLocaleKey(editableLocales, intl.locale),
  )

  // Computed once: the form keeps its own values afterwards
  const [defaultValues] = React.useState<FormValues>(() => ({
    features: Object.fromEntries(
      REGISTRATION_FEATURES.map(feature => [feature, featureFlags[feature]]),
    ) as FormValues['features'],
    domains: (registrationForm?.domains ?? []).map(({ value }) => ({ value })),
    communication: {
      topTextDisplayed: registrationForm?.topTextDisplayed ?? false,
      bottomTextDisplayed: registrationForm?.bottomTextDisplayed ?? false,
      translations: Object.fromEntries(
        localeKeys.map(localeKey => {
          const translation = registrationForm?.translations.find(({ locale }) => locale === localeKey)

          return [localeKey, { topText: translation?.topText ?? '', bottomText: translation?.bottomText ?? '' }]
        }),
      ),
    },
    registrationForm: { questionnaire: getQuestionnaire(registrationForm?.questions ?? []) },
  }))
  // Values saved so far: only the parts of the form that differ from them are sent
  const savedValuesRef = React.useRef<FormValues>(defaultValues)

  const form = useForm<FormValues>({ defaultValues, resolver: yupResolver(getRegistrationSettingsSchema(intl)) })
  const { formState, handleSubmit } = form

  // The registration form always exists: it is created with the platform
  if (!registrationForm) return null

  const onSubmit = async (values: FormValues) => {
    try {
      await submitRegistrationSettings(form, savedValuesRef, values, {
        localeKeys,
        canEditQuestions: viewerSession.isSuperAdmin,
        topTextUsingJoditWysiwyg: registrationForm.topTextUsingJoditWysiwyg,
        bottomTextUsingJoditWysiwyg: registrationForm.bottomTextUsingJoditWysiwyg,
      })
      successToast(intl.formatMessage({ id: 'admin.update.successful' }))
    } catch {
      mutationErrorToast(intl)
    }
  }

  return (
    <FormProvider {...form}>
      {/* Not a <form>: the question modal has its own fields, whose submit event would bubble up here */}
      <Flex direction="row" align="flex-start" gap="lg">
        <Box width="70%" bg="white" p="lg" borderRadius={pxToRem(8)}>
          <RegistrationCommunication currentLocaleKey={currentLocaleKey} defaultLocaleKey={defaultLocaleKey} />
          <Accordion
            color={CapUIAccordionColor.white}
            defaultAccordion={['registration-settings-collected-data', 'registration-settings-newsletter']}
            allowMultiple
            sx={{ summary: { pl: 0 } }}
            spacing="md"
          >
            <Accordion.Item id="registration-settings-collected-data">
              <Accordion.Button>{intl.formatMessage({ id: 'received-data' })}</Accordion.Button>
              <Accordion.Panel>
                <RegistrationCollectedData />
              </Accordion.Panel>
            </Accordion.Item>
            <Accordion.Item id="registration-settings-newsletter">
              <Accordion.Button>{intl.formatMessage({ id: 'capco.module.newsletter' })}</Accordion.Button>
              <Accordion.Panel>
                <RegistrationNewsletter />
              </Accordion.Panel>
            </Accordion.Item>
          </Accordion>
          {/* Not disabled while pristine: TextEditor sets its value without marking the form as dirty */}
          <Flex mt="lg">
            <Button
              id="registration-settings-save"
              type="button"
              variant="primary"
              variantColor="primary"
              variantSize="small"
              isLoading={formState.isSubmitting}
              onClick={handleSubmit(onSubmit)}
            >
              {intl.formatMessage({ id: 'global.save' })}
            </Button>
          </Flex>
        </Box>
        <Box width="30%">
          <Accordion
            allowMultiple
            size={CapUIAccordionSize.md}
            sx={{ '.cap-accordion__button p': { fontWeight: CapUIFontWeight.Semibold } }}
            defaultAccordion={featureFlags.multilangue ? ['multilingual', 'authorization'] : ['authorization']}
            color="white"
          >
            {featureFlags.multilangue && (
              <Accordion.Item id="multilingual">
                <Accordion.Button>{intl.formatMessage({ id: 'capco.module.multilangue' })}</Accordion.Button>
                <Accordion.Panel>
                  <ContactLocaleSelect
                    id="registration-settings-locale"
                    editableLocales={editableLocales}
                    value={currentLocaleKey}
                    onChange={setCurrentLocaleKey}
                  />
                </Accordion.Panel>
              </Accordion.Item>
            )}
            <Accordion.Item id="authorization">
              <Accordion.Button>{intl.formatMessage({ id: 'allow' })}</Accordion.Button>
              <Accordion.Panel>
                <RegistrationAuthorization />
              </Accordion.Panel>
            </Accordion.Item>
          </Accordion>
        </Box>
      </Flex>
    </FormProvider>
  )
}

export default RegistrationSettingsForm
