# Design and maintain proposal forms

Project staff can configure what contributors see when submitting a proposal.

## Sub-features

- Create and save an organization proposal form.
- Configure core contribution fields, categories and extra questions.
- Test validation and remove an unattached fixture form.

## How to get to it (user POV)

- Open Forms → Proposal forms at `/admin-next/forms?formType=PROPOSAL_FORM`. The fixture editor is `/admin/capco/app/proposalform/proposalFormVote/edit`.

## Driving it with Cypress

Use a disposable stack with an administrator, organization-member fixture and seeded proposal forms.

- Run `yarn cy:run --browser chrome --spec e2e/backOffice/proposalPage/proposalFormAdmin.cy.ts,e2e/backOffice/proposalPage/proposalFormAsOrganization.cy.ts` from `cypress/`. Save notification settings and field choices, then reopen to see the persisted settings. The organization case creates a new fixture form and checks that the list gains a row.
- For a participation form change, open the linked collect step as a participant and verify the corresponding input appears with its intended configuration.

## Gotchas

- Remove only the seeded unattached deletion fixture. Save confirmation and public form rendering are separate assertions.
