# Find, edit and merge contributions

Administrators can open contribution lists, edit submitted proposals and merge selected proposals.

## Sub-features

- Search for proposals or opinions and open the correct detail.
- Edit a proposal or merge proposals in the project or global list.
- Inspect the argument, comment, source and opinion-version lists.

## How to get to it (user POV)

- Open Contributions → Proposals or Opinions at `/admin-next/proposals` or `/admin-next/opinions`. Use the legacy lists under `/admin/capco/app/` for the other contribution types.

## Driving it with Cypress

Use a disposable stack with routed contributions, seeded fixture proposals and the admin migrations declared by the specs.

- Run `yarn cy:run --browser chrome --spec e2e/backOffice/contributions/proposals.cy.ts,e2e/backOffice/proposalPage/proposalPage.cy.ts,e2e/backOffice/proposalPage/updateProposal.cy.ts,e2e/backOffice/moderation/mergeProposal.cy.ts` from `cypress/`. Check the proposal search rows. Merge seeded proposals and require `CreateProposalFusionMutation`, then check the opened edit page or saved merge markers. For an edit, reopen after `ChangeProposalContentMutation` and compare the fixture's fields.
- Run `yarn cy:run --browser chrome --spec e2e/backOffice/contributions/adminNextOpinions.cy.ts,e2e/backOffice/contributions/opinions.cy.ts,e2e/backOffice/contributions/opinionVersions.cy.ts,e2e/backOffice/contributions/sources.cy.ts,e2e/backOffice/moderation/arguments.cy.ts,e2e/backOffice/moderation/comment.cy.ts,e2e/backOffice/moderation/moderation.cy.ts` from `cypress/`. Use the seeded lists and role cases to check populated rows. On the Next.js opinion list, search `Article 1`, open the single match and check `#title`.

## Gotchas

- The legacy and Next.js lists are routed by flags and roles. A successful list read is separate from changing state in [a moderation journey](moderation.md).
