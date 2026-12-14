/* eslint-env jest */
import * as React from 'react'
import { shallow } from 'enzyme'
import { QueryRenderer } from 'react-relay'
import { ProposalAdminPage } from './ProposalAdminPage'
import { storeProposalModerationConflict } from '~/utils/proposalModerationConflict'

/**
 * @jest-status legacy
 * @jest-reason Uses the historical Enzyme renderer and component-tree or instance assertions instead of
 * public DOM behavior.
 */
describe('<ProposalAdminPage />', () => {
  const props = {
    proposalId: 1,
    dirty: false,
    proposalRevisionsEnabled: false,
    viewerIsAdmin: true,
  }
  it('render correctly', () => {
    const wrapper = shallow(<ProposalAdminPage {...props} />)
    expect(wrapper).toMatchSnapshot()
  })

  it('forces a network refresh after a moderation conflict', () => {
    const wrapper = shallow(<ProposalAdminPage {...props} />)

    expect(wrapper.find(QueryRenderer).prop('cacheConfig')).toEqual({ force: true })
    expect(wrapper.find(QueryRenderer).key()).toBe('0')
  })

  it('opens the refreshed state tab after a conflict from the contribution list', () => {
    const conflict = {
      id: 'admin.proposal.moderation.already-moderated',
      values: { administrator: 'admin', date: '25/11/2026', time: '15:00' },
    }
    storeProposalModerationConflict(window.location.href, conflict)
    const wrapper = shallow(<ProposalAdminPage {...props} />)
    const render = wrapper.find(QueryRenderer).prop('render') as any
    const page = render({ error: null, props: { proposal: {}, viewer: {} } })

    expect(page.props.activeTab).toBe(6)
    expect(page.props.proposalConflict).toEqual(conflict)
  })
})
