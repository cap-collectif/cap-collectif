# Propose and discuss an event

Visitors can propose events when enabled, comment on event details and view the event's review or cancellation state.

## Sub-features

- Propose an event and check its pending review state.
- Comment on an event.
- Export registrations as the eligible event author.

## How to get to it (user POV)

- Open `/events` and choose Create event. For discussion open `/events/event-with-registrations`.
- On an approved event owned by the fixture user, choose Download registrations in its quick actions.

## Driving it with Cypress

Use the disposable event fixtures and `allow_users_to_propose_events` for event submission.

- Run `yarn cy:run --browser chrome --spec e2e/frontOffice/event/eventPage.cy.ts` from `cypress/`. Verify `#btn-create-event` and the signed-out login prompt. Submit as a fixture member and check `AddEventMutation` and the pending review state on `/events/my-event`.
- Submit an event comment through `#CommentForm` and expect the new text in `#CommentListViewPaginated` after `AddCommentMutation`. For an approved owned event verify `#download-event-registration` returns a CSV attachment.

## Gotchas

- Capture a CSV header or metadata using synthetic data, without retaining registered people's information. The author export differs from general site exports.
