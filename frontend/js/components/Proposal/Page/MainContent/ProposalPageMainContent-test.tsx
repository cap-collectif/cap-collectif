/* eslint-env jest */
import * as React from 'react'
import { shallow } from 'enzyme'
import { ProposalPageMainContent } from './ProposalPageMainContent'
import { $refType, $fragmentRefs } from '~/mocks'

/**
 * @jest-status legacy
 * @jest-reason Uses the historical Enzyme renderer and component-tree or instance assertions instead of
 * public DOM behavior.
 */
describe('<ProposalPageMainContent />', () => {
  const proposal = {
    ' $refType': $refType,
    ' $fragmentRefs': $fragmentRefs,
  }
  it('should render correctly', () => {
    const wrapper = shallow(<ProposalPageMainContent proposal={proposal} goToBlog={jest.fn()} isAnalysing={false} />)
    expect(wrapper).toMatchSnapshot()
  })
  it('should render correctly whith analysis', () => {
    const wrapper = shallow(<ProposalPageMainContent proposal={proposal} goToBlog={jest.fn()} isAnalysing />)
    expect(wrapper).toMatchSnapshot()
  })

  it('does not render proposal content or interactions for invisible trashed content', () => {
    const wrapper = shallow(
      <ProposalPageMainContent
        proposal={{ ...proposal, trashed: true, trashedStatus: 'INVISIBLE' } as any}
        goToBlog={jest.fn()}
        isAnalysing={false}
      />,
    )

    expect(wrapper.find('ProposalPageDescription')).toHaveLength(0)
    expect(wrapper.find('ProposalPageLocalisation')).toHaveLength(0)
    expect(wrapper.find('ProposalPageCustomSections')).toHaveLength(0)
    expect(wrapper.find('ProposalPageMainAside')).toHaveLength(0)
    expect(wrapper.find('ProposalPageNews')).toHaveLength(0)
    expect(wrapper.find('ProposalPageDiscussions')).toHaveLength(0)
  })
})
