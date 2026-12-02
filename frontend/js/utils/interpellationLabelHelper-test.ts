import {
  getProposalLabelByType,
  getVotePageLabelByType,
  isInterpellationContextFromProposal,
  isInterpellationContextFromStep,
} from './interpellationLabelHelper'

/**
 * @jest-status compliant
 * @jest-reason Checks interpellation behavior independently of the translated project type title.
 */
describe('Interpellation project type', () => {
  it.each(['Interpellation', 'Citizen petition', 'project.types.interpellation'])(
    'uses the slug when the title is %s',
    title => {
      const context = {
        project: { type: { slug: 'interpellation', title } },
        form: { objectType: 'PROPOSAL' as const },
      }
      expect(isInterpellationContextFromProposal(context)).toBe(true)
      expect(isInterpellationContextFromStep(context)).toBe(true)
    },
  )

  it('does not infer an interpellation from its title or another contribution type', () => {
    const context = {
      project: { type: { slug: 'consultation', title: 'project.types.interpellation' } },
      form: { objectType: 'PROPOSAL' as const },
    }
    expect(isInterpellationContextFromProposal(context)).toBe(false)
    expect(isInterpellationContextFromStep(context)).toBe(false)
    expect(
      isInterpellationContextFromStep({
        project: { type: { slug: 'interpellation' } },
        form: { objectType: 'OPINION' },
      }),
    ).toBe(false)
    expect(isInterpellationContextFromProposal(null)).toBe(false)
  })

  it('selects support and submission labels by slug', () => {
    expect(getProposalLabelByType('interpellation', 'add')).toBe('interpellation.add')
    expect(getProposalLabelByType('consultation', 'add')).toBe('proposal.add')
    expect(getVotePageLabelByType('interpellation', 'project.votes.title')).toBe('project.supports.title')
    expect(getVotePageLabelByType('interpellation', 'project.votes.no_active_step')).toBe(
      'project.supports.no_active_step',
    )
    expect(getVotePageLabelByType('consultation', 'project.votes.title')).toBe('project.votes.title')
  })
})
