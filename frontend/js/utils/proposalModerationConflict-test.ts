import {
  consumeProposalModerationConflict,
  storeProposalModerationConflict,
} from './proposalModerationConflict'

describe('proposal moderation conflict storage', () => {
  const proposalUrl = 'https://capco.dev/admin/capco/app/proposal/proposal1/edit?_locale=fr-FR'
  const conflict = {
    id: 'admin.proposal.moderation.already-moderated',
    values: {
      administrator: 'admin',
      date: '25/11/2026',
      time: '15:00',
    },
  }

  afterEach(() => window.sessionStorage.clear())

  it('hands the conflict to the refreshed proposal page only', () => {
    storeProposalModerationConflict(proposalUrl, conflict)

    expect(consumeProposalModerationConflict(proposalUrl)).toEqual(conflict)
    expect(consumeProposalModerationConflict(proposalUrl)).toBeNull()
  })

  it('does not consume a conflict intended for another proposal page', () => {
    storeProposalModerationConflict(proposalUrl, conflict)

    expect(consumeProposalModerationConflict('https://capco.dev/admin/capco/app/proposal/proposal2/edit')).toBeNull()
    expect(consumeProposalModerationConflict(proposalUrl)).toEqual(conflict)
  })
})
