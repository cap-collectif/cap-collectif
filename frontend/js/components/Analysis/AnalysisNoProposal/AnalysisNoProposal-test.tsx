/* eslint-env jest */
import * as React from 'react'
import { shallow } from 'enzyme'
import { FormattedMessage } from 'react-intl'

jest.mock('react-intl', () => ({
  ...jest.requireActual('react-intl'),
  useIntl: () => ({ formatMessage: ({ id }) => id }),
}))

import AnalysisNoProposal from './AnalysisNoProposal'

/**
 * @jest-status compliant
 * @jest-reason Guards the empty state rendered by the Contributions filter.
 */
describe('<AnalysisNoProposal />', () => {
  it('renders the pending moderation empty state', () => {
    const wrapper = shallow(<AnalysisNoProposal state="TO_MODERATE">No proposal to moderate</AnalysisNoProposal>)

    expect(wrapper.find(FormattedMessage).prop('id')).toBe('front.proposal.awaiting-moderation.empty')
  })
})
