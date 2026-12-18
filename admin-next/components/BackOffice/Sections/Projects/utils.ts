import type { ProjectsSectionProjectCard_project$data } from '@relay/ProjectsSectionProjectCard_project.graphql'
import { pxToRem } from '@shared/utils/pxToRem'

export const PROJECTS_SECTION_URL = '/admin-next/section/projects'

export const NUMBER_INPUT_WIDTH = pxToRem(75)

// Same limit as UpdateHomePageProjectsSectionConfigurationMutation, for both display modes
export const MAX_PROJECTS_DISPLAYED = 9

// Length of the section_translation.title column
export const TITLE_MAX_LENGTH = 100
export const TEASER_MAX_LENGTH = 200

export type DisplayMode = 'MOST_RECENT' | 'CUSTOM'

export type SectionProject = {
  id: string
  title: string
  coverUrl: string | null
}

// Translated fields are named `${locale}-${field}`, e.g. "FR_FR-title"
export type ProjectsSectionFormValues = {
  position: number | string
  // Value of a radio FieldInput
  displayMode: { labels: Array<DisplayMode> }
  nbObjects: number | string
  enabled: boolean
  projects: Array<SectionProject>
  [translatedField: `${string}-${'title' | 'teaser'}`]: string
}

export const isMostRecent = (displayMode: ProjectsSectionFormValues['displayMode'] | undefined): boolean =>
  displayMode?.labels?.[0] === 'MOST_RECENT'

// Fields of the card fragment, spread with @relay(mask: false)
type ProjectCardData = Omit<ProjectsSectionProjectCard_project$data, ' $fragmentType'>

const toSectionProject = (project: ProjectCardData): SectionProject => ({
  id: project.id,
  title: project.title,
  coverUrl: project.cover?.url ?? null,
})

// Projects of a connection, in its order
export const toSectionProjects = (connection: {
  readonly edges?: ReadonlyArray<{ readonly node?: ProjectCardData | null } | null> | null
}): SectionProject[] => connection.edges?.flatMap(edge => (edge?.node ? [toSectionProject(edge.node)] : [])) ?? []
