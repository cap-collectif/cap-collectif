import { FieldInput, FormControl } from '@cap-collectif/form'
import {
  Button,
  ButtonGroup,
  ButtonQuickAction,
  CapUIIcon,
  CapUIIconSize,
  CapUIModalSize,
  Flex,
  FormGuideline,
  FormLabel,
  Heading,
  Modal,
} from '@cap-collectif/ui'
import TextEditor from '@components/BackOffice/Form/TextEditor/TextEditor'
import { yupResolver } from '@hookform/resolvers/yup'
import AddContactFormMutation from '@mutations/AddContactFormMutation'
import UpdateContactFormMutation from '@mutations/UpdateContactFormMutation'
import type {
  ContactFormModal_contactForm$data,
  ContactFormModal_contactForm$key,
} from '@relay/ContactFormModal_contactForm.graphql'
import useFeatureFlag from '@shared/hooks/useFeatureFlag'
import { isWYSIWYGContentEmpty } from '@shared/utils/isWYSIWYGContentEmpty'
import { pxToRem } from '@shared/utils/pxToRem'
import { mutationErrorToast, successToast } from '@shared/utils/toasts'
import '@shared/utils/yupExtensions'
import * as React from 'react'
import { FieldErrors, FormProvider, useForm } from 'react-hook-form'
import { useIntl } from 'react-intl'
import { graphql, useFragment } from 'react-relay'
import * as yup from 'yup'
import ContactLocaleSelect from './ContactLocaleSelect'
import {
  CONTACT_FORM_TITLE_MIN_LENGTH,
  ConfidentialityTexts,
  EditableLocale,
  getFirstInvalidLocaleKey,
  isPrefilledText,
} from './utils'

const FRAGMENT = graphql`
  fragment ContactFormModal_contactForm on ContactForm {
    id
    email
    bodyUsingJoditWysiwyg
    confidentialityUsingJoditWysiwyg
    translations {
      locale
      title
      body
      confidentiality
    }
  }
`

type ContactFormTranslationValues = {
  title: string
  body: string
  confidentiality: string
}

type FormValues = {
  email: string
  translations: Record<string, ContactFormTranslationValues>
}

type FormProps = {
  contactForm: ContactFormModal_contactForm$data | null
  editableLocales: ReadonlyArray<EditableLocale>
  initialLocaleKey: string
  confidentialityTexts: ConfidentialityTexts
  hide: () => void
}

const FIELD_MAX_WIDTH = pxToRem(600)

const ContactFormModalForm: React.FC<FormProps> = ({
  contactForm,
  editableLocales,
  initialLocaleKey,
  confidentialityTexts,
  hide,
}) => {
  const intl = useIntl()
  const formId = React.useId()
  const multilangue = useFeatureFlag('multilangue')
  const defaultLocaleKey = editableLocales[0].key
  const [currentLocaleKey, setCurrentLocaleKey] = React.useState(
    editableLocales.find(locale => locale.key === initialLocaleKey)?.key ?? defaultLocaleKey,
  )
  const savedTranslations = new Map(
    (contactForm?.translations ?? []).map(translation => [translation.locale, translation]),
  )

  // Prefilled in the locale of the content, never in the one of the interface: empty when that locale has no text
  const getConfidentialityText = (localeKey: string) => confidentialityTexts[localeKey] ?? ''

  // A saved translation without confidentiality text displays the default text of its locale: it stays without one
  // as long as that text is not replaced
  const keepsEmptyConfidentiality = (localeKey: string, confidentiality: string) => {
    const savedTranslation = savedTranslations.get(localeKey)

    return (
      !!savedTranslation &&
      isWYSIWYGContentEmpty(savedTranslation.confidentiality) &&
      (isWYSIWYGContentEmpty(confidentiality) || isPrefilledText(confidentiality, getConfidentialityText(localeKey)))
    )
  }

  // A locale is saved when it already has a translation, when it is the one the modal opened on, or once one of
  // its fields has a content of its own: a title, a body or a confidentiality text other than the prefilled one
  const isSavedLocale = (localeKey: string, values: ContactFormTranslationValues) =>
    savedTranslations.has(localeKey) ||
    localeKey === initialLocaleKey ||
    values.title.trim() !== '' ||
    !isWYSIWYGContentEmpty(values.body) ||
    (!isWYSIWYGContentEmpty(values.confidentiality) &&
      !isPrefilledText(values.confidentiality, getConfidentialityText(localeKey)))

  const defaultValues: FormValues = {
    email: contactForm?.email ?? '',
    translations: Object.fromEntries(
      editableLocales.map(locale => {
        const translation = savedTranslations.get(locale.key)

        return [
          locale.key,
          {
            title: translation?.title ?? '',
            body: translation?.body ?? '',
            confidentiality: isWYSIWYGContentEmpty(translation?.confidentiality)
              ? getConfidentialityText(locale.key)
              : translation.confidentiality,
          },
        ]
      }),
    ),
  }

  const requiredMessage = intl.formatMessage({ id: 'global.required' })
  const schema = yup.object({
    email: yup
      .string()
      .notBlank(requiredMessage)
      .email(intl.formatMessage({ id: 'global.constraints.email.invalid' })),
    translations: yup.object(
      Object.fromEntries(
        editableLocales.map(locale => [
          locale.key,
          yup.object({
            title: yup.string().test('title', requiredMessage, function test(value) {
              if (!isSavedLocale(locale.key, this.parent as ContactFormTranslationValues)) return true

              return (value ?? '').trim().length >= CONTACT_FORM_TITLE_MIN_LENGTH
            }),
            confidentiality: yup.string().test('confidentiality', requiredMessage, function test(value) {
              if (!isSavedLocale(locale.key, this.parent as ContactFormTranslationValues)) return true
              if (keepsEmptyConfidentiality(locale.key, value ?? '')) return true

              return !isWYSIWYGContentEmpty(value ?? '')
            }),
          }),
        ]),
      ),
    ),
  })

  const form = useForm<FormValues>({ defaultValues, resolver: yupResolver(schema) })
  const { control, formState, handleSubmit } = form

  const onSubmit = async (values: FormValues) => {
    const translations = editableLocales
      .filter(locale => isSavedLocale(locale.key, values.translations[locale.key]))
      .map(locale => {
        const { title, body, confidentiality } = values.translations[locale.key]

        return {
          locale: locale.key,
          title,
          body: isWYSIWYGContentEmpty(body) ? null : body,
          // The saved translations are sent again: an empty confidentiality text is sent as it is saved
          confidentiality: keepsEmptyConfidentiality(locale.key, confidentiality)
            ? savedTranslations.get(locale.key).confidentiality
            : confidentiality,
        }
      })
    const data = {
      email: values.email.trim(),
      translations,
      bodyUsingJoditWysiwyg: contactForm ? contactForm.bodyUsingJoditWysiwyg : true,
      confidentialityUsingJoditWysiwyg: contactForm ? contactForm.confidentialityUsingJoditWysiwyg : true,
    }

    try {
      if (contactForm) {
        await UpdateContactFormMutation.commit({ input: { id: contactForm.id, ...data } })
        successToast(intl.formatMessage({ id: 'admin.update.successful' }))
      } else {
        await AddContactFormMutation.commit({ input: data })
        successToast(intl.formatMessage({ id: 'your-form-has-been-added' }))
      }
      hide()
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
  const bodyName = `translations.${currentLocaleKey}.body` as const
  const confidentialityName = `translations.${currentLocaleKey}.confidentiality` as const

  return (
    <FormProvider {...form}>
      <Modal.Body>
        <Flex as="form" id={formId} direction="column" noValidate onSubmit={handleSubmit(onSubmit, onInvalid)}>
          {multilangue && (
            <Flex direction="column" mb="md" width={pxToRem(180)}>
              <ContactLocaleSelect
                id="contact-form-locale"
                editableLocales={editableLocales}
                value={currentLocaleKey}
                onChange={setCurrentLocaleKey}
              />
            </Flex>
          )}
          {/* The keys remount the fields on locale change, so that they show the values of the new locale */}
          <FormControl name={titleName} key={titleName} control={control} maxWidth={FIELD_MAX_WIDTH}>
            <FormLabel htmlFor="contact-form-title" label={intl.formatMessage({ id: 'title' })} />
            <FieldInput type="text" id="contact-form-title" name={titleName} control={control} />
          </FormControl>
          <FormControl name={bodyName} key={bodyName} control={control}>
            <TextEditor
              label={intl.formatMessage({ id: 'proposal.body' })}
              name={bodyName}
              noModalAdvancedEditor
              platformLanguage={defaultLocaleKey}
              selectedLanguage={defaultLocaleKey}
            />
          </FormControl>
          <FormControl name="email" control={control} maxWidth={FIELD_MAX_WIDTH}>
            <FormLabel htmlFor="contact-form-email" label={intl.formatMessage({ id: 'admin.mail.contact' })} />
            <FormGuideline>{intl.formatMessage({ id: 'global.email.format' })}</FormGuideline>
            <FieldInput type="email" id="contact-form-email" name="email" control={control} />
          </FormControl>
          <FormControl name={confidentialityName} key={confidentialityName} control={control} mb={0}>
            <TextEditor
              label={intl.formatMessage({ id: 'confidentiality-field' })}
              name={confidentialityName}
              noModalAdvancedEditor
              platformLanguage={defaultLocaleKey}
              selectedLanguage={defaultLocaleKey}
              errorId={`${confidentialityName}-error`}
              required
            />
          </FormControl>
        </Flex>
      </Modal.Body>
      <Modal.Footer>
        <ButtonGroup>
          <Button variantSize="medium" variant="secondary" variantColor="hierarchy" onClick={hide}>
            {intl.formatMessage({ id: 'global.cancel' })}
          </Button>
          <Button variantSize="medium" type="submit" form={formId} isLoading={formState.isSubmitting}>
            {intl.formatMessage({ id: 'global.save' })}
          </Button>
        </ButtonGroup>
      </Modal.Footer>
    </FormProvider>
  )
}

type Props = {
  contactForm: ContactFormModal_contactForm$key | null
  // Displayed title of the edited form, which names the edit button
  title?: string
  editableLocales: ReadonlyArray<EditableLocale>
  initialLocaleKey: string
  confidentialityTexts: ConfidentialityTexts
}

const ContactFormModal: React.FC<Props> = ({
  contactForm: contactFormRef,
  title,
  editableLocales,
  initialLocaleKey,
  confidentialityTexts,
}) => {
  const intl = useIntl()
  const contactForm = useFragment(FRAGMENT, contactFormRef)
  const heading = intl.formatMessage({ id: contactForm ? 'modify-form' : 'new-form' })

  return (
    <Modal
      size={CapUIModalSize.Xl}
      ariaLabel={heading}
      // Jodit renders its popups outside of the dialog
      forceModalDialogToFalse
      hideOnClickOutside={false}
      disclosure={
        contactForm ? (
          <ButtonQuickAction
            id={`edit-contact-form-${contactForm.id}`}
            icon={CapUIIcon.Pencil}
            size={CapUIIconSize.Md}
            variantColor="primary"
            label={intl.formatMessage({ id: 'admin.contact-forms.edit' }, { title })}
          />
        ) : (
          <Button id="create-contact-form" variant="secondary" variantColor="primary" variantSize="small">
            {intl.formatMessage({ id: 'create-form' })}
          </Button>
        )
      }
    >
      {({ hide }) => (
        <>
          <Modal.Header>
            <Heading>{heading}</Heading>
          </Modal.Header>
          {/* Rendered in the render prop: the form is unmounted on close and starts from the saved values */}
          <ContactFormModalForm
            contactForm={contactForm}
            editableLocales={editableLocales}
            initialLocaleKey={initialLocaleKey}
            confidentialityTexts={confidentialityTexts}
            hide={hide}
          />
        </>
      )}
    </Modal>
  )
}

export default ContactFormModal
