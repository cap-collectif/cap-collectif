import { graphql } from 'react-relay'
import { GraphQLTaggedNode } from 'relay-runtime'
import type {
  UpdateRegistrationFormQuestionsMutation,
  UpdateRegistrationFormQuestionsMutation$data,
  UpdateRegistrationFormQuestionsMutation$variables,
} from '@relay/UpdateRegistrationFormQuestionsMutation.graphql'
import { environment } from '@utils/relay-environement'
import commitMutation from './commitMutation'

// The saved questions are read back: the questions created by the form only have a temporary id until then
const mutation = graphql`
  mutation UpdateRegistrationFormQuestionsMutation($input: UpdateRegistrationFormQuestionsInput!) {
    updateRegistrationForm(input: $input) {
      registrationForm {
        id
        questions {
          id
          ...responsesHelper_adminQuestion @relay(mask: false)
        }
      }
    }
  }
` as GraphQLTaggedNode

const commit = (
  variables: UpdateRegistrationFormQuestionsMutation$variables,
): Promise<UpdateRegistrationFormQuestionsMutation$data> =>
  commitMutation<UpdateRegistrationFormQuestionsMutation>(environment, { mutation, variables })

export default { commit }
