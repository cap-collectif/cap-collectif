import { graphql } from 'react-relay'
import { GraphQLTaggedNode } from 'relay-runtime'
import type {
  UpdateRegistrationFormCommunicationMutation,
  UpdateRegistrationFormCommunicationMutation$data,
  UpdateRegistrationFormCommunicationMutation$variables,
} from '@relay/UpdateRegistrationFormCommunicationMutation.graphql'
import { environment } from '@utils/relay-environement'
import commitMutation from './commitMutation'

const mutation = graphql`
  mutation UpdateRegistrationFormCommunicationMutation($input: UpdateRegistrationFormCommunicationInput!) {
    updateRegistrationFormCommunication(input: $input) {
      registrationForm {
        id
        topTextDisplayed
        bottomTextDisplayed
        topTextUsingJoditWysiwyg
        bottomTextUsingJoditWysiwyg
        translations {
          locale
          topText
          bottomText
        }
      }
    }
  }
` as GraphQLTaggedNode

const commit = (
  variables: UpdateRegistrationFormCommunicationMutation$variables,
): Promise<UpdateRegistrationFormCommunicationMutation$data> =>
  commitMutation<UpdateRegistrationFormCommunicationMutation>(environment, { mutation, variables })

export default { commit }
