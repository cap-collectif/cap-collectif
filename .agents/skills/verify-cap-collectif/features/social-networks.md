# Manage social networks

Administrators can add, edit and delete social network links from the back office.

## Sub-features

- `social-access` allows administrators and redirects an unauthorized project owner.
- `social-create` adds a link to the management list.
- `social-edit` persists the edited link title.
- `social-delete` removes the test link.

## How to get to it (user POV)

- As an administrator, choose Social networks from the administration sidebar or open `/admin-next/social-networks` directly.
- Use the create button, then the edit and delete controls on the new row.

## Driving it with Cypress

Preconditions are a disposable stack with the Next.js back office, administrator and project-owner fixtures.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/backOffice/socialNetwork/socialNetwork.cy.ts`. The project owner lands at `/admin-next/403` and the administrator receives `SocialNetworkListQuery` and sees the list.
- Use the spec's unique test title to find the created row. Capture the saved link and edited title in the list and verify the row is gone after deletion. If verifying persistence beyond the spec's built-in assertions, reload the list after saving and again after deletion.

## Gotchas

- This recipe changes global site settings in the fixture database. Use the existing spec's unique row and delete it or restore fixtures if the run fails after saving.
- The page manages social network links. The footer has a separate settings page at `/admin-next/footer-social-networks`.
