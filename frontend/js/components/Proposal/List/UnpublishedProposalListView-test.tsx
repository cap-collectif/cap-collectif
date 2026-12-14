/* eslint-env jest */
import * as React from 'react'
import { shallow } from 'enzyme'
import { UnpublishedProposalListView } from './UnpublishedProposalListView'
import { $refType, $fragmentRefs } from '../../../mocks'

/**
 * @jest-status legacy
 * @jest-reason Uses the historical Enzyme renderer and component-tree or instance assertions instead of
 * public DOM behavior.
 */
describe('<UnpublishedProposalListView />', () => {
  const viewer = {
    ' $refType': $refType,
    ' $fragmentRefs': $fragmentRefs,
  }
  it('renders nothing when empty', () => {
    const step = {
      id: 'step1',
      ' $fragmentRefs': $fragmentRefs,
      ' $refType': $refType,
      viewerProposalsUnpublished: null,
    }
    const wrapper = shallow(<UnpublishedProposalListView viewer={viewer} step={step} />)
    expect(wrapper).toMatchSnapshot()
  })
  it('renders correcty', () => {
    const step = {
      id: 'step1',
      ' $refType': $refType,
      ' $fragmentRefs': $fragmentRefs,
      viewerProposalsUnpublished: {
        ' $fragmentRefs': $fragmentRefs,
        totalCount: 1,
        edges: [
          {
            node: {
              id: 'proposal1',
              notPublishedReason: 'WAITING_AUTHOR_CONFIRMATION',
            },
          },
        ],
      },
    }
    const wrapper = shallow(<UnpublishedProposalListView viewer={viewer} step={step} />)
    expect(wrapper).toMatchSnapshot()
  })

  it('labels a proposal awaiting prior moderation for its author', () => {
    const step = {
      id: 'step1',
      ' $fragmentRefs': $fragmentRefs,
      ' $refType': $refType,
      viewerProposalsUnpublished: {
        ' $fragmentRefs': $fragmentRefs,
        totalCount: 1,
        edges: [
          {
            node: {
              id: 'proposalAwaitingModeration',
              notPublishedReason: 'WAITING_MODERATION',
            },
          },
        ],
      },
    }

    const wrapper = shallow(<UnpublishedProposalListView viewer={viewer} step={step} />)

    expect(wrapper.find('FormattedMessage').at(1).prop('id')).toBe('front.proposal.awaiting-moderation')
  })
})
