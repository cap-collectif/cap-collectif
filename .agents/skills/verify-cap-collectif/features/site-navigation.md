# Find content through the sitemap and language selector

The footer provides a sitemap and, on multilingual sites, a language selector. Project links should resolve to the right route for the visitor's language.

## Sub-features

- `sitemap-public` lists navigable public content and excludes restricted or archived projects.
- `locale-footer` switches languages and remembers the choice.
- `locale-url` uses the requested language for a prefixed page.

## How to get to it (user POV)

- Choose Plan du site in the footer, or open `/sitemap` or `/en/sitemap`.
- Choose a language from the footer. For the direct English route open `/en/projects`.

## Driving it with Cypress

Use a disposable stack. The localized fixtures enable `multilangue` and have English and German available.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/sitemap/dynamicSitemap.cy.ts`. On `/en/sitemap` require `#sitemap-page`, its breadcrumb, linked public project steps and the localized footer link. The suite also checks exclusions for private and archived projects.
- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/multilangue/multilangue.cy.ts`. Use `#language-change-button-dropdown` and `#language-choice-de-DE`. Check the `locale` cookie. On `/en/projects` check the URL, rendered project cards and `en-GB` even after a French preference.

## Gotchas

- The localized sitemap returns 404 when multilingual support is disabled. A successful response for another locale proves only that locale.
