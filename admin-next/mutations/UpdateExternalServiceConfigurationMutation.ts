import { graphql } from 'react-relay'
import { GraphQLTaggedNode, RecordSourceSelectorProxy } from 'relay-runtime'
import type {
  UpdateExternalServiceConfigurationMutation,
  UpdateExternalServiceConfigurationMutation$data,
  UpdateExternalServiceConfigurationMutation$variables,
} from '@relay/UpdateExternalServiceConfigurationMutation.graphql'
import { environment } from '@utils/relay-environement'
import commitMutation from './commitMutation'

const mutation = graphql`
  mutation UpdateExternalServiceConfigurationMutation($input: UpdateExternalServiceConfigurationInput!) {
    updateExternalServiceConfiguration(input: $input) {
      error
      externalServiceConfiguration {
        value
      }
    }
  }
` as GraphQLTaggedNode

// The configuration has no id: its record under Query is updated by hand
const setConfigurationValue = (
  store: RecordSourceSelectorProxy,
  type: UpdateExternalServiceConfigurationMutation$variables['input']['type'],
  value: string,
) => {
  store.getRoot().getLinkedRecord('externalServiceConfiguration', { type })?.setValue(value, 'value')
}

const commit = (
  variables: UpdateExternalServiceConfigurationMutation$variables,
): Promise<UpdateExternalServiceConfigurationMutation$data> =>
  commitMutation<UpdateExternalServiceConfigurationMutation>(environment, {
    mutation,
    variables,
    optimisticUpdater: store => setConfigurationValue(store, variables.input.type, variables.input.value),
    updater: store => {
      const payload = store.getRootField('updateExternalServiceConfiguration')
      if (!payload || payload.getValue('error')) return
      const value = payload.getLinkedRecord('externalServiceConfiguration')?.getValue('value')
      if (typeof value === 'string') setConfigurationValue(store, variables.input.type, value)
    },
  })

export default { commit }
