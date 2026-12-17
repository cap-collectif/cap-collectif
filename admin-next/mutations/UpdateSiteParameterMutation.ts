import { graphql } from 'react-relay'
import { GraphQLTaggedNode } from 'relay-runtime'
import type {
  UpdateSiteParameterMutation,
  UpdateSiteParameterMutation$data,
  UpdateSiteParameterMutation$variables,
} from '@relay/UpdateSiteParameterMutation.graphql'
import { environment } from '@utils/relay-environement'
import commitMutation from './commitMutation'

const mutation = graphql`
  mutation UpdateSiteParameterMutation($input: UpdateSiteParameterInput!) {
    updateSiteParameter(input: $input) {
      errorCode
      siteParameter {
        id
        value
      }
    }
  }
` as GraphQLTaggedNode

const commit = (variables: UpdateSiteParameterMutation$variables): Promise<UpdateSiteParameterMutation$data> =>
  commitMutation<UpdateSiteParameterMutation>(environment, { mutation, variables })

export default { commit }
