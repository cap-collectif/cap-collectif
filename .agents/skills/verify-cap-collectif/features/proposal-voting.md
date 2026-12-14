# Vote on proposals

Participants can choose proposals in an open selection step, satisfy participation requirements and reopen their completed ballot.

## Sub-features

- `vote-anonymous` opens participation requirements once the ballot reaches the minimum.
- `vote-signed-in` completes the requirements through a signed-in entry to the workflow.
- `vote-ballot` shows completed votes and enforces the maximum.

## How to get to it (user POV)

- Open the project's selection step at `/project/bp-vote-parcours/selection/vote-parcours-min-3-max-5`.
- Select the vote controls on Propositions A, B and C to reach the requirements, then open the ballot from the step.

## Driving it with Cypress

Preconditions are disposable test data, the open selection-step fixture and the flag overrides declared by the spec.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOfficeWorkflow/proposalSelectionVoteWorkflow.cy.ts`.
- The existing workflow uses the proposal vote buttons, completes email, SMS and participant details through the visible modal, and opens `#change-to-votes-view`. Check the completed choices in `#votes-list` and the response for the matching `AddProposalSmsVoteMutation`. Use the spec's signed-in and five-vote-limit cases for those paths.

## Gotchas

- The spec mocks captcha and places and uses the test SMS code. Its assertions cover Cap Collectif's workflow. Provider delivery requires a separate check.
- The spec restores the local fixture state before the cases and at suite teardown.
