/* eslint-env jest */
import * as React from 'react'
import { shallow } from 'enzyme'
import { ProposalAdminPageTabs } from './ProposalAdminPageTabs'
import ProposalAdminStatusForm from './ProposalAdminStatusForm'
import { intlMock, $refType, $fragmentRefs } from '../../../mocks'

/**
 * @jest-status legacy
 * @jest-reason Uses the historical Enzyme renderer and component-tree or instance assertions instead of
 * public DOM behavior.
 */
describe('<ProposalAdminPageTabs />', () => {
  const props = {
    intl: intlMock,
    proposal: {
      ' $refType': $refType,
      ' $fragmentRefs': $fragmentRefs,
      reference: '1-1',
      url: '',
      allFollowers: {
        totalCount: 169,
      },
    },
    viewer: {
      ' $refType': $refType,
      ' $fragmentRefs': $fragmentRefs,
    },
    dispatch: jest.fn(),
  }
  it('render correctly', () => {
    const wrapper = shallow(<ProposalAdminPageTabs {...props} />)
    expect(wrapper).toMatchSnapshot()
  })

  it('opens the status tab with the selected moderation action', () => {
    const dispatch = jest.fn()
    const wrapper = shallow(<ProposalAdminPageTabs {...props} dispatch={dispatch} />)

    wrapper.instance().selectModerationAction('TRASHED')

    expect(wrapper.find({ id: 'proposal-admin-page-tabs' }).prop('activeKey')).toBe(6)
    expect(dispatch).toHaveBeenCalledWith(
      expect.objectContaining({
        meta: expect.objectContaining({
          field: 'publicationStatus',
          form: 'proposal-admin-status',
        }),
        payload: 'TRASHED',
      }),
    )
  })

  it('opens the status tab after a moderation conflict refresh', () => {
    const wrapper = shallow(<ProposalAdminPageTabs {...props} activeTab={6} />)

    expect(wrapper.find({ id: 'proposal-admin-page-tabs' }).prop('activeKey')).toBe(6)
  })

  it('remounts the status form after a conflict refresh', () => {
    const wrapper = shallow(<ProposalAdminPageTabs {...props} proposalRefreshKey={1} />)

    expect(wrapper.find(ProposalAdminStatusForm).key()).toBe('undefined-1')
  })

  it('resets the status form with the refreshed moderation decision', () => {
    const dispatch = jest.fn()
    const wrapper = shallow(
      <ProposalAdminPageTabs
        {...props}
        dispatch={dispatch}
        proposal={{ ...props.proposal, publicationStatus: 'MODERATED', trashedReason: null } as any}
      />,
    )

    wrapper.setProps({
      proposal: { ...props.proposal, publicationStatus: 'PUBLISHED', trashedReason: null } as any,
    })

    expect(dispatch).toHaveBeenCalledWith(
      expect.objectContaining({
        type: '@@redux-form/INITIALIZE',
        meta: expect.objectContaining({ form: 'proposal-admin-status' }),
        payload: { publicationStatus: 'PUBLISHED', trashedReason: null },
      }),
    )
  })

  it('resets the status form when Relay updates the same normalized proposal object', () => {
    const dispatch = jest.fn()
    const proposal = { ...props.proposal, publicationStatus: 'MODERATED', trashedReason: null } as any
    const wrapper = shallow(<ProposalAdminPageTabs {...props} dispatch={dispatch} proposal={proposal} />)

    proposal.publicationStatus = 'PUBLISHED'
    wrapper.setProps({ proposal })

    expect(dispatch).toHaveBeenCalledWith(
      expect.objectContaining({
        type: '@@redux-form/INITIALIZE',
        meta: expect.objectContaining({ form: 'proposal-admin-status' }),
        payload: { publicationStatus: 'PUBLISHED', trashedReason: null },
      }),
    )
  })
})
