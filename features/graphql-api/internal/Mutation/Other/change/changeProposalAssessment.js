/* eslint-env jest */
import '../../../../_setupDB'

const ChangeProposalAssessmentMutation = /* GraphQL*/ `
  mutation ChangeProposalAssessmentMutation($input: ChangeProposalAssessmentInput!) {
    changeProposalAssessment(input: $input) {
      errorCode
      assessment {
        id
        body
        state
        officialResponse
        estimatedCost
        supervisor {
          id
          firstname
          lastname
        }
      }
    }
  }
`

const EvaluateProposalAssessmentMutation = /* GraphQL */ `
  mutation EvaluateProposalAssessmentMutation($input: EvaluateProposalAssessmentInput!) {
    evaluateProposalAssessment(input: $input) {
      errorCode
      assessment {
        id
        state
        estimatedCost
        body
        officialResponse
        supervisor {
          id
          firstname
          lastname
        }
      }
    }
  }
`

const BASE_ASSESSMENT = {
  body: 'Un elfe oserait aller sous terre alors qu’un nain ne le voudrait pas ?',
  officialResponse: 'Françaises, français, je vous ai compris !',
  estimatedCost: 1500,
}

const readAssessment = async id => {
  const { node } = await graphql(
    /* GraphQL */ `
      query ReadAssessment($id: ID!) {
        node(id: $id) {
          ... on Proposal {
            assessment {
              id
              state
              body
              estimatedCost
              officialResponse
              supervisor {
                id
                firstname
                lastname
              }
            }
          }
        }
      }
    `,
    { id },
    'internal_supervisor',
  )
  return node.assessment
}

/**
 * @jest-status compliant
 * @jest-reason Checks the mutation result and re-reads the supervisor's assessment after each write attempt.
 */
describe('supervisor assessment drafts', () => {
  it('creates a draft when the assigned proposal has no assessment', async () => {
    const proposalId = toGlobalId('Proposal', 'assignedProposals122')
    expect(await readAssessment(proposalId)).toBeNull()

    const { changeProposalAssessment } = await graphql(
      ChangeProposalAssessmentMutation,
      { input: { proposalId } },
      'internal_supervisor',
    )

    expect(changeProposalAssessment.errorCode).toBeNull()
    expect(changeProposalAssessment.assessment).toMatchObject({
      id: expect.any(String),
      state: 'IN_PROGRESS',
      body: null,
      estimatedCost: null,
      officialResponse: null,
      supervisor: { id: toGlobalId('User', 'userSupervisor'), firstname: 'supervisor', lastname: 'supervisor' },
    })
    expect(await readAssessment(proposalId)).toEqual(changeProposalAssessment.assessment)
  })

  it('preserves a completed assessment when a draft arrives late', async () => {
    const proposalId = toGlobalId('Proposal', 'proposal110')
    const before = await readAssessment(proposalId)
    expect(before.state).toBe('UNFAVOURABLE')

    const { changeProposalAssessment } = await graphql(
      ChangeProposalAssessmentMutation,
      { input: { proposalId, ...BASE_ASSESSMENT } },
      'internal_supervisor',
    )

    expect(changeProposalAssessment).toEqual({ assessment: null, errorCode: 'INVALID_FORM' })
    expect(await readAssessment(proposalId)).toEqual(before)
  })
})

/**
 * @jest-status non-compliant
 * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
 */
describe('mutations.changeProposalAssessment', () => {
  it('should modify the specified proposal assessment.', async () => {
    const changeAssessment = await graphql(
      ChangeProposalAssessmentMutation,
      {
        input: { ...BASE_ASSESSMENT, proposalId: 'UHJvcG9zYWw6cHJvcG9zYWwxMDk=' },
      },
      'internal_supervisor',
    )
    expect(changeAssessment).toMatchSnapshot({
      changeProposalAssessment: {
        assessment: {
          id: expect.any(String),
        },
      },
    })
  })

  it('should evaluate the proposal assessment', async () => {
    const evaluateAssessment = await graphql(
      EvaluateProposalAssessmentMutation,
      {
        input: {
          ...BASE_ASSESSMENT,
          proposalId: 'UHJvcG9zYWw6cHJvcG9zYWwxMDk=',
          decision: 'FAVOURABLE',
        },
      },
      'internal_supervisor',
    )
    expect(evaluateAssessment).toMatchSnapshot({
      evaluateProposalAssessment: {
        assessment: {
          id: expect.any(String),
        },
      },
    })
  })

  it('should not change the proposal assessment if the user is not assigned to.', async () => {
    const changeAssessmentNotAssigned = await graphql(
      ChangeProposalAssessmentMutation,
      {
        input: { ...BASE_ASSESSMENT, proposalId: 'UHJvcG9zYWw6cHJvcG9zYWwxMDk=' },
      },
      'internal_user',
    )
    expect(changeAssessmentNotAssigned).toMatchSnapshot()
  })
})

/**
 * @jest-status non-compliant
 * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
 */
describe('mutations.evaluateProposalAssessment', () => {
  it('should evaluate the proposal assessment when authenticated as supervisor', async () => {
    const evaluateAssessment = await graphql(
      EvaluateProposalAssessmentMutation,
      {
        input: {
          ...BASE_ASSESSMENT,
          proposalId: 'UHJvcG9zYWw6cHJvcG9zYWwxMDk=',
          decision: 'FAVOURABLE',
        },
      },
      'internal_supervisor',
    )
    expect(evaluateAssessment).toMatchSnapshot({
      evaluateProposalAssessment: {
        assessment: {
          id: expect.any(String),
        },
      },
    })
  })

  it('should not modify the proposal assessment state value when authenticated as a user', async () => {
    const evaluateAssessmentNotAssigned = await graphql(
      EvaluateProposalAssessmentMutation,
      {
        input: {
          ...BASE_ASSESSMENT,
          proposalId: 'UHJvcG9zYWw6cHJvcG9zYWwxMDk=',
          decision: 'UNFAVOURABLE',
        },
      },
      'internal_user',
    )
    expect(evaluateAssessmentNotAssigned).toMatchSnapshot()
  })
})
