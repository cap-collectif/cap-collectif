import { FieldInput, FormControl } from '@cap-collectif/form'
import {
  Button,
  CapUIFontSize,
  CapUIFontWeight,
  CapUIIcon,
  CapUIIconSize,
  Flex,
  FormLabel,
  Heading,
  Icon,
  Link,
  Text,
} from '@cap-collectif/ui'
import { yupResolver } from '@hookform/resolvers/yup'
import { BreadCrumbItemType } from '@components/BackOffice/BreadCrumb/BreadCrumbItem'
import { useNavBarContext } from '@components/BackOffice/NavBar/NavBar.context'
import { ProjectsSectionFormQuery } from '@relay/ProjectsSectionFormQuery.graphql'
import { dangerToast, mutationErrorToast, successToast } from '@shared/utils/toasts'
import * as React from 'react'
import { FieldErrors, FormProvider, useForm } from 'react-hook-form'
import { useIntl } from 'react-intl'
import { graphql, GraphQLTaggedNode, useLazyLoadQuery } from 'react-relay'
import ProjectsSectionCustom from './ProjectsSectionCustom'
import ProjectsSectionFormSide from './ProjectsSectionFormSide'
import ProjectsSectionMostRecent from './ProjectsSectionMostRecent'
import { submitProjectsSection } from './saveProjectsSection'
import { getProjectsSectionSchema } from './schema'
import {
  DisplayMode,
  isMostRecent,
  NUMBER_INPUT_WIDTH,
  PROJECTS_SECTION_URL,
  ProjectsSectionFormValues,
  toSectionProjects,
} from './utils'

export const QUERY: GraphQLTaggedNode = graphql`
  query ProjectsSectionFormQuery {
    homePageProjectsSectionConfiguration {
      id
      position
      displayMode
      nbObjects
      enabled
      translations {
        locale
        title
        teaser
      }
      projects {
        edges {
          node {
            ...ProjectsSectionProjectCard_project @relay(mask: false)
          }
        }
      }
    }
    availableLocales(includeDisabled: false) {
      code
      isDefault
      traductionKey
    }
    allProjects: projects(onlyPublic: true) {
      edges {
        node {
          ...ProjectsSectionProjectCard_project @relay(mask: false)
        }
      }
    }
  }
`

const SECTION_LIST_URL = '/admin-next/sections'

// Translated fields are named `${locale}-${field}`, e.g. "FR_FR-title"
const getFieldLocale = (fieldName: string): string | null => fieldName.match(/^([A-Z]{2}_[A-Z]{2})-/)?.[1] ?? null

const ProjectsSectionForm: React.FC = () => {
  const intl = useIntl()
  const { setBreadCrumbItems } = useNavBarContext()
  const {
    homePageProjectsSectionConfiguration: section,
    availableLocales,
    allProjects,
  } = useLazyLoadQuery<ProjectsSectionFormQuery>(QUERY, {})
  const defaultLocale = availableLocales.find(locale => locale.isDefault) ?? availableLocales[0]
  const [currentLocale, setCurrentLocale] = React.useState<string>(defaultLocale.code)

  const availableProjects = React.useMemo(() => toSectionProjects(allProjects), [allProjects])

  const [defaultValues] = React.useState<ProjectsSectionFormValues>(() => {
    const values: ProjectsSectionFormValues = {
      position: section.position,
      displayMode: { labels: [section.displayMode as DisplayMode] },
      nbObjects: section.nbObjects,
      enabled: section.enabled,
      projects: toSectionProjects(section.projects),
    }
    // One field per locale, all loaded at mount, so switching language only changes which field is displayed
    availableLocales.forEach(({ code }) => {
      const translation = section.translations.find(({ locale }) => locale === code)
      values[`${code}-title`] = translation?.title ?? ''
      values[`${code}-teaser`] = translation?.teaser ?? ''
    })

    return values
  })
  // Values of the last save: only the locales changed since are sent
  const savedValuesRef = React.useRef<ProjectsSectionFormValues>(defaultValues)

  const schema = React.useMemo(
    () => getProjectsSectionSchema(intl, availableLocales, defaultLocale.code, savedValuesRef),
    [availableLocales, defaultLocale.code, intl],
  )

  const methods = useForm<ProjectsSectionFormValues>({ defaultValues, resolver: yupResolver(schema) })
  const {
    control,
    handleSubmit,
    watch,
    formState: { isSubmitting, isDirty },
  } = methods
  const displayMode = watch('displayMode')
  const title = watch(`${defaultLocale.code}-title`)
  const titleField = `${currentLocale}-title`
  const teaserField = `${currentLocale}-teaser`

  React.useEffect(() => {
    setBreadCrumbItems([
      {
        title: `${intl.formatMessage({ id: 'admin.group.pages' })} > ${intl.formatMessage({
          id: 'admin.label.section',
        })}`,
        href: SECTION_LIST_URL,
      },
      {
        title: title?.trim() || intl.formatMessage({ id: 'global.participative.project' }),
        href: PROJECTS_SECTION_URL,
      },
    ] as BreadCrumbItemType[])
    return () => setBreadCrumbItems([])
  }, [intl, setBreadCrumbItems, title])

  // Errors of a hidden locale would otherwise block the submission silently: show them by switching to their locale
  const onInvalid = (errors: FieldErrors<ProjectsSectionFormValues>) => {
    const invalidLocales = Object.keys(errors).map(getFieldLocale)
    const hiddenLocale = invalidLocales.find(locale => locale !== null && locale !== currentLocale)
    if (hiddenLocale && !invalidLocales.includes(currentLocale)) setCurrentLocale(hiddenLocale)
  }

  const onSubmit = async (values: ProjectsSectionFormValues) => {
    try {
      const errorCode = await submitProjectsSection(methods, savedValuesRef, values, availableLocales)
      if (errorCode === 'TOO_MANY_PROJECTS') {
        dangerToast(intl.formatMessage({ id: 'section.admin.form.error.projects.number' }))
        return
      }
      if (errorCode) {
        mutationErrorToast(intl)
        return
      }

      successToast(intl.formatMessage({ id: 'admin.update.successful' }))
    } catch {
      mutationErrorToast(intl)
    }
  }

  const optionalLabel = (
    <Text fontSize={CapUIFontSize.BodySmall} color="gray.600">
      {intl.formatMessage({ id: 'global.optional' })}
    </Text>
  )

  return (
    <FormProvider {...methods}>
      <Flex
        as="form"
        id="projects-section-form"
        noValidate
        onSubmit={handleSubmit(onSubmit, onInvalid)}
        direction="row"
        align="flex-start"
        width="100%"
        spacing="lg"
      >
        <Flex direction="column" width="70%" p="lg" bg="white" borderRadius="accordion">
          <Flex
            as="section"
            id="projects-section-general"
            direction="column"
            aria-labelledby="projects-section-general-title"
          >
            <Heading
              id="projects-section-general-title"
              as="h2"
              fontSize={CapUIFontSize.Headline}
              color="blue.900"
              mb="lg"
            >
              {intl.formatMessage({ id: 'global.general' })}
            </Heading>
            {/* The key remounts the field on locale change */}
            <FormControl
              name={titleField}
              key={titleField}
              control={control}
              isRequired={currentLocale === defaultLocale.code}
            >
              <FormLabel htmlFor={titleField} label={intl.formatMessage({ id: 'global.title' })} />
              <FieldInput
                type="text"
                id={titleField}
                name={titleField}
                control={control}
                placeholder={intl.formatMessage({ id: 'global.participative.project' })}
              />
            </FormControl>
            <FormControl name={teaserField} key={teaserField} control={control}>
              <FormLabel htmlFor={teaserField} label={intl.formatMessage({ id: 'admin.fields.project.teaser' })}>
                {optionalLabel}
              </FormLabel>
              <FieldInput
                type="textarea"
                id={teaserField}
                name={teaserField}
                control={control}
                placeholder={intl.formatMessage({ id: 'section-admin-teaser-placeholder' })}
              />
            </FormControl>
            <FormControl name="position" control={control}>
              <FormLabel htmlFor="position" label={intl.formatMessage({ id: 'section-admin-display-order' })} />
              <FieldInput type="number" id="position" name="position" control={control} width={NUMBER_INPUT_WIDTH} />
            </FormControl>
          </Flex>

          <Flex
            as="section"
            id="projects-section-display-settings"
            direction="column"
            mt="lg"
            aria-labelledby="projects-section-display-settings-title"
          >
            <Flex justify="space-between" align="center" mb="lg">
              <Heading
                id="projects-section-display-settings-title"
                as="h2"
                fontSize={CapUIFontSize.Headline}
                color="blue.900"
              >
                {intl.formatMessage({ id: 'section-admin-display-settings' })}
              </Heading>
              <Flex id="projects-section-preview-link" align="center" gap="xxs" color="blue.600">
                <Icon name={CapUIIcon.Preview} size={CapUIIconSize.Sm} />
                <Link href="/" target="_blank" fontWeight={CapUIFontWeight.Semibold}>
                  {intl.formatMessage({ id: 'global.preview' })}
                </Link>
              </Flex>
            </Flex>
            <FormControl name="displayMode" control={control}>
              <FormLabel htmlFor="displayMode" label={intl.formatMessage({ id: 'section-admin-projects-selection' })} />
              <FieldInput
                type="radio"
                id="displayMode"
                name="displayMode"
                control={control}
                choices={[
                  {
                    id: 'MOST_RECENT',
                    label: intl.formatMessage({ id: 'section-admin-most-recents' }),
                    useIdAsValue: true,
                  },
                  {
                    id: 'CUSTOM',
                    label: intl.formatMessage({ id: 'global.custom.feminine.lowercase' }),
                    useIdAsValue: true,
                  },
                ]}
              />
            </FormControl>
            {isMostRecent(displayMode) ? (
              <ProjectsSectionMostRecent />
            ) : (
              <ProjectsSectionCustom availableProjects={availableProjects} />
            )}
          </Flex>

          <Flex mt="lg" spacing="md">
            <Button
              id="projects-section-save"
              type="submit"
              variantSize="small"
              isLoading={isSubmitting}
              disabled={!isDirty}
            >
              {intl.formatMessage({ id: 'global.save' })}
            </Button>
            <Button
              id="projects-section-back"
              variant="tertiary"
              variantColor="hierarchy"
              variantSize="small"
              onClick={() => (window.location.href = SECTION_LIST_URL)}
            >
              {intl.formatMessage({ id: 'global.back' })}
            </Button>
          </Flex>
        </Flex>

        <Flex direction="column" width="30%">
          <ProjectsSectionFormSide
            availableLocales={availableLocales}
            currentLocale={currentLocale}
            setCurrentLocale={setCurrentLocale}
          />
        </Flex>
      </Flex>
    </FormProvider>
  )
}

export default ProjectsSectionForm
