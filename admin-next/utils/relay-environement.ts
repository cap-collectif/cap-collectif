import { commitLocalUpdate } from 'react-relay'
import { Environment, Network, RecordSource, Store } from 'relay-runtime'
import executeFunction from 'network/executeFunction'
import { FeatureFlags } from '../types'

// @ts-ignore fixme
const network = Network.create(executeFunction)

const getDataID = (fieldValue: Record<string, unknown>, typeName: string) => {
  const id = fieldValue.id
  if ((typeName === 'SiteColor' || typeName === 'SiteImage') && typeof id === 'string') {
    return `${typeName}:${id}`
  }
  return typeof id === 'string' ? id : null
}

export const createRelayEnvironment = (relayNetwork = network) =>
  new Environment({ network: relayNetwork, store: new Store(new RecordSource()), getDataID })

export const environment = createRelayEnvironment()

const getEnvironment = (featureFlags: FeatureFlags, relayEnvironment = environment) => {
  commitLocalUpdate(relayEnvironment, storeProxy => {
    if (storeProxy.get(`client:root:featureFlags:shield_mode`) !== undefined) {
      // If features flags are already set, we don't need to do anything.
      return
    }
    const newFeatureFlagsRecords = Object.keys(featureFlags).map(key => {
      const enabled = featureFlags[key]
      const newRecord = storeProxy.create(`client:root:featureFlags:${key}`, 'FeatureFlag')
      newRecord.setValue(enabled, 'enabled')
      newRecord.setValue(key, 'type')
      return newRecord
    })
    storeProxy.getRoot().setLinkedRecords(newFeatureFlagsRecords, 'featureFlags')
  })

  return relayEnvironment
}

export default getEnvironment
