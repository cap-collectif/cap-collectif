# Answer a questionnaire

Participants can start, save and submit a questionnaire, then reopen their own reply where the workflow permits it.

## Sub-features

- `questionnaire-draft` saves a signed-in participant's draft.
- `questionnaire-submit` confirms a submitted reply.
- `questionnaire-conditions` responds to answers by showing the relevant follow-up question.
- `questionnaire-anonymous` completes the participation requirements and reopens the participant's own reply.

## How to get to it (user POV)

- Open `/project/projet-avec-questionnaire/questionnaire/questionnaire-des-jo-2024` and choose Answer again.
- For the anonymous workflow, open `/project/projet-avec-questionnaire-anonyme/questionnaire/questionnaire-step-anonymous` and follow the requirements shown after answering.

## Driving it with Cypress

Use a disposable stack with the questionnaire fixtures. The anonymous workflow uses test SMS and mocked places.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/questionnaire/questionnaireLoggedInAsUser.cy.ts`. Submit from `#reply-form-container`. Check `AddUserReplyMutation`, `your-participation-is-confirmed` and the additional reply in the user's list.
- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/questionnaire/questionnaireConditional.cy.ts`. Select Marvel in `#CreateReplyForm-responses8` and check the Iron Man follow-up.
- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOfficeWorkflow/questionnaireWorkflow.cy.ts`. Complete the anonymous requirements, reopen the reply and follow the suite through editing and deleting it.

- Run `yarn cy:run --browser chrome --spec e2e/frontOffice/questionnaire/questionnaireLoggedInAsAdmin.cy.ts` from `cypress/` for an admin participating on the public questionnaire. Verify the fixture can update and remove its own reply while the step is open and cannot remove it from the closed fixture.

## Gotchas

- Use fixture answers and keep answer values out of run artifacts. For separate role and ownership coverage, see the [GraphQL questionnaire privacy tests](../../../../features/graphql-api/internal/Query/Questionnaire/Questionnaire_privacy.js).
