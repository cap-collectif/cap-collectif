// eslint-disable-next-line import/no-unresolved
import 'server-only'
import gql from 'graphql-tag'
import { print } from 'graphql/language/printer'
import { ConcreteRequest, GraphQLTaggedNode } from 'relay-runtime'
import { cookies, headers } from 'next/headers'
import nodeFetch from 'node-fetch'
import { Locale } from 'types'
import { createHeaders } from '@utils/fetch'
import { formatCookiesForServer } from '@shared/utils/cookies'
import { getRequestLocale } from './request-locale'
import { getEnv } from 'config'

type SsrGraphqlWithLocaleOptions = {
  locale?: Locale
}

export const ssrGraphqlWithLocale = async <T, U = any>(
  request: GraphQLTaggedNode,
  variables?: U,
  options: SsrGraphqlWithLocaleOptions = {},
): Promise<T> => {
  const locale = options.locale ?? getRequestLocale()
  const cookieStore = cookies()
  const cookieHeader = formatCookiesForServer(cookieStore, { locale })
  const host = headers().get('host')
  const env = getEnv(host)
  const endpoint = env === 'prod' ? 'http://127.0.0.1/graphql/internal' : 'http://application:8080/graphql/internal'
  const artifact = request as ConcreteRequest & { default?: ConcreteRequest }
  const response = await nodeFetch(endpoint, {
    method: 'POST',
    headers: createHeaders({
      Cookie: cookieHeader,
      ...(host ? { Host: host } : {}),
    }),
    body: JSON.stringify({ query: print(gql((artifact.default ?? artifact).params.text)), variables }),
  })

  if (!response.ok) throw new Error(response.statusText)

  return (await response.json()).data
}
