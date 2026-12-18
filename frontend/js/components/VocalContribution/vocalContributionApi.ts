import AddVocalContributionMutation from '~/mutations/AddVocalContributionMutation'
import type { AddVocalContributionMutation$data } from '~relay/AddVocalContributionMutation.graphql'

import { getVocalMutationError, VocalContributionError } from './vocalContributionUpload'

export * from './vocalContributionUpload'

export type AddVocalContributionPayload = NonNullable<AddVocalContributionMutation$data['addVocalContribution']>

/** Attaches the uploaded vocal to the viewer or the participant and tells whether requirements are missing. */
export const addVocalContribution = async (
  vocalId: string,
  participantToken: string | null,
): Promise<AddVocalContributionPayload> => {
  try {
    const response = await AddVocalContributionMutation.commit({ input: { vocalId, participantToken } })
    if (!response.addVocalContribution) throw new VocalContributionError('UNKNOWN', response)
    return response.addVocalContribution
  } catch (error) {
    throw getVocalMutationError(error)
  }
}
