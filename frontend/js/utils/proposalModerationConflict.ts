export type ProposalModerationConflict = {
  id: string
  values?: Record<string, string>
}

type StoredProposalModerationConflict = {
  proposalAdminUrl: string
  conflict: ProposalModerationConflict
}

const storageKey = 'proposal-moderation-conflict'

const toPathname = (url: string) => new URL(url, window.location.origin).pathname

export const storeProposalModerationConflict = (proposalAdminUrl: string, conflict: ProposalModerationConflict) => {
  window.sessionStorage.setItem(storageKey, JSON.stringify({ proposalAdminUrl, conflict }))
}

export const consumeProposalModerationConflict = (proposalAdminUrl: string): ProposalModerationConflict | null => {
  const stored = window.sessionStorage.getItem(storageKey)
  if (!stored) return null

  try {
    const conflict = JSON.parse(stored) as StoredProposalModerationConflict
    if (toPathname(conflict.proposalAdminUrl) !== toPathname(proposalAdminUrl)) return null

    window.sessionStorage.removeItem(storageKey)
    return conflict.conflict
  } catch {
    window.sessionStorage.removeItem(storageKey)
    return null
  }
}
