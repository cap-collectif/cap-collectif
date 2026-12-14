# Publish, import and review events

Administrators can maintain event listings, review a visitor proposal and export the guest list.

## Sub-features

- Create and reopen a localized event with a registration limit.
- Import fixture events from CSV.
- Review a pending event and confirm the review comment.
- Download registrations for an eligible event.

## How to get to it (user POV)

- Open Content → Events at `/admin-next/events`. New and edit open `/admin-next/event`, with `?id=…` for existing events.

## Driving it with Cypress and Playwright

Use a disposable stack with administrator and super-administrator fixtures. The existing suite enables `multilangue`.

- Run `yarn cy:run --browser chrome --spec e2e/backOffice/event/eventAdminPage.cy.ts` from `cypress/`. Save the event, wait for `AddEventMutation` and `EventFormWrapperQuery`, and reopen to check title and registration cap. Import `fixtures/events_to_import.csv` through the event list and check the preview and `AddEventsMutation`.
- Review a waiting event, reopen it and confirm the review comment. Compare allowed editing by role. For an eligible registered fixture event, choose Download from its row and confirm the CSV header and fixture row count.

## Gotchas

- Use synthetic registrations and retain only sanitized export evidence. A registration-disabled event will not expose the download action.
