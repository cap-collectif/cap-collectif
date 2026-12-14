# Manage project, source and user classifications

Administrators can configure or inspect the classifications available across projects, sources and member profiles.

## Sub-features

- Save and check a project type's presentation color.
- Open the seeded source categories.
- Open user profile types when enabled.

## How to get to it (user POV)

- Open `/admin-next/project-types`, `/admin-next/source-categories` or `/admin-next/user-types` from administration.

## Driving it with Cypress

Use the seeded admin and super-admin roles. The profile-type test requires `user_type`.

- Run `yarn cy:run --browser chrome --spec e2e/backOffice/project/projectTypes.cy.ts,e2e/backOffice/project/sourceCategories.cy.ts,e2e/backOffice/userType/userType.cy.ts` from `cypress/`. Save a color with `UpdateProjectTypeMutation`, reopen, and check the same row. The other cases check `sourceCategories_Query` and `userTypes_Query` and their populated table or cards.

## Gotchas

- The source-category and user-type cases prove rendering and access. Run a separate fixture write for a claim about adding, editing or deleting those records.
