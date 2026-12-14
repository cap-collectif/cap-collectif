# Read and vote in a debate

Debate visitors can read the positions and vote for or against the debate question.

## Sub-features

- `debate-read` renders the question and its positions.
- `debate-vote` records a signed-in or anonymous vote.
- `debate-email-vote` processes a vote link and reports invalid or used links.

## How to get to it (user POV)

- Open `/project/debat-sur-le-cannabis/debate/pour-ou-contre-la-legalisation-du-cannabis` from its project.
- Choose For or Against, or use the vote link from a fixture email.

## Driving it with Cypress

Use the seeded cannabis debate. Voting cases require a disposable stack, fixture accounts or the anonymous captcha and email fixtures declared in the specs.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/debate/debate.cy.ts`. Wait for `DebateStepPageQuery` and check the visible debate question.
- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/debate/loggedInVote.cy.ts,e2e/frontOffice/debate/anonymousVote.cy.ts`. Check the thank-you confirmation and the anonymous vote removal control after `AddDebateAnonymousVoteMutation`.
- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/debate/voteToken.cy.ts`. Check the flash message after a valid, invalid or used fixture link.

## Gotchas

- The anonymous suite uses captcha and documents local flakiness. Keep tokens out of evidence.
