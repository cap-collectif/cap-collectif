/* eslint-env jest */
import React from 'react'
import { shallow } from 'enzyme'
import { QueryRenderer } from 'react-relay'
import { getRequest } from 'relay-runtime'
import { ProposalPage } from './ProposalPage'
import { disableFeatureFlags } from '~/testUtils'

jest.mock('react-router-dom', () => ({
  ...jest.requireActual('react-router-dom'),
  useParams: () => ({ proposalSlug: 'proposal-titre' }),
  useLocation: () => ({ state: {} }),
}))

/**
 * @jest-status legacy
 * @jest-reason Uses the historical Enzyme renderer and component-tree or instance assertions instead of
 * public DOM behavior.
 */
describe('<ProposalPage />', () => {
  const props = {
    proposalSlug: 'proposal-titre',
    currentVotableStepId: 'stepid',
    isAuthenticated: false,
    platformLocale: 'fr-FR',
  }
  afterEach(() => {
    disableFeatureFlags()
  })
  it('loads the proposal and its votable step for a signed-out visitor', () => {
    const renderer = shallow(<ProposalPage {...props} />).find(QueryRenderer)

    expect(getRequest(renderer.prop('query')).params.name).toBe('ProposalPageQuery')
    expect(renderer.prop('fetchPolicy')).toBe('store-and-network')
    expect(renderer.prop('variables')).toEqual({
      proposalSlug: 'proposal-titre',
      hasVotableStep: true,
      stepId: 'stepid',
      isAuthenticated: false,
      proposalRevisionsEnabled: false,
      participantToken: undefined,
      emailToken: null,
    })
  })
})
