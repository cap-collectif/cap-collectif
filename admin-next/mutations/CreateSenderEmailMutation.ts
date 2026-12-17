import { graphql } from 'react-relay'
import { GraphQLTaggedNode } from 'relay-runtime'
import type {
  CreateSenderEmailMutation,
  CreateSenderEmailMutation$data,
  CreateSenderEmailMutation$variables,
} from '@relay/CreateSenderEmailMutation.graphql'
import { environment } from '@utils/relay-environement'
import commitMutation from './commitMutation'

const mutation = graphql`
  mutation CreateSenderEmailMutation($input: CreateSenderEmailInput!) {
    createSenderEmail(input: $input) {
      errorCode
      senderEmail {
        id
        address
        isDefault
      }
    }
  }
` as GraphQLTaggedNode

const commit = (variables: CreateSenderEmailMutation$variables): Promise<CreateSenderEmailMutation$data> =>
  commitMutation<CreateSenderEmailMutation>(environment, {
    mutation,
    variables,
    // `senderEmails` is a plain list on Query, not a connection: append the created address to it
    updater: store => {
      const payload = store.getRootField('createSenderEmail')
      if (!payload || payload.getValue('errorCode')) return
      const senderEmail = payload.getLinkedRecord('senderEmail')
      if (!senderEmail) return
      const root = store.getRoot()
      root.setLinkedRecords([...(root.getLinkedRecords('senderEmails') ?? []), senderEmail], 'senderEmails')
    },
  })

export default { commit }
