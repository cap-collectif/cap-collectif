/* eslint-env jest */
import * as React from 'react'
import { shallow } from 'enzyme'
import UnpublishedProposalListView from '~/components/Proposal/List/UnpublishedProposalListView'
import { PendingProposalList } from './VoteStepPage'

describe('PendingProposalList', () => {
  const step = {} as any

  it.each([
    ['an authenticated author', { viewer: {}, participant: null, emailToken: null }],
    ['an anonymous participant', { viewer: null, participant: {}, emailToken: null }],
    ['an author identified by email token', { viewer: null, participant: null, emailToken: 'token' }],
  ])('renders pending proposals for %s', (_name, props) => {
    const wrapper = shallow(<PendingProposalList step={step} {...props} />)

    expect(wrapper.find(UnpublishedProposalListView)).toHaveLength(1)
  })
})
