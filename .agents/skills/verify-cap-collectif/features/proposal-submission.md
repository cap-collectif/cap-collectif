# Submit and follow a proposal

A participant can add a proposal during a collect step and return to it later.

## Sub-features

- `proposal-submit` publishes a proposal from an open collect step.
- `proposal-draft` saves and publishes a draft where draft mode is available.
- `proposal-follow` keeps the selected notification level after revisit.

## How to get to it (user POV)

- Open `/project/budget-participatif-rennes/collect/collecte-des-propositions` and choose Add a proposal.
- Open an existing proposal from the list and use its Follow control or Followers tab.

## Driving it with Cypress

Use a disposable stack with the Rennes fixture, an open collect step and a signed-in fixture user. The proposal page suite sets the legacy view flags.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/proposal/proposalPage.cy.ts`. Use `#add-proposal` and `#confirm-proposal-create`. Check the successful `CreateProposalMutation`, the success message and the new detail page ending in `/proposals/nouvelle-proposition-cypress`.
- Use the follow case to change notification level, revisit and check the selected level and the Followers tab. Use `yarn cy:run --browser chrome --spec e2e/frontOffice/proposal/proposalAuthorRestrictions.cy.ts` for draft publication and preserved author restrictions after reload.

## Gotchas

- The closed fixture `collecte-des-propositions-fermee` disables Add a proposal. A required-field error belongs to the form case.
- The author-restrictions suite configures its fixture before driving the form and restores it afterwards.
