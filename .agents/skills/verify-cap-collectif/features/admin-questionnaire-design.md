# Design a questionnaire and import choices

Project staff can configure questionnaire fields, conditional jumps and imported answer choices.

## Sub-features

- Edit step copy and questionnaire questions.
- Add conditional jumps and redirections.
- Import options from a CSV and check duplicate handling.

## How to get to it (user POV)

- Open `/admin-next/forms?formType=QUESTIONNAIRE`, or select the questionnaire step from a project's step list.
- Open the legacy fixture editor at `/admin/capco/app/questionnaire/questionnaireAdmin/edit` for the CSV import case.

## Driving it with Cypress

Use disposable fixtures with an administrator or the organization member fixture. Use the existing CSVs for duplicate and large-input cases.

- Run `yarn cy:run --browser chrome --spec e2e/backOffice/backOfficeRework/questionnaireStepBO.cy.ts,e2e/backOffice/questionnaire/questionnaireAsOrganization.cy.ts,e2e/backOffice/questionnaire/questionnaireImportChoices.cy.ts` from `cypress/`. Reopen after `UpdateQuestionnaireStepMutation` and `UpdateQuestionnaireMutation` and confirm the saved values. In the conditional case check the added jump and redirection; the organization case adds a standalone form and question.
- Import `fixtures/doublons.csv` to observe the warning and `fixtures/over_1500.csv` to check a named imported choice, then save and reopen.

## Gotchas

- Check the branch from a participant's browser as well when the claim concerns the behavior of conditional questions. Use [the questionnaire journey](questionnaires.md).
