import { graphql } from 'react-relay'
import { GraphQLTaggedNode } from 'relay-runtime'
import type {
  DeleteSenderEmailDomainMutation,
  DeleteSenderEmailDomainMutation$data,
  DeleteSenderEmailDomainMutation$variables,
} from '@relay/DeleteSenderEmailDomainMutation.graphql'
import { environment } from '@utils/relay-environement'
import commitMutation from './commitMutation'

const mutation = graphql`
  mutation DeleteSenderEmailDomainMutation($input: DeleteSenderEmailDomainInput!) {
    deleteSenderEmailDomain(input: $input) {
      errorCode
      deletedId
    }
  }
` as GraphQLTaggedNode

const commit = (variables: DeleteSenderEmailDomainMutation$variables): Promise<DeleteSenderEmailDomainMutation$data> =>
  commitMutation<DeleteSenderEmailDomainMutation>(environment, {
    mutation,
    variables,
    // `senderEmailDomains` is a plain list on Query: remove the deleted domain from it
    updater: store => {
      const payload = store.getRootField('deleteSenderEmailDomain')
      if (!payload || payload.getValue('errorCode')) return
      const deletedId = payload.getValue('deletedId')
      if (!deletedId) return
      const root = store.getRoot()
      root.setLinkedRecords(
        (root.getLinkedRecords('senderEmailDomains') ?? []).filter(
          senderEmailDomain => senderEmailDomain?.getValue('id') !== deletedId,
        ),
        'senderEmailDomains',
      )
    },
  })

export default { commit }
