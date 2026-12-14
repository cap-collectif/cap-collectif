# Browse the public API documentation

Visitors can open the API reference and follow its guides without signing in.

## Sub-features

- `developer-reference` opens the query category and a named GraphQL type.
- `developer-guides` opens the guide list and a specific guide.
- `developer-missing` renders the not-found page for an unknown type or guide.

## How to get to it (user POV)

- Use the Developer link in the footer, or open `/developer` and choose a reference category or guide.

## Driving it with Cypress and Playwright

The routes require `developer_documentation`. The Cypress spec enables it on a disposable stack. Use a fresh anonymous browser for a read-only check on a shared stack.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/developer/developer.cy.ts`. Open `/developer/query` and `/developer/object/Consultation` and check the category explanation and the Consultation description.
- In Playwright, open `/developer/guides` and follow the link named Look up questionnaires. Require a successful navigation to `/developer/guides/questionnaires` and the visible text Look up responses to a questionnaire. The site may append a locale query parameter.
- In Cypress, the unknown type and guide journeys should show `error.404.title`.

## Gotchas

- The route and the footer link depend on the documentation flag. Reading the guide does not execute its example API requests.
