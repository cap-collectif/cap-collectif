import { graphql } from 'react-relay'
import { GraphQLTaggedNode } from 'relay-runtime'
import type {
  UpdateGlobalSettingsMutation,
  UpdateGlobalSettingsMutation$data,
  UpdateGlobalSettingsMutation$variables,
} from '@relay/UpdateGlobalSettingsMutation.graphql'
import { environment } from 'utils/relay-environement'
import commitMutation from './commitMutation'

const mutation = graphql`
  mutation UpdateGlobalSettingsMutation($input: UpdateGlobalSettingsInput!) {
    updateGlobalSettings(input: $input) {
      siteParameters {
        id
        value
        isEnabled
        translations {
          locale
          value
        }
      }
      errorCode
    }
  }
` as GraphQLTaggedNode

const commit = (variables: UpdateGlobalSettingsMutation$variables): Promise<UpdateGlobalSettingsMutation$data> =>
  commitMutation<UpdateGlobalSettingsMutation>(environment, { mutation, variables })

export default { commit }
