/* eslint-env jest */
import React from 'react'
import { shallow } from 'enzyme'
import { FormattedMessage } from 'react-intl'
import { ProposalTrashedListPaginated } from './ProposalTrashedListPaginated'
import ProposalPreview from '../Preview/ProposalPreview'
import { relayPaginationMock } from '~/mocks'

describe('<ProposalTrashedListPaginated />', () => {
  const visibleProposal = { id: 'visible' }
  const project = {
    firstCollectStep: { form: { objectType: 'PROPOSAL' } },
    publicProposalTrash: {
      totalCount: 2,
      edges: [
        { cursor: 'first', node: { visibleProposal, hidden: false, date: '2026-01-01' } },
        {
          cursor: 'second',
          node: {
            visibleProposal: null,
            hidden: true,
            authorName: 'Pseudo',
            date: '2026-01-02',
            reason: 'Motif public',
          },
        },
      ],
    },
  }

  it('preserves the existing preview for visible cards and does not add a link for a masked card', () => {
    const wrapper = shallow(<ProposalTrashedListPaginated relay={relayPaginationMock} project={project as any} />)
    expect(wrapper.find(ProposalPreview)).toHaveLength(1)
    expect(wrapper.find(ProposalPreview).prop('proposal')).toBe(visibleProposal)
    expect(wrapper.find('div').someWhere(node => node.text() === 'Pseudo')).toBe(true)
    expect(wrapper.find('p').text()).toContain('Motif public')
    expect(wrapper.find('a')).toHaveLength(0)
  })

  it('uses the anonymous label and omits the reason when both are absent', () => {
    const hidden = {
      cursor: 'hidden',
      node: { visibleProposal: null, hidden: true, authorName: null, date: '2026-01-02', reason: null },
    }
    const wrapper = shallow(
      <ProposalTrashedListPaginated
        relay={relayPaginationMock}
        project={{ ...project, publicProposalTrash: { totalCount: 1, edges: [hidden] } } as any}
      />,
    )
    expect(wrapper.find(FormattedMessage).someWhere(node => node.prop('id') === 'global.anonymous')).toBe(true)
    expect(wrapper.find(FormattedMessage).someWhere(node => node.prop('id') === 'admin.fields.reporting.body')).toBe(
      false,
    )
    expect(wrapper.find('a')).toHaveLength(0)
  })

  it('loads another page from the same connection', () => {
    const loadMore = jest.fn()
    const relay = { ...relayPaginationMock, hasMore: () => true, loadMore }
    const wrapper = shallow(<ProposalTrashedListPaginated relay={relay as any} project={project as any} />)
    wrapper.find('#ProposalTrashedListPaginated-loadMore').simulate('click')
    expect(loadMore).toHaveBeenCalledWith(20, expect.any(Function))
  })

  it('does not render an empty connection', () => {
    const wrapper = shallow(
      <ProposalTrashedListPaginated
        relay={relayPaginationMock}
        project={{ ...project, publicProposalTrash: { totalCount: 0 } } as any}
      />,
    )
    expect(wrapper.isEmptyRender()).toBe(true)
  })
})
