/* eslint-env jest */
import * as React from 'react'
import { mount } from 'enzyme'
import { IntlProvider } from 'react-intl'
import { VoteStepPageCollectButton } from './VoteStepPageCollectButton'

describe('VoteStepPageCollectButton', () => {
  it('opens the proposal form for an anonymous participant', () => {
    const onOpen = jest.fn()
    const wrapper = mount(
      <IntlProvider locale="fr" messages={{ 'proposal.add': 'Déposer une proposition' }}>
        <VoteStepPageCollectButton onOpen={onOpen} />
      </IntlProvider>,
    )

    wrapper.find('#add-proposal').first().simulate('click')

    expect(onOpen).toHaveBeenCalledTimes(1)
  })
})
