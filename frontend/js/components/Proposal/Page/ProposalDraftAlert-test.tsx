/* eslint-env jest */
import React from 'react'
import { shallow } from 'enzyme'
import { InfoMessage } from '@cap-collectif/ui'
import { ProposalDraftAlert } from './ProposalDraftAlert'
import { $refType } from '../../../mocks'

/**
 * @jest-status legacy
 * @jest-reason Uses the historical Enzyme renderer and component-tree or instance assertions instead of
 * public DOM behavior.
 */
describe('<ProposalDraftAlert />', () => {
  const proposal = {
    publicationStatus: 'DRAFT',
    form: {
      objectType: 'PROPOSAL',
    },
    ' $refType': $refType,
  }
  const proposalNotInDraft = {
    publicationStatus: 'PUBLISHED',
    form: {
      objectType: 'PROPOSAL',
    },
    ' $refType': $refType,
  }
  const proposalWaitingModeration = {
    publicationStatus: 'MODERATED',
    notPublishedReason: 'WAITING_MODERATION',
    form: {
      objectType: 'PROPOSAL',
    },
    ' $refType': $refType,
  }
  it('shows each alert only in its designated placement', () => {
    expect(shallow(<ProposalDraftAlert proposal={proposal} display="draft" />).find(InfoMessage.Title)).toHaveLength(1)
    expect(shallow(<ProposalDraftAlert proposal={proposal} display="moderation" />).isEmptyRender()).toBe(true)
    expect(shallow(<ProposalDraftAlert proposal={proposalWaitingModeration} display="draft" />).isEmptyRender()).toBe(true)
    expect(shallow(<ProposalDraftAlert proposal={proposalWaitingModeration} display="moderation" />).find(InfoMessage.Title)).toHaveLength(1)
  })

  it('should render draft alert', () => {
    const wrapper = shallow(<ProposalDraftAlert proposal={proposal} />)
    expect(wrapper).toMatchSnapshot()
  })
  it('should not render draft alert', () => {
    const wrapper = shallow(<ProposalDraftAlert proposal={proposalNotInDraft} />)
    expect(wrapper).toMatchSnapshot()
  })
  it('renders the awaiting moderation banner for an unpublished moderated proposal', () => {
    const wrapper = shallow(<ProposalDraftAlert proposal={proposalWaitingModeration} />)

    expect(wrapper.find(InfoMessage.Title)).toHaveLength(1)
    expect(wrapper.find(InfoMessage.Title).prop('children')).toBe(
      'front.contribution.proposal.awaiting-moderation.explain',
    )
  })
})
