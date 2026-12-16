import { graphql } from 'react-relay'
import commitMutation from './commitMutation'
import { environment } from 'utils/relay-environement'
import { GraphQLTaggedNode } from 'relay-runtime'
import type {
  DeleteHomePageSectionMutation,
  DeleteHomePageSectionMutation$data,
  DeleteHomePageSectionMutation$variables,
} from '@relay/DeleteHomePageSectionMutation.graphql'

const mutation = graphql`
  mutation DeleteHomePageSectionMutation($input: DeleteHomePageSectionInput!, $connections: [ID!]!) {
    deleteHomePageSection(input: $input) {
      deletedHomePageSectionId @deleteEdge(connections: $connections)
      errorCode
    }
  }
` as GraphQLTaggedNode

const commit = (variables: DeleteHomePageSectionMutation$variables): Promise<DeleteHomePageSectionMutation$data> =>
  commitMutation<DeleteHomePageSectionMutation>(environment, {
    mutation,
    variables,
  })

export default { commit }
