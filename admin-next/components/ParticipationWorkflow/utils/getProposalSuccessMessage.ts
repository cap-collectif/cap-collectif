import { getContributionObjectTypeTranslationKey } from '@shared/constants/proposalStepObjectType'

export const getProposalSuccessMessage = (
  proposal: { publicationStatus?: string | null; form?: { objectType?: string | null } | null } | null | undefined,
  fallback: string,
) =>
  proposal?.publicationStatus === 'MODERATED'
    ? `front.contribution.${getContributionObjectTypeTranslationKey(
        proposal.form?.objectType,
      )}.create.awaiting-moderation`
    : fallback
