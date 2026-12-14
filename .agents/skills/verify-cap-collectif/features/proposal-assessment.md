# Assess a proposal and publish an official answer

Authorized proposal reviewers can analyze a proposal, record a decision and publish the official answer.

## Sub-features

- Configure when analysis is available.
- Record and confirm a fixture proposal decision.
- Check whether the signed-out visitor sees the analysis panel or official answer.

## How to get to it (user POV)

- Use the analysis settings in `/admin/capco/app/proposalform/proposalformIdf/edit`, then open the IDF fixture proposal from its project.

## Driving it with Cypress

Use the analysis fixture and `spyl` role from the existing project spec, on a disposable stack.

- Run `yarn cy:run --browser chrome --spec e2e/frontOffice/projects/project.cy.ts` from `cypress/`. In the analysis scenario enable the immediate step in `#link-tab-new-analysis` and wait for `UpdateProposalFormAnalysisConfigurationMutation`. Open the selected fixture proposal and validate the decision.
- Reload the public detail and check `.proposal__last__news__title` for `card.title.official.answer`. Use the anonymous case to verify the analysis panel is unavailable to that visitor.

## Gotchas

- The offer of analysis actions is role- and step-dependent. Check the non-public panel in a separate anonymous session.
