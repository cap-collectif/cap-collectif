/* eslint-env jest */
import * as React from 'react'
import { shallow } from 'enzyme'
import { QueryRenderer } from 'react-relay'
import { getRequest } from 'relay-runtime'
import { QuestionnaireStepPage } from './QuestionnaireStepPage'

/**
 * @jest-status legacy
 * @jest-reason Uses the historical Enzyme renderer and component-tree or instance assertions instead of
 * public DOM behavior.
 */
describe('<QuestionnaireStepPage />', () => {
  it.each([true, false])('loads the questionnaire with isAuthenticated=%s', isAuthenticated => {
    const renderer = shallow(
      <QuestionnaireStepPage initialQuestionnaireId="1" isAuthenticated={isAuthenticated} dispatch={jest.fn()} />,
    ).find(QueryRenderer)

    expect(getRequest(renderer.prop('query')).params.name).toBe('QuestionnaireStepPageQuery')
    expect(renderer.prop('fetchPolicy')).toBe('store-and-network')
    expect(renderer.prop('variables')).toEqual({
      id: '1',
      isAuthenticated,
      isNotAuthenticated: !isAuthenticated,
      anonymousRepliesIds: [],
      participantToken: undefined,
    })
  })
})
