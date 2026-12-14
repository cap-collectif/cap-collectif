# Configure a collect or consultation step

Project managers can choose how a consultation is organized and configure the settings used during a collect step.

## Sub-features

- Create a consultation and confirm admin access rules.
- Edit an existing consultation step.
- Edit an existing collect step and reopen its saved settings.

## How to get to it (user POV)

- Open the project Steps tab and edit the relevant collect or consultation step. The standalone consultation form is at `/admin/capco/app/consultation/create`.

## Driving it with Cypress

Use a disposable fixture with both step types and the role used by the selected spec.

- Run `yarn cy:run --browser chrome --spec e2e/backOffice/backOfficeRework/collectStepBO.cy.ts,e2e/backOffice/backOfficeRework/consultationBO.cy.ts,e2e/backOffice/consultation/consultation.cy.ts` from `cypress/`. Use the fixture edit controls and require the spec's save responses and reopened configuration.
- In the consultation editor verify the ordinary admin's restricted controls and the super-admin's available comment and voting-type controls.

## Gotchas

- Check the participant view only after confirming the step's configured dates and enabled status. The standalone edit controls are role-sensitive.
