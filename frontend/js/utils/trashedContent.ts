type TrashableContent = {
  readonly trashed?: boolean | null
  readonly trashedStatus?: string | null
}

// A content moved to the trash with the "hidden content" option must not expose
// what its author published (title, illustration) nor who its author is.
export const isTrashedContentHidden = (content: TrashableContent | null | undefined): boolean =>
  !!content?.trashed && content.trashedStatus === 'INVISIBLE'
