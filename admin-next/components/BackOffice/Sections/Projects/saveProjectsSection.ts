import { getSectionTranslations } from '@components/BackOffice/HomePageSections/translations'
import { FIELDS_BY_TYPE } from '@components/BackOffice/HomePageSections/utils'
import UpdateHomePageProjectsSectionConfigurationMutation from '@mutations/UpdateHomePageProjectsSectionConfigurationMutation'
import type { TranslationLocale } from '@relay/ProjectsSectionFormQuery.graphql'
import { formatCodeToLocale } from '@utils/locale-helper'
import type { UseFormReturn } from 'react-hook-form'
import { isMostRecent, ProjectsSectionFormValues } from './utils'

/**
 * Saves the submitted values, then makes them the default values of the form. The fields stay editable during the
 * request: the changes made since the submit are kept, and stay dirty.
 * Resolves with the error code of the mutation, if any: nothing is saved then, and the form is left as it is.
 */
export const submitProjectsSection = async (
  form: Pick<UseFormReturn<ProjectsSectionFormValues>, 'getValues' | 'reset'>,
  savedValues: { current: ProjectsSectionFormValues },
  values: ProjectsSectionFormValues,
  locales: ReadonlyArray<{ readonly code: TranslationLocale }>,
): Promise<string | null> => {
  // The submitted values share their objects with the form, which changes them in place during the request: the save
  // reads a copy, as it was submitted
  const submitted: ProjectsSectionFormValues = JSON.parse(JSON.stringify(values))
  const typedNbObjects = submitted.nbObjects
  // The number of projects can't be edited when the projects are chosen: the saved one is sent, and recorded as sent
  if (!isMostRecent(submitted.displayMode)) submitted.nbObjects = savedValues.current.nbObjects

  const response = await UpdateHomePageProjectsSectionConfigurationMutation.commit({
    input: {
      position: Number(submitted.position),
      displayMode: submitted.displayMode.labels[0],
      nbObjects: Number(submitted.nbObjects),
      enabled: submitted.enabled,
      translations: getSectionTranslations(locales, FIELDS_BY_TYPE.projects, submitted, savedValues.current).map(
        ({ locale, title, teaser }) => ({
          // This mutation reads the locale as "fr-FR"
          locale: formatCodeToLocale(locale),
          title,
          teaser,
        }),
      ),
      projects: submitted.projects.map(({ id }) => id),
    },
  })
  const errorCode = response.updateHomePageProjectsSectionConfiguration?.errorCode ?? null
  if (errorCode) return errorCode

  savedValues.current = submitted
  // The saved values become the default values, then the current input is restored against them
  form.reset(submitted, { keepValues: true })
  const currentValues = form.getValues()
  // A number of projects typed before choosing the projects is not saved: unless typed again during the request, the
  // hidden field goes back to the saved one
  form.reset(
    currentValues.nbObjects === typedNbObjects ? { ...currentValues, nbObjects: submitted.nbObjects } : currentValues,
    { keepDefaultValues: true },
  )

  return null
}
