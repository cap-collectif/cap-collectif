/* eslint-env jest */
import * as React from 'react'
import { mount } from 'enzyme'
import { Icon as CapIcon, CapUIIcon } from '@cap-collectif/ui'

let mockLocale = 'keys'

jest.mock('react-relay', () => ({
  createFragmentContainer: Component => Component,
  graphql: jest.fn(),
}))
jest.mock('react-intl', () => ({
  FormattedDate: ({ value }) => <span>{value.toISOString()}</span>,
  useIntl: () => {
    if (mockLocale !== 'keys') {
      const { createIntl } = jest.requireActual('react-intl')
      const messages = jest.requireActual(`../../../../../translations/${mockLocale}.json`)
      return createIntl({ locale: mockLocale, timeZone: 'UTC', messages })
    }
    return {
      messages: { 'on-date-at-time': 'le {date} à {heure}' },
      formatDate: () => '21/11/2026',
      formatTime: () => '11:30',
      formatMessage: ({ id }, values) => {
        if (id === 'on-date-at-time') return `le ${values.date} à ${values.heure}`
        if (id === 'admin.fields.reporting.body') return 'Motif'
        return values?.decision ? `${id}:${values.decision}` : id
      },
    }
  },
}))

import AnalysisProposal from './AnalysisProposal'

const proposal = {
  id: 'proposal-moderated',
  title: 'A moderated proposal',
  url: '/proposals/proposal-moderated',
  adminUrl: '/admin/proposals/proposal-moderated',
  reference: '42',
  publishedAt: '2026-11-21T10:00:00+00:00',
  publicationStatus: 'PUBLISHED',
  draft: false,
  trashed: false,
  hasBeenMerged: false,
  author: { id: 'author', username: 'author', displayName: 'Author' },
  form: { objectType: 'PROPOSAL' },
  district: null,
  category: null,
  theme: null,
  paperVotesTotalCount: 0,
  paperVotesTotalPointsCount: 0,
  canContactAuthor: false,
  nbrOfMessagesSentToAuthor: 0,
  revisions: { totalCount: 0, edges: [] },
  moderatedBy: { id: 'moderator', username: 'moderator' },
  moderatedAt: '2026-11-21T11:30:00+00:00',
  trashedReason: null,
}

const renderProposal = overrides =>
  mount(
    <AnalysisProposal
      proposal={{ ...proposal, ...overrides } as any}
      dispatch={jest.fn()}
      hasThemeEnabled={false}
      isAdminView
    >
      <span>Contribution state</span>
    </AnalysisProposal>,
  )

/**
 * @jest-status compliant
 * @jest-reason Verifies the visible moderation trace on existing Contributions rows.
 */
describe('<AnalysisProposal /> moderation trace', () => {
  afterEach(() => {
    mockLocale = 'keys'
  })
  it('shows the pending moderation tag in the all contributions list', () => {
    const wrapper = mount(
      <AnalysisProposal
        proposal={{ ...proposal, publishedAt: null, publicationStatus: 'MODERATED' } as any}
        dispatch={jest.fn()}
        hasThemeEnabled={false}
        hasStateTag
        isAdminView
      >
        <span>Contribution state</span>
      </AnalysisProposal>,
    )

    expect(wrapper.text()).toContain('admin.proposal.state.to-moderate')
  })

  it('does not present a historically published pending proposal as published', () => {
    const wrapper = mount(
      <AnalysisProposal
        proposal={{ ...proposal, publicationStatus: 'MODERATED' } as any}
        dispatch={jest.fn()}
        hasThemeEnabled={false}
        hasStateTag
        isAdminView
      >
        <span>Contribution state</span>
      </AnalysisProposal>,
    )

    expect(wrapper.text()).toContain('admin.proposal.state.to-moderate')
    expect(wrapper.text()).not.toContain('submited_on')
  })

  it('shows the submission date for a proposal awaiting moderation', () => {
    const wrapper = renderProposal({
      publishedAt: null,
      publicationStatus: 'MODERATED',
      createdAt: '2026-11-20T10:00:00+00:00',
    })

    expect(wrapper.text()).toContain('admin.proposal.submitted-on')
    expect(wrapper.text()).toContain('2026-11-20T10:00:00.000Z')
  })

  it('uses the submission date rather than draft creation date when a draft was submitted', () => {
    const wrapper = renderProposal({
      publishedAt: null,
      publicationStatus: 'MODERATED',
      createdAt: '2026-11-20T10:00:00+00:00',
      undraftAt: '2026-11-21T10:00:00+00:00',
    })

    expect(wrapper.text()).toContain('2026-11-21T10:00:00.000Z')
    expect(wrapper.text()).not.toContain('2026-11-20T10:00:00.000Z')
  })

  it.each(['PUBLISHED', 'TRASHED', 'TRASHED_NOT_VISIBLE'])(
    'shows the submission date and decision icon for %s',
    status => {
      const wrapper = renderProposal({
        trashed: status !== 'PUBLISHED',
        publicationStatus: status,
        createdAt: '2026-11-19T10:00:00+00:00',
        undraftAt: '2026-11-20T10:00:00+00:00',
      })

      expect(wrapper.text()).toContain('admin.proposal.submitted-on')
      expect(wrapper.text()).toContain('2026-11-20T10:00:00.000Z')
      expect(wrapper.text()).not.toContain('2026-11-19T10:00:00.000Z')
      expect(wrapper.text()).not.toContain('submited_on')
      expect(wrapper.find(CapIcon).prop('name')).toBe(status === 'PUBLISHED' ? CapUIIcon.Check : CapUIIcon.Trash)
      if (status === 'PUBLISHED') expect(wrapper.find(CapIcon).prop('color')).toBe('green.500')
    },
  )

  it('falls back to creation date when the moderated proposal was not a draft', () => {
    const wrapper = renderProposal({ createdAt: '2026-11-20T10:00:00+00:00' })
    expect(wrapper.text()).toContain('admin.proposal.submitted-on')
    expect(wrapper.text()).toContain('2026-11-20T10:00:00.000Z')
  })

  it.each(['PUBLISHED', 'TRASHED', 'TRASHED_NOT_VISIBLE'])(
    'keeps the submission date for %s when the moderator was deleted',
    status => {
      const wrapper = renderProposal({
        publicationStatus: status,
        trashed: status !== 'PUBLISHED',
        moderatedBy: null,
        createdAt: '2026-11-20T10:00:00+00:00',
      })

      expect(wrapper.text()).toContain('admin.proposal.submitted-on')
      expect(wrapper.text()).toContain('2026-11-20T10:00:00.000Z')
      expect(wrapper.text()).not.toContain('submited_on')
      expect(wrapper.find(CapIcon)).toHaveLength(0)
    },
  )

  it('does not substitute the publication date when the submission date is unavailable', () => {
    const wrapper = renderProposal({ createdAt: null, undraftAt: null })
    expect(wrapper.text()).not.toContain('admin.proposal.submitted-on')
    expect(wrapper.text()).not.toContain('submited_on')
  })

  it('keeps the publication date and no decision icon for a proposal without a moderation decision', () => {
    const wrapper = renderProposal({ moderatedBy: null, moderatedAt: null, createdAt: '2026-11-20T10:00:00+00:00' })
    expect(wrapper.text()).toContain('submited_on')
    expect(wrapper.text()).not.toContain('admin.proposal.submitted-on')
    expect(wrapper.find(CapIcon)).toHaveLength(0)
  })

  it('keeps the publication date outside the admin view', () => {
    const wrapper = mount(
      <AnalysisProposal
        proposal={{ ...proposal, createdAt: '2026-11-20T10:00:00+00:00' } as any}
        dispatch={jest.fn()}
        hasThemeEnabled={false}
      />,
    )
    expect(wrapper.text()).toContain('submited_on')
    expect(wrapper.text()).not.toContain('admin.proposal.submitted-on')
  })

  it('does not label an archived proposal as awaiting moderation', () => {
    const wrapper = mount(
      <AnalysisProposal
        proposal={{ ...proposal, publishedAt: null, isArchived: true, publicationStatus: 'MODERATED' } as any}
        dispatch={jest.fn()}
        hasThemeEnabled={false}
        hasStateTag
        isAdminView
      />,
    )

    expect(wrapper.text()).not.toContain('admin.proposal.state.to-moderate')
    expect(wrapper.text()).not.toContain('admin.proposal.submitted-on')
  })

  it('shows the trash label after a refusal even if the old not-published reason remains', () => {
    const wrapper = mount(
      <AnalysisProposal
        proposal={
          { ...proposal, trashed: true, publicationStatus: 'TRASHED', notPublishedReason: 'WAITING_MODERATION' } as any
        }
        dispatch={jest.fn()}
        hasThemeEnabled={false}
        hasStateTag
        isAdminView
      />,
    )

    expect(wrapper.text()).toContain('admin.fields.proposal.isTrashed')
    expect(wrapper.text()).not.toContain('admin.proposal.state.to-moderate')
  })

  it('supports all decisions with one ICU translation', () => {
    const { createIntl } = jest.requireActual('react-intl')
    const id = 'admin.proposal.moderation.decision-by'
    const intl = createIntl({
      locale: 'fr',
      messages: {
        [id]: '{decision, select, published {Publiée par} trashed {Mise à la corbeille par} hidden {Mise à la corbeille, contenu masqué, par} other {Modérée par}}',
      },
    })

    expect(intl.formatMessage({ id }, { decision: 'published' })).toBe('Publiée par')
    expect(intl.formatMessage({ id }, { decision: 'trashed' })).toBe('Mise à la corbeille par')
    expect(intl.formatMessage({ id }, { decision: 'hidden' })).toBe('Mise à la corbeille, contenu masqué, par')
  })

  it('formats the date and reason using the French catalog', () => {
    const { createIntl } = jest.requireActual('react-intl')
    const messages = jest.requireActual('../../../../../translations/fr-FR.json')
    const intl = createIntl({ locale: 'fr-FR', timeZone: 'UTC', messages })
    const date = new Date('2026-11-21T11:30:00Z')
    const when = intl.formatMessage(
      { id: 'on-date-at-time' },
      {
        date: intl.formatDate(date, { day: '2-digit', month: '2-digit', year: 'numeric' }),
        heure: intl.formatTime(date, { hour: '2-digit', minute: '2-digit' }),
      },
    )

    expect(when).toBe('le 21/11/2026 à 11:30')
    expect(intl.formatMessage({ id: 'admin.fields.reporting.body' })).toBe('Motif')
    expect(intl.formatMessage({ id: 'admin.proposal.submitted-on' })).toBe('Déposée le')
  })

  it('shows the moderator and moderation date for a published proposal', () => {
    const wrapper = renderProposal({ trashed: false, trashedReason: null })

    expect(wrapper.text()).toContain('admin.proposal.moderation.decision-by:published')
    expect(wrapper.text()).toContain('moderator')
    expect(wrapper.text()).toContain('moderator le 21/11/2026 à 11:30')
  })

  it('distinguishes a hidden refusal from a visible refusal', () => {
    const wrapper = renderProposal({ trashed: true, publicationStatus: 'TRASHED_NOT_VISIBLE' })

    expect(wrapper.text()).toContain('admin.proposal.moderation.decision-by:hidden')
    expect(wrapper.text()).toContain('moderator')
  })

  it('shows the moderator, moderation date and refusal reason for a trashed proposal', () => {
    const wrapper = renderProposal({
      trashed: true,
      publicationStatus: 'TRASHED',
      trashedReason: 'Duplicate contribution',
    })

    expect(wrapper.text()).toContain('admin.proposal.moderation.decision-by:trashed')

    expect(wrapper.text()).toContain('moderator')
    expect(wrapper.text()).toContain('le 21/11/2026 à 11:30')
    expect(wrapper.text()).toContain('Duplicate contribution')
    expect(wrapper.find('em').text()).toBe('Duplicate contribution')
    expect(
      wrapper
        .find('p')
        .someWhere(
          node => node.text().includes('moderator le ') && node.text().includes('Motif : Duplicate contribution'),
        ),
    ).toBe(true)
  })

  it('shows a readable reason for a trashed proposal without a moderation trace', () => {
    const wrapper = renderProposal({ trashed: true, moderatedBy: null, moderatedAt: null, trashedReason: 'Duplicate' })

    expect(wrapper.text()).toContain('Motif : Duplicate')
    expect(wrapper.find('em').text()).toBe('Duplicate')
  })

  it.each(['fr-FR', 'eu-EU', 'ur-IN'])('keeps date, time and reason with the real %s catalog', locale => {
    mockLocale = locale
    const wrapper = renderProposal({ trashed: true, publicationStatus: 'TRASHED', trashedReason: 'Duplicate' })
    const trace = wrapper
      .find('p')
      .findWhere(node => node.text().includes('Duplicate'))
      .first()
      .text()

    const date = new Date(proposal.moderatedAt)
    expect(trace).toContain(
      new Intl.DateTimeFormat(locale, { timeZone: 'UTC', day: '2-digit', month: '2-digit', year: 'numeric' }).format(
        date,
      ),
    )
    expect(trace).toContain(
      new Intl.DateTimeFormat(locale, { timeZone: 'UTC', hour: '2-digit', minute: '2-digit' }).format(date),
    )
    expect(trace).not.toContain('&nbsp;')
    expect(wrapper.find('em').text()).toBe('Duplicate')

    const withoutTrace = renderProposal({
      trashed: true,
      moderatedBy: null,
      moderatedAt: null,
      trashedReason: 'Duplicate',
    })
    expect(withoutTrace.find('em').text()).toBe('Duplicate')
  })
})
