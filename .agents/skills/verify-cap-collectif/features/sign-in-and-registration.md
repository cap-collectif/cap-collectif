# Sign in, register and recover access

Visitors can create and confirm an account, sign in, reset a password and sign in through an OpenID provider.

## Sub-features

- `sign-in` and `sign-out` update the account controls.
- `register` creates the account and opens email confirmation.
- `reset-password` requests a reset message.
- `sign-in-openid` returns a local Keycloak user to Cap Collectif.

## How to get to it (user POV)

- On `/legal` or from the public header, open `#login-button`. Use the modal's forgot-password action if needed.
- Use `#registration-button` from the homepage to create an account. Follow the confirmation email or select the OpenID provider from Sign in.

## Driving it with Cypress

Use fixture accounts, a disposable stack and Mailcatcher. OpenID needs the local Keycloak `capco-test` realm and discovery endpoint described in the [installation guide](../../../../doc/installation-locale.md).

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/user/login.cy.ts,e2e/frontOffice/user/user.cy.ts,e2e/frontOffice/user/emailConfirmation.cy.ts`. Submit `#login-form`, check `#navbar-username`, then sign out and verify Sign in returns. For registration, check `RegisterMutation`, `#email-confirmation-help-message` and that the unconfirmed-email alert disappears when the fixture link is used. For reset, check the message in Mailcatcher.
- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/user/sso.cy.ts`. Confirm the return to Cap Collectif and the fixture email in `viewer.email`.

- Run `yarn cy:run --browser chrome --spec e2e/backOffice/user/directLogin.cy.ts` from `cypress/` when checking the test login harness. The fixture identity survives a valid session reuse and is established again after server-side logout.

## Gotchas

- The login suite purges local test mail. Keep passwords and confirmation, reset and session tokens out of artifacts.
