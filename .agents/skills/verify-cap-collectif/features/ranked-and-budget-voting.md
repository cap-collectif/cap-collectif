# Rank votes and check voting limits

Voters can change an ordered ballot and see feedback when a budget or vote limit blocks a choice.

## Sub-features

- Reorder a ranked ballot and check persistence.
- Add or remove an ordinary vote.
- Check vote-limit and budget feedback and complete the collect-step voting workflow.

## How to get to it (user POV)

- Open `/projects/bp-avec-vote-classement/votes` for the ranking fixture, or open a Rennes selection step and use the vote control on a proposal.

## Driving it with Cypress

Use disposable vote fixtures and the roles and step flags declared by each suite.

- Run `yarn cy:run --browser chrome --spec e2e/frontOffice/proposal/proposalVoteRanking.cy.ts,e2e/frontOffice/proposal/proposalVotes.cy.ts` from `cypress/`. Move the last ballot item to first, save via `#confirm-update-votes`, then reload and check stored ranking. The ordinary vote case checks the tally moving from 2 to 3 and back to 2. Compare the budget and limit messages with `NOT_ENOUGH_CREDITS` and `VOTE_LIMIT_REACHED`.
- Run `yarn cy:run --browser chrome --spec e2e/frontOfficeWorkflow/proposalCollectVoteWorkflow.cy.ts` from `cypress/`. Use the collect-step vote journey for the participation requirements that are configured on that fixture.

## Gotchas

- The ballot ranking and budget rules belong to different step fixtures. Use [the selection-vote journey](proposal-voting.md) for the selection-step participation ballot.
