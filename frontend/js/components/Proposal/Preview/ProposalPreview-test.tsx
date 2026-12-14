/* eslint-env jest */
import * as React from 'react'
import { shallow } from 'enzyme'
import { ProposalPreview } from './ProposalPreview'
import ProposalPreviewFooter from './ProposalPreviewFooter'
import CategoryBackground from '~/components/Ui/Medias/CategoryBackground'
import ProposalImageContainer from './ProposalImageContainer'
import { $refType, $fragmentRefs } from '../../../mocks'
import { features } from '../../../redux/modules/default'

/**
 * @jest-status legacy
 * @jest-reason Uses the historical Enzyme renderer and component-tree or instance assertions instead of
 * public DOM behavior.
 */
describe('<ProposalPreview />', () => {
  const proposal = {
    ' $refType': $refType,
    ' $fragmentRefs': $fragmentRefs,
    id: '1',
    author: {
      vip: false,
    },
    media: {
      url: '/svg/img.svg',
    },
    category: {
      icon: 'parking',
      color: '#eaeaea',
      categoryImage: {
        id: 'categoryImage1',
        image: null,
      },
    },
    isArchived: false,
  }
  const proposalVip = {
    ' $refType': $refType,
    ' $fragmentRefs': $fragmentRefs,
    id: '1',
    author: {
      vip: true,
    },
    media: null,
    category: {
      icon: 'cone',
      color: 'orange',
      categoryImage: {
        id: 'categoryImage1',
        image: {
          url: 'http://image.mypicture.jpg',
        },
      },
    },
    isArchived: false,
  }
  const step = {
    ' $refType': $refType,
    ' $fragmentRefs': $fragmentRefs,
  }
  it('should render a proposal preview', () => {
    const wrapper = shallow(<ProposalPreview proposal={proposal} step={step} features={features} viewer={null} />)
    expect(wrapper).toMatchSnapshot()
  })
  it('should render a proposal preview vip', () => {
    const featureProps = { ...features, display_pictures_in_depository_proposals_list: true }
    const wrapper = shallow(
      <ProposalPreview proposal={proposalVip} step={step} features={featureProps} viewer={null} />,
    )
    expect(wrapper).toMatchSnapshot()
  })
  it('should render a proposal preview with custom image', () => {
    const featureProps = { ...features, display_pictures_in_depository_proposals_list: true }
    const noCateogryImage = {
      ...proposal,
      category: {
        icon: null,
        color: 'oui',
        categoryImage: null,
      },
    }
    const wrapper = shallow(
      <ProposalPreview proposal={noCateogryImage} step={step} features={featureProps} viewer={null} />,
    )
    expect(wrapper).toMatchSnapshot()
  })

  it('replaces media and category imagery with the default placeholder for hidden trashed content', () => {
    const featureProps = { ...features, display_pictures_in_depository_proposals_list: true }
    const wrapper = shallow(
      <ProposalPreview
        proposal={{ ...proposal, trashed: true, trashedStatus: 'INVISIBLE' } as any}
        step={step}
        features={featureProps}
        viewer={null}
      />,
    )

    expect(wrapper.find(CategoryBackground).prop('color')).toBe('#1E88E5')
    expect(wrapper.find(ProposalImageContainer).exists()).toBe(false)
    expect(wrapper.find(ProposalPreviewFooter).exists()).toBe(false)
  })
})
