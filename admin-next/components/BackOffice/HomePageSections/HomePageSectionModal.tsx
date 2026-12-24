import { FieldInput, FormControl, Select } from '@cap-collectif/form'
import {
  Button,
  ButtonGroup,
  CapUIFontSize,
  CapUIIconSize,
  CapUIModalSize,
  Flex,
  FormGuideline,
  FormLabel,
  Heading,
  Modal,
  Spinner,
  Text,
} from '@cap-collectif/ui'
import TextEditor from '@components/BackOffice/Form/TextEditor/TextEditor'
import { yupResolver } from '@hookform/resolvers/yup'
import CreateHomePageSectionMutation from '@mutations/CreateHomePageSectionMutation'
import UpdateHomePageSectionMutation from '@mutations/UpdateHomePageSectionMutation'
import type { HomePageSectionModalQuery, TranslationLocale } from '@relay/HomePageSectionModalQuery.graphql'
import type {
  HomePageSectionModal_section$data,
  HomePageSectionModal_section$key,
} from '@relay/HomePageSectionModal_section.graphql'
import useFeatureFlag from '@shared/hooks/useFeatureFlag'
import { isWYSIWYGContentEmpty } from '@shared/utils/isWYSIWYGContentEmpty'
import { pxToRem } from '@shared/utils/pxToRem'
import { mutationErrorToast, successToast } from '@shared/utils/toasts'
import '@shared/utils/yupExtensions'
import * as React from 'react'
import { FieldErrors, FormProvider, useForm } from 'react-hook-form'
import { useIntl } from 'react-intl'
import { graphql, useFragment, useLazyLoadQuery } from 'react-relay'
import * as yup from 'yup'
import { refreshHomePageSectionList } from './HomePageSectionListRefresh'
import { getSectionTranslations } from './translations'
import { FIELDS_BY_TYPE } from './utils'

const FRAGMENT = graphql`
  fragment HomePageSectionModal_section on HomePageSection {
    id
    type
    position
    enabled
    nbObjects
    metricsToDisplayBasics
    metricsToDisplayEvents
    metricsToDisplayProjects
    step {
      id
    }
    translations {
      locale
      title
      teaser
      body
    }
  }
`

// The steps and the counts are only loaded for the section types that need them, when the modal opens
const QUERY = graphql`
  query HomePageSectionModalQuery($withSteps: Boolean!, $withMetrics: Boolean!) {
    availableLocales(includeDisabled: false) {
      code
      isDefault
      traductionKey
    }
    homePageSectionCollectSteps @include(if: $withSteps) {
      id
      title
      project {
        title
      }
    }
    votes(first: 0, onlyAccounted: false) @include(if: $withMetrics) {
      totalCount
    }
    events(first: 0) @include(if: $withMetrics) {
      totalCount
    }
  }
`

// Length of the section_translation.title column
const TITLE_MAX_LENGTH = 100

// Translated fields are stored under `${locale}-${field}` keys, e.g. "FR_FR-title"
type FormValues = Record<string, unknown>

// Translated fields are named `${locale}-${field}`, e.g. "FR_FR-title"
const getFieldLocale = (fieldName: string): string | null => fieldName.match(/^([A-Z]{2}_[A-Z]{2})-/)?.[1] ?? null

const isBlank = (value: unknown): boolean => String(value ?? '').trim() === ''

type FormProps = {
  section: HomePageSectionModal_section$data | null
  onClose: () => void
  search: string
}

const HomePageSectionForm = ({ section, onClose, search }: FormProps): JSX.Element => {
  const intl = useIntl()
  const formId = React.useId()
  const multilangue = useFeatureFlag('multilangue')
  // A new section is a custom one
  const type = section?.type ?? 'custom'
  const fields = FIELDS_BY_TYPE[type]
  const isProposals = type === 'proposals'
  const isMetrics = type === 'metrics'
  const data = useLazyLoadQuery<HomePageSectionModalQuery>(QUERY, { withSteps: isProposals, withMetrics: isMetrics })
  const availableLocales = data.availableLocales
  const defaultLocale = availableLocales.find(locale => locale.isDefault) ?? availableLocales[0]
  const [currentLocale, setCurrentLocale] = React.useState<TranslationLocale>(defaultLocale.code)
  // The votes are only mentioned, and the events offered, when the platform has some
  const hasVotes = (data.votes?.totalCount ?? 0) > 0
  const hasEvents = (data.events?.totalCount ?? 0) > 0
  const requiredMessage = intl.formatMessage({ id: 'global.required' })

  const [defaultValues] = React.useState<FormValues>(() => {
    const values: FormValues = {
      position: section?.position ?? '',
      enabled: section?.enabled ?? false,
      nbObjects: section?.nbObjects ?? '',
      step: section?.step?.id ?? null,
      metricsToDisplayBasics: section?.metricsToDisplayBasics ?? false,
      metricsToDisplayEvents: section?.metricsToDisplayEvents ?? false,
      metricsToDisplayProjects: section?.metricsToDisplayProjects ?? false,
    }
    // One field per locale, all loaded at mount, so switching language only changes which field is displayed
    availableLocales.forEach(({ code }) => {
      const translation = section?.translations.find(({ locale }) => locale === code)
      values[`${code}-title`] = translation?.title ?? ''
      values[`${code}-teaser`] = translation?.teaser ?? ''
      values[`${code}-body`] = translation?.body ?? ''
    })

    return values
  })

  const schema = React.useMemo(() => {
    const maxLengthMessage = intl.formatMessage({ id: 'characters-maximum' }, { quantity: TITLE_MAX_LENGTH })
    const localeFields: Record<string, yup.AnySchema> = {}
    availableLocales.forEach(({ code }) => {
      const title = yup.string().max(TITLE_MAX_LENGTH, maxLengthMessage)
      // Outside the default locale, the title is only required once another field of that locale is filled
      localeFields[`${code}-title`] =
        code === defaultLocale.code
          ? title.notBlank(requiredMessage)
          : title.test(
              'required-with-content',
              requiredMessage,
              (value, { parent }) =>
                !isBlank(value) ||
                ((!fields.teaser || isBlank(parent[`${code}-teaser`])) &&
                  (!fields.body || isWYSIWYGContentEmpty(String(parent[`${code}-body`] ?? '')))),
            )
    })

    return yup.object().shape({
      ...localeFields,
      position: yup.number().typeError(requiredMessage).required(requiredMessage),
      nbObjects: yup
        .number()
        .transform((value, originalValue) => (originalValue === '' || originalValue === null ? null : value))
        .nullable()
        .typeError(requiredMessage),
      step: isProposals ? yup.string().nullable().required(requiredMessage) : yup.mixed().nullable(),
    })
  }, [availableLocales, defaultLocale.code, fields, intl, isProposals, requiredMessage])

  const methods = useForm<FormValues>({ defaultValues, resolver: yupResolver(schema) })
  const {
    control,
    handleSubmit,
    formState: { isSubmitting },
  } = methods

  const titleField = `${currentLocale}-title`
  const teaserField = `${currentLocale}-teaser`
  const bodyField = `${currentLocale}-body`

  // Errors of a hidden locale would otherwise block the submission silently: show them by switching to their locale
  const onInvalid = (errors: FieldErrors<FormValues>) => {
    const invalidLocales = Object.keys(errors).map(getFieldLocale)
    const hiddenLocale = invalidLocales.find(locale => locale !== null && locale !== currentLocale)
    if (hiddenLocale && !invalidLocales.includes(currentLocale)) setCurrentLocale(hiddenLocale as TranslationLocale)
  }

  const onSubmit = async (values: FormValues) => {
    const common = {
      translations: getSectionTranslations(availableLocales, fields, values, section ? defaultValues : undefined),
      position: Number(values.position),
      enabled: Boolean(values.enabled),
    }

    try {
      if (!section) {
        const response = await CreateHomePageSectionMutation.commit({ input: common })
        if (response.createHomePageSection?.errorCode) return mutationErrorToast(intl)
        successToast(intl.formatMessage({ id: 'your-section-has-been-registered' }))
      } else {
        const response = await UpdateHomePageSectionMutation.commit({
          input: {
            ...common,
            id: section.id,
            ...(fields.nbObjects ? { nbObjects: values.nbObjects === null ? null : Number(values.nbObjects) } : {}),
            ...(isProposals ? { step: String(values.step) } : {}),
            ...(isMetrics
              ? {
                  metricsToDisplayBasics: Boolean(values.metricsToDisplayBasics),
                  metricsToDisplayProjects: Boolean(values.metricsToDisplayProjects),
                  // Not offered without events, the stored value is then kept
                  ...(hasEvents ? { metricsToDisplayEvents: Boolean(values.metricsToDisplayEvents) } : {}),
                }
              : {}),
          },
        })
        if (response.updateHomePageSection?.errorCode) return mutationErrorToast(intl)
        successToast(intl.formatMessage({ id: 'admin.update.successful' }))
      }
    } catch {
      return mutationErrorToast(intl)
    }
    onClose()
    // The list is sorted by position, which the section may have changed. Outside the try: a failed refresh must
    // not report the save, which succeeded, as an error
    await refreshHomePageSectionList(search)
  }

  const optionalLabel = (
    <Text fontSize={CapUIFontSize.BodySmall} color="gray.600">
      {intl.formatMessage({ id: 'global.optional' })}
    </Text>
  )

  return (
    <FormProvider {...methods}>
      <Modal.Body>
        <Flex as="form" id={formId} direction="column" noValidate onSubmit={handleSubmit(onSubmit, onInvalid)}>
          {multilangue && availableLocales.length > 1 ? (
            <Flex id="home-page-section-modal-locale" direction="column" spacing="xxs" mb="md" width={pxToRem(180)}>
              <FormLabel label={intl.formatMessage({ id: 'global.current-content-language' })} />
              {/* Display state of the modal, not a submitted value: driven by hand, outside react-hook-form */}
              <Select
                options={availableLocales.map(locale => ({
                  value: locale.code,
                  label: intl.formatMessage({ id: locale.traductionKey }),
                }))}
                value={currentLocale}
                onChange={value => {
                  const locale = availableLocales.find(({ code }) => code === value)
                  if (locale) setCurrentLocale(locale.code)
                }}
              />
            </Flex>
          ) : null}

          <FormControl
            name={titleField}
            control={control}
            key={titleField}
            isRequired={currentLocale === defaultLocale.code}
          >
            <FormLabel htmlFor={titleField} label={intl.formatMessage({ id: 'admin.fields.section.title' })} />
            <FormGuideline>{intl.formatMessage({ id: 'be-concise-1-or-2-words' })}</FormGuideline>
            <FieldInput type="text" id={titleField} name={titleField} control={control} />
          </FormControl>

          {fields.teaser ? (
            <FormControl name={teaserField} control={control} key={teaserField}>
              <FormLabel htmlFor={teaserField} label={intl.formatMessage({ id: 'admin.fields.section.teaser' })}>
                {optionalLabel}
              </FormLabel>
              <FormGuideline>{intl.formatMessage({ id: 'support-your-title' })}</FormGuideline>
              <FieldInput type="text" id={teaserField} name={teaserField} control={control} />
            </FormControl>
          ) : null}

          {fields.body ? (
            // The key remounts the editor on locale change: Jodit only re-renders on selectedLanguage change
            <FormControl name={bodyField} control={control} key={bodyField}>
              <TextEditor
                label={intl.formatMessage({ id: 'admin.fields.section.body' })}
                name={bodyField}
                id={bodyField}
                noModalAdvancedEditor
                platformLanguage={defaultLocale.code}
                selectedLanguage={defaultLocale.code}
              />
            </FormControl>
          ) : null}

          {fields.nbObjects ? (
            <FormControl name="nbObjects" control={control}>
              <FormLabel htmlFor="nbObjects" label={intl.formatMessage({ id: 'admin.fields.section.nb_objects' })}>
                {optionalLabel}
              </FormLabel>
              <FieldInput type="number" id="nbObjects" name="nbObjects" control={control} />
            </FormControl>
          ) : null}

          {isProposals ? (
            <FormControl name="step" control={control} isRequired>
              <FormLabel htmlFor="step" label={intl.formatMessage({ id: 'admin.fields.section.collect_step' })} />
              <FieldInput
                type="select"
                id="step"
                name="step"
                control={control}
                // "Project - Step", as AbstractStep::__toString
                options={(data.homePageSectionCollectSteps ?? []).map(step => ({
                  value: step.id,
                  label: step.project ? `${step.project.title} - ${step.title}` : step.title,
                }))}
              />
            </FormControl>
          ) : null}

          {isMetrics ? (
            <Flex as="fieldset" direction="column" mb="md">
              <Text as="legend" mb="xs">
                {intl.formatMessage({ id: 'admin.label.section.display.metrics' })}
              </Text>
              <FormControl name="metricsToDisplayBasics" control={control} mb="xs">
                <FieldInput type="checkbox" id="metricsToDisplayBasics" name="metricsToDisplayBasics" control={control}>
                  {intl.formatMessage({
                    id: hasVotes ? 'admin.fields.section.basicsMetrics' : 'admin.fields.section.basicsMetricsNoVotes',
                  })}
                </FieldInput>
              </FormControl>
              <FormControl name="metricsToDisplayProjects" control={control} mb="xs">
                <FieldInput
                  type="checkbox"
                  id="metricsToDisplayProjects"
                  name="metricsToDisplayProjects"
                  control={control}
                >
                  {intl.formatMessage({ id: 'admin.fields.section.projectsMetrics' })}
                </FieldInput>
              </FormControl>
              {hasEvents ? (
                <FormControl name="metricsToDisplayEvents" control={control} mb="xs">
                  <FieldInput
                    type="checkbox"
                    id="metricsToDisplayEvents"
                    name="metricsToDisplayEvents"
                    control={control}
                  >
                    {intl.formatMessage({ id: 'admin.fields.section.eventsMetrics' })}
                  </FieldInput>
                </FormControl>
              ) : null}
            </Flex>
          ) : null}

          <FormControl name="position" control={control} isRequired>
            <FormLabel htmlFor="position" label={intl.formatMessage({ id: 'admin.fields.section.position' })} />
            <FieldInput type="number" id="position" name="position" control={control} />
          </FormControl>

          <FormControl name="enabled" control={control}>
            <FormLabel htmlFor="enabled" label={intl.formatMessage({ id: 'admin.fields.section.enabled' })} />
            <FieldInput type="switch" id="enabled" name="enabled" control={control} />
          </FormControl>
        </Flex>
      </Modal.Body>
      <Modal.Footer>
        <ButtonGroup>
          <Button variant="secondary" variantColor="hierarchy" variantSize="big" onClick={onClose}>
            {intl.formatMessage({ id: 'global.cancel' })}
          </Button>
          <Button type="submit" form={formId} variantSize="big" isLoading={isSubmitting}>
            {intl.formatMessage({ id: 'global.save' })}
          </Button>
        </ButtonGroup>
      </Modal.Footer>
    </FormProvider>
  )
}

type Props = {
  // Absent to create a section
  section?: HomePageSectionModal_section$key | null
  show: boolean
  onClose: () => void
  // Search of the list, which is reloaded after the save
  search: string
}

const HomePageSectionModal = ({ section: sectionRef, show, onClose, search }: Props): JSX.Element => {
  const intl = useIntl()
  const section = useFragment(FRAGMENT, sectionRef ?? null)
  const title = intl.formatMessage({ id: section ? 'modify-section' : 'create-section' })

  return (
    <Modal
      show={show}
      onClose={onClose}
      ariaLabel={title}
      size={CapUIModalSize.Lg}
      // The rich text editor renders its popups outside of the dialog
      hideOnClickOutside={false}
      forceModalDialogToFalse
    >
      <Modal.Header>
        <Heading>{title}</Heading>
      </Modal.Header>
      {/* Mounted on opening only, so that the form starts again from the saved values */}
      {show ? (
        <React.Suspense
          fallback={
            <Modal.Body>
              <Flex justify="center">
                <Spinner size={CapUIIconSize.Xl} />
              </Flex>
            </Modal.Body>
          }
        >
          <HomePageSectionForm section={section} onClose={onClose} search={search} />
        </React.Suspense>
      ) : null}
    </Modal>
  )
}

export default HomePageSectionModal
