type ProposalCardImageForm = {
  readonly usingIllustration: boolean
  readonly usingCategories: boolean
} | null

/**
 * "Image" property of the proposal cards, for every size and format.
 * The image block is shown when the proposal form has an illustration field or categories: a proposal without
 * an illustration then shows its category image, or a placeholder with the category icon and color.
 * Without either, the card has no image block nor placeholder.
 */
export const hasProposalCardImage = (form: ProposalCardImageForm | undefined): boolean =>
  !!form && (form.usingIllustration || form.usingCategories)
