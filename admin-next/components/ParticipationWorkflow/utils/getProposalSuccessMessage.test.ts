import { getProposalSuccessMessage } from './getProposalSuccessMessage'

describe('proposal submission confirmation', () => {
  it.each(['PETITION', 'PROPOSAL', 'QUESTION', 'INTERPELLATION'])('announces prior moderation for a %s', objectType => {
    expect(getProposalSuccessMessage({ publicationStatus: 'MODERATED', form: { objectType } }, 'default')).toBe(
      `front.contribution.${objectType.toLowerCase()}.create.awaiting-moderation`,
    )
  })

  it.each(['PUBLISHED', 'DRAFT', 'UNPUBLISHED'])(
    'retains the existing confirmation for status %s',
    publicationStatus => {
      expect(getProposalSuccessMessage({ publicationStatus, form: { objectType: 'PETITION' } }, 'default')).toBe(
        'default',
      )
    },
  )

  it('retains the generic confirmation for non-proposal contributions', () => {
    expect(getProposalSuccessMessage(null, 'your-participation-is-confirmed')).toBe('your-participation-is-confirmed')
  })
})
