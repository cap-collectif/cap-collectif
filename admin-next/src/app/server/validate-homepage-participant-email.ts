'use server'

import emailQuery, { type useValidateParticipantEmailQuery$data } from '@relay/useValidateParticipantEmailQuery.graphql'
import { ssrGraphqlWithLocale } from './ssr-graphql-with-locale'

export async function validateHomepageParticipantEmail(email: string): Promise<boolean> {
  if (typeof email !== 'string') return false

  const data = await ssrGraphqlWithLocale<useValidateParticipantEmailQuery$data>(emailQuery, { email })
  if (typeof data?.isParticipantEmailAllowed !== 'boolean') {
    throw new Error('Missing participant email validation result')
  }

  return data.isParticipantEmailAllowed
}
