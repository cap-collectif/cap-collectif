/* eslint-env jest */
import * as React from 'react'
import { render } from 'enzyme'
import { Sidebar } from './Sidebar'
import MockProviders from '~/testUtils'
import { features } from '~/redux/modules/default'

const userAdmin = {
  id: 'user1',
  username: 'admin',
  displayName: 'admin',
  email: 'admin@test.com',
  isEmailConfirmed: true,
  isPhoneConfirmed: true,
  newEmailToConfirm: null,
  phone: '0101010101',
  roles: ['ROLE_ADMIN'],
  uniqueId: 'admin',
  media: {
    url: 'https://source.unsplash.com/random/150x150',
  },
  _links: {
    profile: 'https://capco.dev/profile',
  },
  vip: false,
  isViewer: false,
  isAdmin: true,
  isProjectAdmin: false,
  isEvaluerOnLegacyTool: true,
  isEvaluerOnNewTool: false,
}
const userProjectAdmin = {
  id: 'VXNlcjp1c2VyVGhlbw==',
  username: 'Théo QP',
  showLocaleHeader: true,
  isEmailConfirmed: true,
  isPhoneConfirmed: false,
  phone: null,
  isAdmin: false,
  isProjectAdmin: true,
  isEvaluerOnLegacyTool: false,
  isEvaluerOnNewTool: true,
  email: 'theo@cap-collectif.com',
  newEmailToConfirm: null,
  media: {
    url: 'https://assets.cap.co/media/cache/default_avatar/default/0001/01/providerReference49.jpg',
  },
  displayName: 'Théo QP',
  uniqueId: 'theoqp',
  roles: ['ROLE_USER', 'ROLE_PROJECT_ADMIN'],
}
/**
 * @jest-status legacy
 * @jest-reason Uses the historical Enzyme renderer and component-tree or instance assertions instead of
 * public DOM behavior.
 */
describe('<Sidebar />', () => {
  it.each([
    [false, '/admin/font/list'],
    [true, '/admin-next/fonts'],
  ] as const)('uses the fonts route for rollout %s', (enabled, href) => {
    const wrapper = render(
      <MockProviders
        store={{
          default: { features: { ...features, unstable__sonata_migration_to_admin_next: enabled } },
          user: { user: userAdmin },
        }}
      >
        <Sidebar appVersion="test" defaultAccordeon="reglages" />
      </MockProviders>,
    )
    expect(wrapper.find(`a[href$="${href}"]`)).toHaveLength(1)
  })

  it.each([
    [false, '/admin/settings/settings.global/list'],
    [true, '/admin-next/global-settings'],
  ] as const)('uses the global settings route for rollout %s', (enabled, href) => {
    const wrapper = render(
      <MockProviders
        store={{
          default: { features: { ...features, unstable__sonata_migration_to_admin_next: enabled } },
          user: { user: userAdmin },
        }}
      >
        <Sidebar appVersion="test" defaultAccordeon="reglages" />
      </MockProviders>,
    )
    expect(wrapper.find(`a[href$="${href}"]`)).toHaveLength(1)
  })

  it.each([
    [false, '/admin/contact/list'],
    [true, '/admin-next/contact-settings'],
  ] as const)('uses the contact settings route for rollout %s', (enabled, href) => {
    const wrapper = render(
      <MockProviders
        store={{
          default: { features: { ...features, unstable__sonata_migration_to_admin_next: enabled } },
          user: { user: userAdmin },
        }}
      >
        <Sidebar appVersion="test" defaultAccordeon="pages" />
      </MockProviders>,
    )
    expect(wrapper.find(`a[href$="${href}"]`)).toHaveLength(1)
  })

  it.each([
    [false, '/admin/reporting'],
    [true, '/admin-next/reporting'],
  ] as const)('uses the reporting route for rollout %s', (enabled, href) => {
    const wrapper = render(
      <MockProviders
        store={{
          default: { features: { ...features, reporting: true, unstable__sonata_migration_to_admin_next: enabled } },
          user: { user: userAdmin },
        }}
      >
        <Sidebar appVersion="test" defaultAccordeon="contributions" />
      </MockProviders>,
    )
    expect(wrapper.find(`a[href$="${href}"]`)).toHaveLength(1)
  })
  it.each([
    [false, '/admin/capco/app/opinion/list'],
    [true, '/admin-next/opinions'],
  ] as const)('uses the opinions route for rollout %s', (enabled, href) => {
    const wrapper = render(
      <MockProviders
        store={{
          default: { features: { ...features, unstable__sonata_migration_to_admin_next: enabled } },
          user: { user: userAdmin },
        }}
      >
        <Sidebar appVersion="test" defaultAccordeon="contributions" />
      </MockProviders>,
    )
    expect(wrapper.find(`a[href$="${href}"]`)).toHaveLength(1)
  })
  it('renders correctly', () => {
    const wrapper = render(
      <MockProviders
        store={{
          default: {
            features,
          },
          user: {
            user: userAdmin,
          },
        }}
      >
        <Sidebar appVersion="2020.07.07-xsinjdic" />
      </MockProviders>,
    )
    expect(wrapper).toMatchSnapshot()
  })
  it('renders when the user is a project admin and not an admin', () => {
    const wrapper = render(
      <MockProviders
        store={{
          default: {
            features,
          },
          user: {
            user: userProjectAdmin,
          },
        }}
      >
        <Sidebar appVersion="2020.07.07-xsinjdic" defaultAccordeon="contenus" />
      </MockProviders>,
    )
    expect(wrapper).toMatchSnapshot()
  })

  it.each([
    [false, '/admin/locale/list'],
    [true, '/admin-next/locales'],
  ] as const)('uses the locales route for rollout %s', (enabled, href) => {
    const wrapper = render(
      <MockProviders
        store={{
          default: { features: { ...features, multilangue: true, unstable__sonata_migration_to_admin_next: enabled } },
          user: { user: userAdmin },
        }}
      >
        <Sidebar appVersion="test" defaultAccordeon="reglages" />
      </MockProviders>,
    )
    expect(wrapper.find(`a[href$="${href}"]`)).toHaveLength(1)
  })

  it.each([
    [false, '/admin/capco/app/proposal/list'],
    [true, '/admin-next/proposals'],
  ] as const)('uses the proposals route for rollout %s', (enabled, href) => {
    const wrapper = render(
      <MockProviders
        store={{
          default: { features: { ...features, unstable__sonata_migration_to_admin_next: enabled } },
          user: { user: userAdmin },
        }}
      >
        <Sidebar appVersion="test" defaultAccordeon="contributions" />
      </MockProviders>,
    )
    expect(wrapper.find(`a[href$="${href}"]`)).toHaveLength(1)
  })
})
