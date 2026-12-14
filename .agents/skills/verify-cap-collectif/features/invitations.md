# Invite users and join an organization

An administrator can send invitations and invitees can create an account or join an organization using the link.

## Sub-features

- `invite-send` adds an invitation and can relaunch or cancel it.
- `invite-register` creates an account from a valid invitation.
- `invite-organization` grants membership to the invited account.

## How to get to it (user POV)

- From the admin sidebar choose Invitations, or open `/admin-next/invite`.
- Open the invitation email link at `/invitation?token=…` for account creation or `/invitation/organization/…` for organization membership.

## Driving it with Cypress

Use a disposable stack with invitation fixtures. Organization acceptance requires the `organizations` flag and the exact invited fixture account.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/backOffice/invitation/userInvite.cy.ts`. Send through the invitation dialog and require `InviteUserMutation` and a success toast. Use the existing tests for CSV validation, relaunch and cancellation.
- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/invitation/invitation.cy.ts,e2e/frontOffice/invitation/organizationInvitation.cy.ts`. A valid account invite brings the new username to the homepage. A valid organization invite takes the correct account to `/admin-next/projects`. The wrong signed-in account sees `invalid-token`.

## Gotchas

- Invitation acceptance consumes the link. Restore fixtures between journeys and keep tokens out of evidence. A public account invitation can work while ordinary registration is disabled.
