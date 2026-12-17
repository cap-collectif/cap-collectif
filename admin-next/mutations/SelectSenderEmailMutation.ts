import { graphql } from 'react-relay'
import { GraphQLTaggedNode } from 'relay-runtime'
import type {
  SelectSenderEmailMutation,
  SelectSenderEmailMutation$data,
  SelectSenderEmailMutation$variables,
} from '@relay/SelectSenderEmailMutation.graphql'
import { environment } from '@utils/relay-environement'
import commitMutation from './commitMutation'

const mutation = graphql`
  mutation SelectSenderEmailMutation($input: SelectSenderEmailInput!) {
    selectSenderEmail(input: $input) {
      errorCode
      senderEmail {
        id
        address
        isDefault
      }
    }
  }
` as GraphQLTaggedNode

const commit = (variables: SelectSenderEmailMutation$variables): Promise<SelectSenderEmailMutation$data> =>
  commitMutation<SelectSenderEmailMutation>(environment, {
    mutation,
    variables,
    // A single sender email is the default one: the previous default is unset
    updater: store => {
      const payload = store.getRootField('selectSenderEmail')
      if (!payload || payload.getValue('errorCode')) return
      const selectedId = payload.getLinkedRecord('senderEmail')?.getDataID()
      if (!selectedId) return
      store
        .getRoot()
        .getLinkedRecords('senderEmails')
        ?.forEach(senderEmail => senderEmail?.setValue(senderEmail.getDataID() === selectedId, 'isDefault'))
    },
  })

export default { commit }
