# Send a message through a contact form

Visitors can choose a contact form, submit a message or receive field-specific validation errors.

## Sub-features

- `contact-send` submits a valid message.
- `contact-validate` explains malformed email or missing fields.

## How to get to it (user POV)

- Open Contact from the public navigation, or go to `/contact`. Choose the intended form when the page presents several.

## Driving it with Cypress

Use a disposable stack with contact-form fixtures. The suite disables captcha and shield mode.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/contact/contactPage.cy.ts`. In the first `form[id^="contact-form-"]`, fill name, email, title and body, submit and wait for `SendContactFormMutation`. Require a successful response and `contact.email.sent_success`.
- Repeat the invalid-field case and check `#email-error`, `#title-error` and `#body-error` inside that form.

## Gotchas

- For delivery proof, match the fixture subject to a message in local Mailcatcher when test mail is enabled. A success toast alone proves the UI acknowledged submission.
