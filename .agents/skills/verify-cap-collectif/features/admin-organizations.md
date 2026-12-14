# Create and configure organizations

Administrators can create organizations and edit their details. Authorized organization staff can manage member invitations.

## Sub-features

- Create or find an organization and edit its name or description.
- Preview its public profile.
- Invite a fixture member and check the pending row and role.

## How to get to it (user POV)

- Open `/admin-next/organizations`, choose Create organization or Manage on a result, and open the settings route under `/admin-next/organization-config/…`.

## Driving it with Playwright

Use a disposable stack with `organizations` enabled and a fixture administrator. Use distinct fixture accounts for admin and prospective member.

- Wait for `organizationsQuery`, use Create organization, edit its name in `#title` and save. Reopen from the list and check the stored title. Follow Preview to check the same title on the public profile.
- From Members, invite the fixture account with a chosen role. Reopen the organization and verify the pending invitation and role. Use [the invitation journey](invitations.md) for acceptance.

## Gotchas

- The members form distinguishes a pending invitation from a member. For invitation-only verification, record the row and omit tokens. See the [organization settings page](../../../../admin-next/pages/admin-next/organization-config/[orgId].tsx).
