import { graphql } from 'react-relay'
import { GraphQLTaggedNode } from 'relay-runtime'
import type {
  UpdateHomePageProjectsSectionConfigurationMutation,
  UpdateHomePageProjectsSectionConfigurationMutation$data,
  UpdateHomePageProjectsSectionConfigurationMutation$variables,
} from '@relay/UpdateHomePageProjectsSectionConfigurationMutation.graphql'
import { environment } from 'utils/relay-environement'
import commitMutation from './commitMutation'

const mutation = graphql`
  mutation UpdateHomePageProjectsSectionConfigurationMutation(
    $input: UpdateHomePageProjectsSectionConfigurationInput!
  ) {
    updateHomePageProjectsSectionConfiguration(input: $input) {
      errorCode
      homePageProjectsSectionConfiguration {
        id
        position
        displayMode
        nbObjects
        enabled
        translations {
          locale
          title
          teaser
        }
        projects {
          edges {
            node {
              ...ProjectsSectionProjectCard_project
            }
          }
        }
      }
    }
  }
` as GraphQLTaggedNode

const commit = (
  variables: UpdateHomePageProjectsSectionConfigurationMutation$variables,
): Promise<UpdateHomePageProjectsSectionConfigurationMutation$data> =>
  commitMutation<UpdateHomePageProjectsSectionConfigurationMutation>(environment, { mutation, variables })

export default { commit }
