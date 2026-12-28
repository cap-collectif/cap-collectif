import { GraphQLTaggedNode } from 'relay-runtime'
import { cookies } from 'next/headers'
import { Locale } from 'types'
import { formatCookiesForServer } from '@shared/utils/cookies'
import { getRequestLocale } from './request-locale'
import { ssrGraphql } from './ssr-graphql'

type SsrGraphqlWithLocaleOptions = {
  locale?: Locale
}

export const ssrGraphqlWithLocale = async <T, U = any>(
  request: GraphQLTaggedNode,
  variables?: U,
  options: SsrGraphqlWithLocaleOptions = {},
): Promise<T> => {
  const locale = options.locale ?? (await getRequestLocale())
  return ssrGraphql<T>(request, variables, formatCookiesForServer(cookies(), { locale }))
}
