import { graphql } from 'react-relay'
import commitMutation from './commitMutation'
import { environment } from 'utils/relay-environement'
import { GraphQLTaggedNode } from 'relay-runtime'
import type {
  CreateHomePageSectionMutation,
  CreateHomePageSectionMutation$data,
  CreateHomePageSectionMutation$variables,
} from '@relay/CreateHomePageSectionMutation.graphql'

const mutation = graphql`
  mutation CreateHomePageSectionMutation($input: CreateHomePageSectionInput!) {
    createHomePageSection(input: $input) {
      homePageSection {
        id
      }
      errorCode
    }
  }
` as GraphQLTaggedNode

const commit = (variables: CreateHomePageSectionMutation$variables): Promise<CreateHomePageSectionMutation$data> =>
  commitMutation<CreateHomePageSectionMutation>(environment, {
    mutation,
    variables,
  })

export default { commit }
