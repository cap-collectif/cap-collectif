import { getBreadcrumbProposalTitle } from './ProposalPageLogic'

/**
 * @jest-status compliant
 * @jest-reason Verifies the public breadcrumb never exposes the title of hidden trashed content.
 */
describe('getBreadcrumbProposalTitle', () => {
  const formatMessage = jest.fn(({ id }) => (id === 'global.anonymous' ? 'Anonymous' : id))

  it('replaces a hidden trashed proposal title with the anonymous Loco label', () => {
    expect(getBreadcrumbProposalTitle(true, 'Secret proposal', formatMessage)).toBe('Anonymous')
    expect(formatMessage).toHaveBeenCalledWith({ id: 'global.anonymous' })
  })

  it('preserves normal proposal titles', () => {
    expect(getBreadcrumbProposalTitle(false, 'Visible proposal', formatMessage)).toBe('Visible proposal')
  })
})
