import { PROJECTS_SECTION_URL } from '@components/BackOffice/Sections/Projects/utils'

export const CONNECTION_NODES_PER_PAGE = 20

export const EXPORT_URL = '/export-home-page-sections'

// Sonata route retained during the Admin Next migration rollout: see "URL Sonata pendant le rollout" in REFONTE_SONATA.md.
export const SONATA_SECTION_LIST_URL = '/admin/capco/app/section/list'

export type SectionFields = { teaser: boolean; body: boolean; nbObjects: boolean }

// Fields edited for each section type, as in Section::$fieldsForType (the title is always there)
export const FIELDS_BY_TYPE: Record<string, SectionFields> = {
  highlight: { teaser: false, body: false, nbObjects: false },
  introduction: { teaser: true, body: true, nbObjects: false },
  videos: { teaser: true, body: false, nbObjects: true },
  projects: { teaser: true, body: false, nbObjects: true },
  themes: { teaser: true, body: false, nbObjects: true },
  news: { teaser: true, body: false, nbObjects: true },
  events: { teaser: true, body: false, nbObjects: true },
  newsletter: { teaser: true, body: false, nbObjects: false },
  'social-networks': { teaser: true, body: false, nbObjects: false },
  proposals: { teaser: true, body: false, nbObjects: true },
  custom: { teaser: true, body: true, nbObjects: false },
  metrics: { teaser: true, body: true, nbObjects: false },
}

/**
 * Sections configured on their own page rather than in the edition modal, null for the others.
 */
export const getDedicatedEditUrl = (type: string, id: string): string | null => {
  switch (type) {
    case 'projects':
      // The only projects section, loaded by its type
      return PROJECTS_SECTION_URL
    case 'projectsMap':
      // Sonata page not migrated yet (projects map section): when its Admin Next page is merged, mark this link and
      // switch it to Admin Next at the cleanup, see "URL Sonata pendant le rollout" in REFONTE_SONATA.md.
      return `/admin/capco/app/section/${encodeURIComponent(id)}/edit`
    case 'carrousel':
      return `/admin-next/section/carrousel/${btoa(`Section:${id}`)}`
    case 'carrouselHighlighted':
      return `/admin-next/section/carrousel-highlighted/${btoa(`Section:${id}`)}`
    default:
      return null
  }
}
