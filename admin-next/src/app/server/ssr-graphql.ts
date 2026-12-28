// eslint-disable-next-line import/no-unresolved
import 'server-only'
import gql from 'graphql-tag'
import { print } from 'graphql/language/printer'
import { ConcreteRequest, GraphQLTaggedNode } from 'relay-runtime'
import { headers } from 'next/headers'
import nodeFetch from 'node-fetch'
import { createHeaders } from '@utils/fetch'
import { getEnv } from 'config'

export const ssrGraphql = async <T>(
  request: GraphQLTaggedNode,
  variables?: unknown,
  cookieHeader?: string,
): Promise<T> => {
  const host = headers().get('host')
  const env = getEnv(host)
  const endpoint = env === 'prod' ? 'http://127.0.0.1/graphql/internal' : 'http://application:8080/graphql/internal'
  const artifact = request as ConcreteRequest & { default?: ConcreteRequest }
  const response = await nodeFetch(endpoint, {
    method: 'POST',
    headers: createHeaders({
      ...(cookieHeader ? { Cookie: cookieHeader } : {}),
      ...(host ? { Host: host } : {}),
    }),
    body: JSON.stringify({ query: print(gql((artifact.default ?? artifact).params.text)), variables }),
  })

  if (!response.ok) throw new Error(response.statusText)

  return (await response.json()).data
}
