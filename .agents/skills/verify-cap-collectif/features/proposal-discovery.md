# Find proposals within a step

Participants can search proposals by text or reference and narrow the list by filters.

## Sub-features

- Search for a title or a reference and show the empty state.
- Apply and restore filters from the step URL.
- Sort a legacy proposal list.

## How to get to it (user POV)

- Open the Rennes collect or selection step at `/project/budget-participatif-rennes/collect/collecte-des-propositions` or `/project/budget-participatif-rennes/selection/selection`.

## Driving it with Cypress

Use the disposable Rennes fixtures. The existing suites exercise the old and new step flags.

- Run `yarn cy:run --browser chrome --spec e2e/frontOffice/proposal/proposalSearch.cy.ts,e2e/frontOffice/proposal/proposalStep.cy.ts` from `cypress/`. In the new view, type `proposition` into `#search-vote-step` and wait for `VoteStepQuery`. Check the expected proposal cards and open the filter dialog. Apply the filters and revisit the resulting URL to confirm them.
- In the legacy view search for `1-7` with `#proposal-search-input` and verify the one matching proposal. Search for `toto` and require `proposal.empty`.

## Gotchas

- The new and legacy views have different selectors and mount conditions. Check the URL and view before interpreting a missing control.
