import { graphql } from 'react-relay'
import commitMutation from './commitMutation'
import { environment } from 'utils/relay-environement'
import { GraphQLTaggedNode } from 'relay-runtime'
import type {
  MoveHomePageSectionMutation,
  MoveHomePageSectionMutation$data,
  MoveHomePageSectionMutation$variables,
} from '@relay/MoveHomePageSectionMutation.graphql'

const mutation = graphql`
  mutation MoveHomePageSectionMutation($input: MoveHomePageSectionInput!) {
    moveHomePageSection(input: $input) {
      homePageSection {
        id
        position
      }
      errorCode
    }
  }
` as GraphQLTaggedNode

const commit = (variables: MoveHomePageSectionMutation$variables): Promise<MoveHomePageSectionMutation$data> =>
  commitMutation<MoveHomePageSectionMutation>(environment, {
    mutation,
    variables,
  })

export default { commit }
