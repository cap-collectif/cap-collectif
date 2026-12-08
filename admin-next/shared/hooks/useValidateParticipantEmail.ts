import { fetchQuery, graphql, useRelayEnvironment } from 'react-relay'
import type { useValidateParticipantEmailQuery } from '@relay/useValidateParticipantEmailQuery.graphql'

const query = graphql`
  query useValidateParticipantEmailQuery($email: Email!) {
    isParticipantEmailAllowed(email: $email)
  }
`

export function useValidateParticipantEmail() {
  const environment = useRelayEnvironment()

  return async (email: string): Promise<boolean> => {
    const response = await fetchQuery<useValidateParticipantEmailQuery>(environment, query, { email }).toPromise()
    if (typeof response?.isParticipantEmailAllowed !== 'boolean') {
      throw new Error('Missing participant email validation result')
    }

    return response.isParticipantEmailAllowed
  }
}
