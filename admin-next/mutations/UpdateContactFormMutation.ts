import { graphql } from 'react-relay'
import { GraphQLTaggedNode } from 'relay-runtime'
import type {
  UpdateContactFormMutation,
  UpdateContactFormMutation$data,
  UpdateContactFormMutation$variables,
} from '@relay/UpdateContactFormMutation.graphql'
import { environment } from '@utils/relay-environement'
import commitMutation from './commitMutation'

const mutation = graphql`
  mutation UpdateContactFormMutation($input: UpdateContactFormInput!) {
    updateContactForm(input: $input) {
      contactForm {
        id
        email
        bodyUsingJoditWysiwyg
        confidentialityUsingJoditWysiwyg
        translations {
          locale
          title
          body
          confidentiality
        }
      }
    }
  }
` as GraphQLTaggedNode

const commit = (variables: UpdateContactFormMutation$variables): Promise<UpdateContactFormMutation$data> =>
  commitMutation<UpdateContactFormMutation>(environment, { mutation, variables })

export default { commit }
