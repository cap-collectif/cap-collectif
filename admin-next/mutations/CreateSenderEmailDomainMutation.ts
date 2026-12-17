import { graphql } from 'react-relay'
import { GraphQLTaggedNode } from 'relay-runtime'
import type {
  CreateSenderEmailDomainMutation,
  CreateSenderEmailDomainMutation$data,
  CreateSenderEmailDomainMutation$variables,
} from '@relay/CreateSenderEmailDomainMutation.graphql'
import { environment } from '@utils/relay-environement'
import commitMutation from './commitMutation'

const mutation = graphql`
  mutation CreateSenderEmailDomainMutation($input: CreateSenderEmailDomainInput!) {
    createSenderEmailDomain(input: $input) {
      errorCode
      senderEmailDomain {
        id
        value
        service
        spfValidation
        dkimValidation
      }
    }
  }
` as GraphQLTaggedNode

const commit = (variables: CreateSenderEmailDomainMutation$variables): Promise<CreateSenderEmailDomainMutation$data> =>
  commitMutation<CreateSenderEmailDomainMutation>(environment, {
    mutation,
    variables,
    // `senderEmailDomains` is a plain list on Query, not a connection: append the created domain to it
    updater: store => {
      const payload = store.getRootField('createSenderEmailDomain')
      if (!payload || payload.getValue('errorCode')) return
      const senderEmailDomain = payload.getLinkedRecord('senderEmailDomain')
      if (!senderEmailDomain) return
      const root = store.getRoot()
      root.setLinkedRecords(
        [...(root.getLinkedRecords('senderEmailDomains') ?? []), senderEmailDomain],
        'senderEmailDomains',
      )
    },
  })

export default { commit }
