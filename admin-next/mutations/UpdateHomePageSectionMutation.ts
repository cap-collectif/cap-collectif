import { graphql } from 'react-relay'
import commitMutation from './commitMutation'
import { environment } from 'utils/relay-environement'
import { GraphQLTaggedNode } from 'relay-runtime'
import type {
  UpdateHomePageSectionMutation,
  UpdateHomePageSectionMutation$data,
  UpdateHomePageSectionMutation$variables,
} from '@relay/UpdateHomePageSectionMutation.graphql'

const mutation = graphql`
  mutation UpdateHomePageSectionMutation($input: UpdateHomePageSectionInput!) {
    updateHomePageSection(input: $input) {
      homePageSection {
        id
        ...HomePageSectionItem_section
      }
      errorCode
    }
  }
` as GraphQLTaggedNode

const commit = (variables: UpdateHomePageSectionMutation$variables): Promise<UpdateHomePageSectionMutation$data> =>
  commitMutation<UpdateHomePageSectionMutation>(environment, {
    mutation,
    variables,
  })

export default { commit }
