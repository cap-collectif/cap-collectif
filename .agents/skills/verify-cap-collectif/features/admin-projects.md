# Configure projects and participation steps

An administrator or authorized project manager can edit a project, add steps and control access to it.

## Sub-features

- `admin-project-edit` saves project metadata.
- `admin-project-step` adds a collect, consultation or questionnaire step.
- `admin-project-access` persists visibility and respects restricted-viewer groups.

## How to get to it (user POV)

- Open Projects at `/admin-next/projects`. Use Create project or choose an existing project.
- From the project's page under `/admin-next/project/…`, open Parameters, add a step or change access.

## Driving it with Cypress

Use a disposable stack with administrator and project-owner fixtures. The add-step scenarios use `Project:project4`.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/backOffice/project/project.cy.ts`. Save project metadata from `#parameters`, check `UpdateNewProjectMutation` and reload to verify the change. For step creation, open the saved public step and look for the fixture's collect content or questionnaire form.
- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/backOffice/backOfficeRework/projectAccessBO.cy.ts`. Choose the custom viewer group `Agent de la ville`, save and reload. Confirm the last required group cannot be removed.

- Run `yarn cy:run --browser chrome --spec e2e/backOffice/project/consultationAndProject.cy.ts` from `cypress/` for the administration section smoke checks and project preview entry. If verifying removal, reopen the list and check the fixture row is absent after confirmation.

## Gotchas

- Test restricted access with the corresponding fixture role. An administrator's successful read leaves the ordinary viewer's access unverified.
