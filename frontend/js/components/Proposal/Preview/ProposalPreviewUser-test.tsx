/* eslint-env jest */
import React from 'react'
import { shallow } from 'enzyme'
import { FormattedDate } from 'react-intl'
import { ProposalPreviewUser } from './ProposalPreviewUser'
import UserAvatar from '~/components/User/UserAvatar'
import UnpublishedLabel from '../../Publishable/UnpublishedLabel'
import { $refType } from '../../../mocks'

/**
 * @jest-status compliant
 * @jest-reason Protects the public privacy contract for proposals with hidden trashed content.
 */
describe('<ProposalPreviewUser />', () => {
  const proposal = {
    ' $refType': $refType,
    publishedAt: null,
    createdAt: '2026-11-21T10:00:00+00:00',
    author: {
      id: 'author-id',
      username: 'Visible author',
      displayName: 'Visible author',
      slug: 'visible-author',
      url: '/profile/visible-author',
      ' $refType': $refType,
    },
  }

  it('does not show an unpublished badge after a moderation refusal', () => {
    const wrapper = shallow(<ProposalPreviewUser {...({ proposal: { ...proposal, trashed: true } } as any)} />)
    expect(wrapper.find(UnpublishedLabel)).toHaveLength(0)
  })

  it('keeps the unpublished badge for proposals outside the trash', () => {
    const wrapper = shallow(<ProposalPreviewUser {...({ proposal: { ...proposal, trashed: false } } as any)} />)
    expect(wrapper.find(UnpublishedLabel)).toHaveLength(1)
  })

  it('uses a pseudonym and keeps the date without an avatar or profile link for hidden trashed content', () => {
    const wrapper = shallow(
      <ProposalPreviewUser {...({ proposal: { ...proposal, trashed: true, trashedStatus: 'INVISIBLE' } } as any)} />,
    )

    expect(wrapper.find(UserAvatar).exists()).toBe(false)
    expect(wrapper.find('a').exists()).toBe(false)
    expect(wrapper.find('span.excerpt').text()).toBe('Visible author')
    expect(wrapper.find(FormattedDate).exists()).toBe(true)
  })
})
