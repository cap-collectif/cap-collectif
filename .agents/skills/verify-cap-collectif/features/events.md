# Register for an event

Visitors can find an event open for registration, register and see confirmation.

## Sub-features

- `event-find` opens and filters the public event list.
- `event-register-anonymous` submits a name, email and consent.
- `event-register-signed-in` registers in one click and shows the option to unregister.
- `event-register-duplicate` rejects a repeated email.

## How to get to it (user POV)

- Open `/events` from the public navigation and choose the event card, or visit `/events/event-with-registrations`.
- On the event detail, choose Register and complete the form if prompted.

## Driving it with Cypress

Preconditions are disposable test data, the `calendar` flag and the seeded event with registration open. The specs declare their own flags.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/event/eventsList.cy.ts` for discovery. The title field is `#event-search-input`. After `EventRefetchRefetchQuery`, a search for `without` returns the single `Event without registrations` preview.
- Run `yarn cy:run --browser chrome --spec e2e/frontOffice/event/eventRegistration.cy.ts` for the event detail and submission. The spec checks `EventPageQuery`, uses the Register control and checks the success message. The signed-in case also shows Unsubscribe. The anonymous duplicate case revisits the event and expects a visible `#email-error`, confirming the earlier registration was retained.

## Gotchas

- An HTTP 200 response for the events shell can still leave the main area empty if `EventListPageQuery` fails.
- Use fixture accounts and emails. The anonymous tests write an event registration. Restore test data between fixture journeys and after the last write if the spec's clean-up hook did not run.
