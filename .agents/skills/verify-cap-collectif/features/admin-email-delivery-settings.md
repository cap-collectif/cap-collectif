# Inspect sending settings and notification identities

Administrators can inspect the chosen email service, notification sender/recipient and sending-domain state.

## Sub-features

- Open the emailing configuration page.
- Check the selected service, default sender and domain status.
- Verify access at the relevant administrator role.

## How to get to it (user POV)

- Open Emailing → Parameters at `/admin/mailingParameters/list`.

## Driving it with Playwright

Use a disposable stack with `emailing_parameters` enabled and a fixture administrator. Configure a test mail sink or sandbox for delivery tests.

- Wait for `EmailingParametersPageQuery` and check the Emailing service, notification sender and sending-domain sections. Compare the chosen fixture sender with the sender shown in a draft on `/admin-next/emailing-campaigns`.
- Use a separate unauthorized session to verify that the admin settings do not appear for an ordinary participant.

## Gotchas

- Keep credentials and real sender data out of evidence. A displayed provider configuration does not prove outbound delivery. See the [Parameters page source](../../../../frontend/js/components/Admin/Emailing/EmailingParameters/EmailingParametersPage.tsx).
