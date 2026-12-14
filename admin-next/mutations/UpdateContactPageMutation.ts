import { graphql } from 'react-relay'
import { GraphQLTaggedNode } from 'relay-runtime'
import type {
  UpdateContactPageMutation,
  UpdateContactPageMutation$data,
  UpdateContactPageMutation$variables,
} from '@relay/UpdateContactPageMutation.graphql'
import { environment } from '@utils/relay-environement'
import commitMutation from './commitMutation'

// Only nullable fields are selected: the payload only holds the fields sent in the input, and `title` is
// non-nullable in the payload type.
const mutation = graphql`
  mutation UpdateContactPageMutation($input: UpdateContactPageInput!) {
    updateContactPage(input: $input) {
      description
      metadescription
      picto {
        id
      }
    }
  }
` as GraphQLTaggedNode

const commit = (variables: UpdateContactPageMutation$variables): Promise<UpdateContactPageMutation$data> =>
  commitMutation<UpdateContactPageMutation>(environment, { mutation, variables })

export default { commit }
