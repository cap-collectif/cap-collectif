/* eslint-env jest */

import { defaultFeatureFlags } from '@shared/hooks/useFeatureFlag'
import { getSideBarItemsFiltered, isSideBarSubItemSelected } from './SideBar.utils'

/**
 * @jest-status compliant
 * @jest-reason Checks a public function result or error using explicit local inputs and expected values.
 */
describe('getSideBarItemsFiltered', () => {
  it.each([
    [false, '/admin/settings/settings.global/list'],
    [true, '/admin-next/global-settings'],
  ] as const)('uses the global settings route for rollout %s', (enabled, href) => {
    const flags = { ...defaultFeatureFlags, unstable__sonata_migration_to_admin_next: enabled }
    const items = getSideBarItemsFiltered(true, false, flags, false, null, false)
    expect(
      items.find(group => group.id === 'settings')?.items.find(item => item.title === 'admin.label.settings.global')
        ?.href,
    ).toBe(href)
  })

  it.each([
    [false, '/admin/contact/list'],
    [true, '/admin-next/contact-settings'],
  ] as const)('uses the contact settings route for rollout %s', (enabled, href) => {
    const flags = { ...defaultFeatureFlags, unstable__sonata_migration_to_admin_next: enabled }
    const items = getSideBarItemsFiltered(true, false, flags, false, null, false)
    expect(
      items.find(group => group.id === 'pages')?.items.find(item => item.title === 'admin.label.pages.contact')?.href,
    ).toBe(href)
  })

  it.each([
    [false, '/admin/settings/pages.registration/list'],
    [true, '/admin-next/registration-settings'],
  ] as const)('uses the registration settings route for rollout %s', (enabled, href) => {
    const flags = { ...defaultFeatureFlags, unstable__sonata_migration_to_admin_next: enabled }
    const items = getSideBarItemsFiltered(true, false, flags, false, null, false)
    expect(
      items.find(group => group.id === 'pages')?.items.find(item => item.title === 'admin.label.pages.registration')
        ?.href,
    ).toBe(href)
  })

  it.each([
    [false, '/admin/capco/app/opinion/list'],
    [true, '/admin-next/opinions'],
  ] as const)('uses the opinions route for rollout %s', (enabled, href) => {
    const flags = { ...defaultFeatureFlags, unstable__sonata_migration_to_admin_next: enabled }
    const items = getSideBarItemsFiltered(true, false, flags, false, null, false)
    expect(
      items.find(group => group.id === 'contributions')?.items.find(item => item.title === 'admin.label.opinion')?.href,
    ).toBe(href)
  })

  const getNotificationSettingsItem = (featureFlags = defaultFeatureFlags) => {
    const sideBarItems = getSideBarItemsFiltered(true, true, featureFlags, false, null, false)
    return sideBarItems
      .find(item => item.id === 'settings')
      ?.items.find(item => item.title === 'admin.label.settings.notifications')
  }

  it('keeps the historical notification settings visibility condition', () => {
    expect(
      getNotificationSettingsItem({ ...defaultFeatureFlags, emailing: true, emailing_parameters: true }),
    ).toBeUndefined()
  })

  it('hides the Hub API Green item when its feature flag is disabled', () => {
    const sideBarItems = getSideBarItemsFiltered(
      true,
      true,
      { ...defaultFeatureFlags, hub_api_green: false },
      false,
      null,
      false,
    )

    const settings = sideBarItems.find(item => item.id === 'settings')

    expect(settings?.items.some(item => item.href === '/admin-next/hub-api-green')).toBe(false)
  })

  it.each([
    [false, '/admin/capco/app/section/list'],
    [true, '/admin-next/sections'],
  ] as const)('uses the home page sections route for rollout %s', (enabled, href) => {
    const flags = { ...defaultFeatureFlags, unstable__sonata_migration_to_admin_next: enabled }
    const items = getSideBarItemsFiltered(true, false, flags, false, null, false)
    expect(
      items.find(group => group.id === 'pages')?.items.find(item => item.title === 'admin.label.section')?.href,
    ).toBe(href)
  })

  it.each([
    [false, '/admin/mailingParameters/list'],
    [true, '/admin-next/emailing-parameters'],
  ] as const)('uses the emailing parameters route for rollout %s', (enabled, href) => {
    const flags = {
      ...defaultFeatureFlags,
      emailing: true,
      emailing_parameters: true,
      unstable__sonata_migration_to_admin_next: enabled,
    }
    const items = getSideBarItemsFiltered(true, false, flags, false, null, false)
    expect(
      items.find(group => group.id === 'emailing')?.items.find(item => item.title === 'admin-menu-parameters')?.href,
    ).toBe(href)
  })
})

/**
 * @jest-status compliant
 * @jest-reason Checks a public function result using explicit local inputs and expected values.
 */
describe('isSideBarSubItemSelected', () => {
  const userTypes = { href: '/admin-next/user-types' }
  const userList = { href: '/admin/capco/user/user/list', relatedHrefs: ['/admin-next/user'] }

  it('selects an item on its own page', () => {
    expect(isSideBarSubItemSelected(userTypes, '/admin-next/user-types')).toBe(true)
  })

  it('selects an item on one of its related pages', () => {
    expect(isSideBarSubItemSelected(userList, '/admin-next/user')).toBe(true)
  })

  it('does not select an item whose href only starts with the current page', () => {
    expect(isSideBarSubItemSelected(userTypes, '/admin-next/user')).toBe(false)
  })
})
