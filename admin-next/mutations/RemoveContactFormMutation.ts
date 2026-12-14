import { graphql } from 'react-relay'
import { GraphQLTaggedNode } from 'relay-runtime'
import type {
  RemoveContactFormMutation,
  RemoveContactFormMutation$data,
  RemoveContactFormMutation$variables,
} from '@relay/RemoveContactFormMutation.graphql'
import { environment } from '@utils/relay-environement'
import commitMutation from './commitMutation'

const mutation = graphql`
  mutation RemoveContactFormMutation($input: RemoveContactFormInput!) {
    removeContactForm(input: $input) {
      deletedContactFormId @deleteRecord
    }
  }
` as GraphQLTaggedNode

const commit = (variables: RemoveContactFormMutation$variables): Promise<RemoveContactFormMutation$data> =>
  commitMutation<RemoveContactFormMutation>(environment, { mutation, variables })

export default { commit }
