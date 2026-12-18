import { createContext, useContext } from 'react'
import { fetchQuery, graphql, useRelayEnvironment } from 'react-relay'
import type { useValidateParticipantEmailQuery } from '@relay/useValidateParticipantEmailQuery.graphql'

const query = graphql`
  query useValidateParticipantEmailQuery($email: Email!) {
    isParticipantEmailAllowed(email: $email)
  }
`

export const ParticipantEmailValidationContext = createContext<((email: string) => Promise<boolean>) | null>(null)

export function useValidateParticipantEmail() {
  const environment = useRelayEnvironment()
  const validateOnServer = useContext(ParticipantEmailValidationContext)
  if (validateOnServer) return validateOnServer

  return async (email: string): Promise<boolean> => {
    const response = await fetchQuery<useValidateParticipantEmailQuery>(environment, query, { email }).toPromise()
    if (typeof response?.isParticipantEmailAllowed !== 'boolean') {
      throw new Error('Missing participant email validation result')
    }

    return response.isParticipantEmailAllowed
  }
}
