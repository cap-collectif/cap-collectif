import { FeatureFlagType } from '@relay/useFeatureFlagQuery.graphql'
import { FeatureFlags } from 'types'
import sideBarItems from './SideBarItems.json'

// Sonata routes retained during the Admin Next migration rollout: see "URL Sonata pendant le rollout" in REFONTE_SONATA.md.
// Admin Next pages in rollout behind the migration feature flag, mapped to the Sonata route served while it is disabled
const SONATA_URL_BY_ADMIN_NEXT_URL: Record<string, string> = {
  '/admin-next/opinions': '/admin/capco/app/opinion/list',
  '/admin-next/global-settings': '/admin/settings/settings.global/list',
  '/admin-next/contact-settings': '/admin/contact/list',
  '/admin-next/sections': '/admin/capco/app/section/list',
  '/admin-next/registration-settings': '/admin/settings/pages.registration/list',
  '/admin-next/emailing-parameters': '/admin/mailingParameters/list',
}

// An exact match: `includes` would also select "/admin-next/user-types" on the "/admin-next/user" page
export const isSideBarSubItemSelected = (item: { href: string; relatedHrefs?: string[] }, pathname: string): boolean =>
  item.href === pathname || (item.relatedHrefs ?? []).includes(pathname)

export const getSideBarItemsFiltered = (
  isAdmin: boolean,
  isSuperAdmin: boolean,
  allFeatureFlags: FeatureFlags,
  isAdminOrganization: boolean,
  organization: string | null,
  isOrganizationMember: boolean,
): typeof sideBarItems => {
  const items = sideBarItems.map(sideBarItem => ({
    ...sideBarItem,
    items: sideBarItem.items.map(item => {
      const sonataUrl = SONATA_URL_BY_ADMIN_NEXT_URL[item.href]

      return sonataUrl && !allFeatureFlags.unstable__sonata_migration_to_admin_next
        ? { ...item, href: sonataUrl }
        : item
    }),
  }))

  return items.reduce<typeof sideBarItems>((acc, sideBarItem) => {
    const isItemForAdminOnly = (sideBarItem.rolesRequired as string[]).includes('admin') && isAdmin
    const isItemForSuperAdminOnly = (sideBarItem.rolesRequired as string[]).includes('superAdmin') && isSuperAdmin
    const isItemForAll = sideBarItem.rolesRequired.length === 0
    const hasItemFeatureRequired = (sideBarItem.featuresRequired as FeatureFlagType[]).every(
      featureRequired => allFeatureFlags[featureRequired],
    )
    // Organization Redirect
    if (sideBarItem.id === 'organizations') {
      if (!isAdmin && !isOrganizationMember) {
        return acc
      }
      if (isAdminOrganization) {
        sideBarItem.href = `/admin-next/organization-config/${organization}`
      } else if (isOrganizationMember && !isAdminOrganization) {
        return acc
      }
    }

    if ((isItemForAdminOnly || isItemForAll) && hasItemFeatureRequired) {
      // Filtering sub items of a menu here
      sideBarItem.items = sideBarItem.items.filter(subItem => {
        const isSubItemForAdminOnly = (subItem.rolesRequired as string[]).includes('admin') && isAdmin
        const isSubItemForSuperAdminOnly = (subItem.rolesRequired as string[]).includes('superAdmin') && isSuperAdmin
        const isSubItemForAll = subItem.rolesRequired.length === 0
        const hasSubItemsFeatureRequired = (subItem.featuresRequired as FeatureFlagType[]).every(
          featureRequired => allFeatureFlags[featureRequired],
        )
        const isNotificationSettingsHidden =
          subItem.title === 'admin.label.settings.notifications' &&
          allFeatureFlags.emailing &&
          allFeatureFlags.emailing_parameters

        if (
          (isSubItemForAdminOnly || isSubItemForSuperAdminOnly || isSubItemForAll) &&
          hasSubItemsFeatureRequired &&
          !isNotificationSettingsHidden
        )
          return subItem
      })

      acc.push(sideBarItem)
    }
    if (isItemForSuperAdminOnly && hasItemFeatureRequired) {
      // Filtering sub items of a menu here
      sideBarItem.items = sideBarItem.items.filter(subItem => {
        const isSubItemForSuperAdminOnly = (subItem.rolesRequired as string[]).includes('superAdmin') && isSuperAdmin
        const isSubItemForAll = subItem.rolesRequired.length === 0
        const hasSubItemsFeatureRequired = (subItem.featuresRequired as FeatureFlagType[]).every(
          featureRequired => allFeatureFlags[featureRequired],
        )
        const isNotificationSettingsHidden =
          subItem.title === 'admin.label.settings.notifications' &&
          allFeatureFlags.emailing &&
          allFeatureFlags.emailing_parameters

        if (
          (isSubItemForSuperAdminOnly || isSubItemForAll) &&
          hasSubItemsFeatureRequired &&
          !isNotificationSettingsHidden
        )
          return subItem
      })

      acc.push(sideBarItem)
    }

    return acc
  }, [])
}
