/* eslint-env jest */
import * as React from 'react'
import { shallow } from 'enzyme'
import { ProposalStepPageRendered } from './ProposalStepPage'
import UnpublishedProposalListView from '../Proposal/List/UnpublishedProposalListView'
import { features } from '~/redux/modules/default'
import { $fragmentRefs } from '~/mocks'

/**
 * @jest-status legacy
 * @jest-reason Uses the historical Enzyme renderer and component-tree or instance assertions instead of
 * public DOM behavior.
 */
describe('<ProposalStepPage />', () => {
  const props = {
    count: 10,
    isAuthenticated: true,
    features: { ...features, display_map: true },
    step: {
      defaultSort: 'random',
      form: {
        mapCenter: {
          lat: 50.633333,
          lng: 3.066667,
        },
        zoomMap: 10,
        districts: [
          {
            id: '1159891f-770c-11e9-990d-0242ac110007',
            displayedOnMap: true,
            geojson: '{invalidjson',
            border: null,
            background: null,
          },
        ],
      },
      id: 'U2VsZWN0aW9uU3RlcDoyNDRlYzlkOS03NzEyLTExZTktOTkwZC0wMjQyYWMxMTAwMDc=',
      kind: 'selection',
      statuses: [],
      private: false,
      voteType: 'BUDGET',
      ' $fragmentRefs': $fragmentRefs,
    },
  }
  it('renders correctly with invalid GeoJson', () => {
    const wrapper = shallow(<ProposalStepPageRendered {...props} />)
    expect(wrapper).toMatchSnapshot()
  })

  it('renders unpublished proposals for an anonymous participant', () => {
    const wrapper = shallow(
      <ProposalStepPageRendered
        {...props}
        isAuthenticated={false}
        participant={{} as never}
        step={{
          ...props.step,
          kind: 'collect',
          viewerProposalsUnpublished: {
            totalCount: 1,
            edges: [{ node: { id: 'pending-proposal', notPublishedReason: 'WAITING_MODERATION' } }],
          },
        }}
      />,
    )

    expect(wrapper.find(UnpublishedProposalListView)).toHaveLength(1)
  })
})
