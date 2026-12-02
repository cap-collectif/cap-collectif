/* eslint-env jest */
import * as React from 'react'
import { graphql, useLazyLoadQuery } from 'react-relay'
import { createMockEnvironment, MockPayloadGenerator } from 'relay-test-utils'
import ReactTestRenderer from 'react-test-renderer'
import { addsSupportForPortals, clearSupportForPortals, RelaySuspensFragmentTest } from '~/testUtils'
import { StepPageHeader } from './StepPageHeader'
import type { StepPageHeaderTestQuery } from '~relay/StepPageHeaderTestQuery.graphql'

/**
 * @jest-status legacy
 * @jest-reason Uses react-test-renderer or the historical Relay renderer instead of observing public DOM
 * behavior.
 */
describe('<StepPageHeader />', () => {
  let environment
  let mockResolvers
  let testComponentTree
  let TestStepPageHeader
  const defaultMockResolvers = {
    Node: () => ({
      title: 'I am a title',
      body: null,
      timeRange: {
        startAt: '2020-06-06',
        endAt: null,
      },
      state: 'OPENED',
      timeless: false,
      __typename: 'ConsultationStep',
    }),
  }
  const query = graphql`
    query StepPageHeaderTestQuery($stepId: ID = "stepId") @relay_test_operation {
      step: node(id: $stepId) {
        ...StepPageHeader_step
      }
    }
  `
  afterEach(() => {
    clearSupportForPortals()
  })
  beforeEach(() => {
    addsSupportForPortals()
    environment = createMockEnvironment()
    mockResolvers = defaultMockResolvers

    const TestRenderer = props => {
      const data = useLazyLoadQuery<StepPageHeaderTestQuery>(query, {})
      if (!data.step) return null
      return <StepPageHeader step={data.step} {...props} />
    }

    TestStepPageHeader = props => (
      <RelaySuspensFragmentTest environment={environment}>
        <TestRenderer {...props} />
      </RelaySuspensFragmentTest>
    )

    environment.mock.queueOperationResolver(operation => MockPayloadGenerator.generate(operation, mockResolvers))
  })
  it('should not render the timeline title', () => {
    testComponentTree = ReactTestRenderer.create(<TestStepPageHeader />)
    expect(testComponentTree.root.findAllByType('h2')).toHaveLength(0)
    expect(testComponentTree).toMatchSnapshot()
  })
  it('should render correctly a consultationStep with a description', () => {
    environment.mock.queueOperationResolver(operation =>
      MockPayloadGenerator.generate(operation, {
        Step: () => ({ ...defaultMockResolvers.Node(), body: 'Je suis la belle description' }),
      }),
    )
    testComponentTree = ReactTestRenderer.create(<TestStepPageHeader />)
    expect(testComponentTree).toMatchSnapshot()
  })
  it('should render correctly a selectionStep', () => {
    mockResolvers = {
      Node: () => ({ ...defaultMockResolvers.Node(), __typename: 'SelectionStep', voteThreshold: 1, votable: true }),
    }
    testComponentTree = ReactTestRenderer.create(<TestStepPageHeader />)
    expect(testComponentTree).toMatchSnapshot()
  })
  it('should render correctly a selectionStep with interpellation', () => {
    mockResolvers = {
      Node: () => ({
        ...defaultMockResolvers.Node(),
        __typename: 'SelectionStep',
        voteThreshold: 1,
        votable: true,
        form: {
          objectType: 'PROPOSAL',
        },
        project: {
          type: {
            title: 'Interpellation',
            slug: 'interpellation',
          },
        },
      }),
    }
    testComponentTree = ReactTestRenderer.create(<TestStepPageHeader />)
    expect(testComponentTree).toMatchSnapshot()
  })
  it('should render correctly a questionnaireStep', () => {
    environment.mock.queueOperationResolver(operation =>
      MockPayloadGenerator.generate(operation, {
        Step: () => ({ ...defaultMockResolvers.Step(), __typename: 'QuestionnaireStep' }),
      }),
    )
    testComponentTree = ReactTestRenderer.create(<TestStepPageHeader />)
    expect(testComponentTree).toMatchSnapshot()
  })
})
