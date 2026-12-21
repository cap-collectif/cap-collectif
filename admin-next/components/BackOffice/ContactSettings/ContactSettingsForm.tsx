import { FieldInput, FormControl, UploaderValue } from '@cap-collectif/form'
import {
  Accordion,
  Box,
  Button,
  CapInputSize,
  CapUIAccordionSize,
  CapUIFontSize,
  CapUIFontWeight,
  Flex,
  FormLabel,
  Text,
  UPLOADER_SIZE,
} from '@cap-collectif/ui'
import TextEditor from '@components/BackOffice/Form/TextEditor/TextEditor'
import { yupResolver } from '@hookform/resolvers/yup'
import UpdateContactPageMutation from '@mutations/UpdateContactPageMutation'
import type { ContactSettingsFormQuery, ContactSettingsFormQuery$data } from '@relay/ContactSettingsFormQuery.graphql'
import type { UpdateContactPageInput } from '@relay/UpdateContactPageMutation.graphql'
import useFeatureFlag from '@shared/hooks/useFeatureFlag'
import { isWYSIWYGContentEmpty } from '@shared/utils/isWYSIWYGContentEmpty'
import { pxToRem } from '@shared/utils/pxToRem'
import { mutationErrorToast, successToast } from '@shared/utils/toasts'
import '@shared/utils/yupExtensions'
import { UPLOAD_PATH } from '@utils/config'
import { formatCodeToLocale } from '@utils/locale-helper'
import * as React from 'react'
import { FieldErrors, FormProvider, useForm } from 'react-hook-form'
import { useIntl } from 'react-intl'
import { graphql, useLazyLoadQuery } from 'react-relay'
import * as yup from 'yup'
import ContactFormsList from './ContactFormsList'
import ContactLocaleSelect from './ContactLocaleSelect'
import {
  ConfidentialityTexts,
  getEditableLocales,
  getFirstInvalidLocaleKey,
  getInitialLocaleKey,
  PICTO_FORMAT,
  PICTO_MAX_SIZE,
} from './utils'

export const QUERY = graphql`
  query ContactSettingsFormQuery {
    contactPageTitle: siteParameter(keyname: "contact.title") {
      id
      translations {
        locale
        value
      }
    }
    contactPageDescription: siteParameter(keyname: "contact.content.body") {
      id
      translations {
        locale
        value
      }
    }
    contactPageMetadescription: siteParameter(keyname: "contact.metadescription") {
      id
      translations {
        locale
        value
      }
    }
    contactPagePicto: siteImage(keyname: "contact.picto") {
      id
      media {
        id
        name
        size
        type: contentType
        url(format: "reference")
      }
    }
    availableLocales(includeDisabled: false) {
      code
      isDefault
      traductionKey
    }
    ...ContactFormsList_query
  }
`

type SiteParameter = ContactSettingsFormQuery$data['contactPageTitle']

type PageTranslation = {
  title: string
  description: string
  metadescription: string
}

type FormValues = {
  translations: Record<string, PageTranslation>
  picto: UploaderValue | null
}

const FIELD_MAX_WIDTH = pxToRem(600)

const getTranslationValue = (siteParameter: SiteParameter, localeKey: string): string =>
  siteParameter?.translations?.find(translation => translation?.locale === localeKey)?.value ?? ''

const getMedia = (value: UploaderValue | null) => (Array.isArray(value) ? value[0] : value) ?? null

// The fields of a locale that differ from the last saved values
const getChangedFields = (saved: PageTranslation, current: PageTranslation): Partial<PageTranslation> => {
  const changes: Partial<PageTranslation> = {}
  if (current.title !== saved.title) changes.title = current.title
  if (current.metadescription !== saved.metadescription) changes.metadescription = current.metadescription
  // Rich text editors normalize an empty content to markup like "<p><br></p>"
  if (
    current.description !== saved.description &&
    !(isWYSIWYGContentEmpty(current.description) && isWYSIWYGContentEmpty(saved.description))
  ) {
    changes.description = current.description
  }

  return changes
}

// The saved values once an input has been saved: its locale (the fields not sent are already saved) and its image
const withSavedInput = (saved: FormValues, input: UpdateContactPageInput, values: FormValues): FormValues => ({
  translations: input.locale
    ? { ...saved.translations, [input.locale]: values.translations[input.locale] }
    : saved.translations,
  picto: input.picto !== undefined ? values.picto : saved.picto,
})

type Props = {
  confidentialityTexts: ConfidentialityTexts
}

const ContactSettingsForm: React.FC<Props> = ({ confidentialityTexts }) => {
  const intl = useIntl()
  const multilangue = useFeatureFlag('multilangue')
  const query = useLazyLoadQuery<ContactSettingsFormQuery>(QUERY, {})
  const { contactPageTitle, contactPageDescription, contactPageMetadescription, contactPagePicto, availableLocales } =
    query

  const editableLocales = getEditableLocales(availableLocales, multilangue, intl)
  const defaultLocaleKey = formatCodeToLocale(
    (availableLocales.find(locale => locale.isDefault) ?? availableLocales[0]).code,
  )
  const [currentLocaleKey, setCurrentLocaleKey] = React.useState(() =>
    getInitialLocaleKey(editableLocales, intl.locale),
  )

  const defaultValues: FormValues = {
    translations: Object.fromEntries(
      editableLocales.map(locale => [
        locale.key,
        {
          title: getTranslationValue(contactPageTitle, locale.key),
          description: getTranslationValue(contactPageDescription, locale.key),
          metadescription: getTranslationValue(contactPageMetadescription, locale.key),
        },
      ]),
    ),
    picto: contactPagePicto?.media ?? null,
  }
  // Values saved so far: only the locales and the image that differ from them are sent
  const savedValuesRef = React.useRef<FormValues>(defaultValues)

  // Every locale is loaded in the form: the title is required in each locale that is going to be saved
  const schema = yup.object({
    translations: yup.object(
      Object.fromEntries(
        editableLocales.map(locale => [
          locale.key,
          yup.object({
            title: yup
              .string()
              .test('required-when-saved', intl.formatMessage({ id: 'fill-field' }), function test(value) {
                const saved = savedValuesRef.current.translations[locale.key]
                const hasChanges = Object.keys(getChangedFields(saved, this.parent as PageTranslation)).length > 0

                return !hasChanges || !!value?.trim()
              }),
          }),
        ]),
      ),
    ),
  })

  const form = useForm<FormValues>({ defaultValues, resolver: yupResolver(schema) })
  const { control, formState, getValues, handleSubmit, reset } = form

  const onSubmit = async (values: FormValues) => {
    const saved = savedValuesRef.current
    const inputs: UpdateContactPageInput[] = editableLocales.flatMap(locale => {
      const changes = getChangedFields(saved.translations[locale.key], values.translations[locale.key])

      return Object.keys(changes).length > 0 ? [{ ...changes, locale: locale.key }] : []
    })

    const media = getMedia(values.picto)
    if (media && !media.id) {
      // The upload API rejected the file: never treat it as a removal
      mutationErrorToast(intl)
      return
    }
    const pictoId = media?.id ?? null
    if (pictoId !== (getMedia(saved.picto)?.id ?? null)) {
      // The image is not translated: it is sent with the first locale, or alone
      if (inputs.length > 0) inputs[0].picto = pictoId
      else inputs.push({ picto: pictoId })
    }
    if (inputs.length === 0) return

    try {
      // The mutation saves a single locale at a time
      for (const input of inputs) {
        await UpdateContactPageMutation.commit({ input })
        // Each write is recorded as soon as it succeeds: if a later one fails, a retry compares the
        // values against what is actually saved, including a locale reverted to its previous value
        savedValuesRef.current = withSavedInput(savedValuesRef.current, input, values)
      }
      // The fields stay editable during the request: the saved values become the default values, then the
      // current input is restored against them, so that only the changes made since the submit stay dirty.
      reset(values, { keepValues: true })
      reset(getValues(), { keepDefaultValues: true })
      successToast(intl.formatMessage({ id: 'admin.update.successful' }))
    } catch {
      mutationErrorToast(intl)
    }
  }

  // An error can be in another locale than the displayed one: display the first invalid locale
  const onInvalid = (errors: FieldErrors<FormValues>) => {
    const invalidLocaleKey = getFirstInvalidLocaleKey(editableLocales, errors.translations)
    if (invalidLocaleKey && !errors.translations?.[currentLocaleKey]) setCurrentLocaleKey(invalidLocaleKey)
  }

  const titleName = `translations.${currentLocaleKey}.title` as const
  const descriptionName = `translations.${currentLocaleKey}.description` as const
  const metadescriptionName = `translations.${currentLocaleKey}.metadescription` as const

  return (
    <FormProvider {...form}>
      {/* Not a <form>: the contact form modals have their own form, whose submit event would bubble up here */}
      <Flex direction="row" align="flex-start" gap="lg">
        <Box
          as="section"
          width="70%"
          bg="white"
          p="lg"
          borderRadius={pxToRem(8)}
          aria-labelledby="contact-settings-content"
        >
          <Text
            id="contact-settings-content"
            color="blue.800"
            fontWeight={CapUIFontWeight.Semibold}
            fontSize={CapUIFontSize.BodyLarge}
            mb="md"
          >
            {intl.formatMessage({ id: 'admin.group.content' })}
          </Text>
          {/* The key remounts the fields on locale change, so that they show the values of the new locale */}
          <FormControl name={titleName} key={titleName} control={control} maxWidth={FIELD_MAX_WIDTH}>
            <FormLabel
              htmlFor={`contact-page-title-${currentLocaleKey}`}
              label={intl.formatMessage({ id: 'global.title' })}
            />
            <FieldInput type="text" id={`contact-page-title-${currentLocaleKey}`} name={titleName} control={control} />
          </FormControl>
          {/* Jodit only re-renders its content when `selectedLanguage` changes: the `key` remounts it */}
          <FormControl name={descriptionName} key={descriptionName} control={control}>
            <TextEditor
              label={intl.formatMessage({ id: 'proposal.body' })}
              name={descriptionName}
              noModalAdvancedEditor
              platformLanguage={defaultLocaleKey}
              selectedLanguage={defaultLocaleKey}
            />
          </FormControl>
          <ContactFormsList
            query={query}
            editableLocales={editableLocales}
            currentLocaleKey={currentLocaleKey}
            confidentialityTexts={confidentialityTexts}
          />
          {/* Not disabled while pristine: TextEditor sets its value without marking the form as dirty */}
          <Flex mt="lg">
            <Button
              type="button"
              variant="primary"
              variantColor="primary"
              variantSize="small"
              isLoading={formState.isSubmitting}
              onClick={handleSubmit(onSubmit, onInvalid)}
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
            defaultAccordion={multilangue ? ['multilingual'] : []}
            color="white"
          >
            {multilangue && (
              <Accordion.Item id="multilingual">
                <Accordion.Button>{intl.formatMessage({ id: 'capco.module.multilangue' })}</Accordion.Button>
                <Accordion.Panel>
                  <ContactLocaleSelect
                    id="contact-settings-locale"
                    editableLocales={editableLocales}
                    value={currentLocaleKey}
                    onChange={setCurrentLocaleKey}
                  />
                </Accordion.Panel>
              </Accordion.Item>
            )}
            <Accordion.Item id="advanced">
              <Accordion.Button>{intl.formatMessage({ id: 'global.advanced.text' })}</Accordion.Button>
              <Accordion.Panel>
                <FormControl name={metadescriptionName} key={metadescriptionName} control={control}>
                  <FormLabel
                    htmlFor={`contact-page-metadescription-${currentLocaleKey}`}
                    label={intl.formatMessage({ id: 'global.meta.description' })}
                  />
                  <FieldInput
                    type="textarea"
                    id={`contact-page-metadescription-${currentLocaleKey}`}
                    name={metadescriptionName}
                    control={control}
                    variantSize={CapInputSize.Sm}
                  />
                </FormControl>
                <FormControl name="picto" control={control} mb={0} width="100%">
                  <FormLabel
                    htmlFor="contact-page-picto"
                    label={intl.formatMessage({ id: 'admin.fields.page.cover' })}
                  />
                  <FieldInput
                    id="contact-page-picto"
                    type="uploader"
                    name="picto"
                    control={control}
                    format={PICTO_FORMAT}
                    maxSize={PICTO_MAX_SIZE}
                    size={UPLOADER_SIZE.SM}
                    uploadURI={UPLOAD_PATH}
                    showThumbnail
                    isFullWidth
                  />
                </FormControl>
              </Accordion.Panel>
            </Accordion.Item>
          </Accordion>
        </Box>
      </Flex>
    </FormProvider>
  )
}

export default ContactSettingsForm
