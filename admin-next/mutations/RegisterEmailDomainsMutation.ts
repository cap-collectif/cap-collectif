import { graphql } from 'react-relay'
import { GraphQLTaggedNode } from 'relay-runtime'
import type {
  RegisterEmailDomainsMutation,
  RegisterEmailDomainsMutation$data,
  RegisterEmailDomainsMutation$variables,
} from '@relay/RegisterEmailDomainsMutation.graphql'
import { environment } from '@utils/relay-environement'
import commitMutation from './commitMutation'

// The domains sent replace the whole list of authorized domains
const mutation = graphql`
  mutation RegisterEmailDomainsMutation($input: RegisterEmailDomainsInput!) {
    registerEmailDomains(input: $input) {
      domains {
        id
        value
      }
    }
  }
` as GraphQLTaggedNode

const commit = (variables: RegisterEmailDomainsMutation$variables): Promise<RegisterEmailDomainsMutation$data> =>
  commitMutation<RegisterEmailDomainsMutation>(environment, { mutation, variables })

export default { commit }
