/* eslint-env jest */
import React from 'react'
import { shallow } from 'enzyme'
import { FormattedMessage } from 'react-intl'
import { ProposalPreviewStatus } from './ProposalPreviewStatus'
import { $refType } from '../../../mocks'

/**
 * @jest-status legacy
 * @jest-reason Uses the historical Enzyme renderer and component-tree or instance assertions instead of
 * public DOM behavior.
 */
describe('<ProposalPreviewStatus />', () => {
  const proposal = {
    ' $refType': $refType,
    trashed: false,
    trashedStatus: null,
    trashedReason: null,
    status: {
      name: 'Projet retenu',
      color: 'SUCCESS',
    },
    form: {
      objectType: 'PROPOSAL',
    },
  }
  it('render a trashed status for a trashed visible proposal', () => {
    const trashedVisibleProposal = { ...proposal, trashed: true, trashedStatus: 'VISIBLE', trashedReason: 'spam' }
    const wrapper = shallow(<ProposalPreviewStatus proposal={trashedVisibleProposal} />)
    expect(wrapper.text()).toContain('spam')
    expect(wrapper).toMatchSnapshot()
  })
  it('render a trashed status for a trashed invisible proposal', () => {
    const trashedInvisibleProposal = {
      ...proposal,
      trashed: true,
      trashedStatus: 'INVISIBLE',
      trashedReason: 'propos illégaux',
    }
    const wrapper = shallow(<ProposalPreviewStatus proposal={trashedInvisibleProposal} />)
    expect(wrapper).toMatchSnapshot()
  })
  it('render a status when proposal has a status', () => {
    const wrapper = shallow(<ProposalPreviewStatus proposal={proposal} />)
    expect(wrapper).toMatchSnapshot()
  })
  it('renders the awaiting validation status for a proposal pending moderation', () => {
    const wrapper = shallow(
      <ProposalPreviewStatus proposal={{ ...proposal, notPublishedReason: 'WAITING_MODERATION' } as any} />,
    )

    expect(wrapper.find(FormattedMessage).prop('id')).toBe('front.proposal.awaiting-moderation')
  })
  it('render null when no status', () => {
    const proposalWithoutStatus = { ...proposal, status: null }
    const wrapper = shallow(<ProposalPreviewStatus proposal={proposalWithoutStatus} />)
    expect(wrapper).toMatchSnapshot()
  })
})
