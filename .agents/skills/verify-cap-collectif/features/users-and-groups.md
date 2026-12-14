# Manage users and groups

Staff can administer fixture user accounts and organize members into groups used in access rules.

## Sub-features

- `admin-user` validates user fields and saves allowed account changes.
- `admin-group` creates, edits or deletes a group.
- `group-last-restricted` refuses deletion of the last group used for restricted viewers.

## How to get to it (user POV)

- Open Users at `/admin/capco/user/user/list` or Groups at `/admin-next/groups` in the administration sidebar.

## Driving it with Cypress

Use a disposable stack with administrator and super-administrator fixtures and the group CSV supplied by the existing suite.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/backOffice/user/userBO.cy.ts`. Check mandatory-field validation and the administrator's limited role options. Save the fixture user's lock state, then reopen the same account to check persistence.
- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/backOffice/userGroup/viewGroupsList.cy.ts,e2e/backOffice/userGroup/createGroups.cy.ts,e2e/backOffice/userGroup/updateGroup.cy.ts,e2e/backOffice/userGroup/deleteGroup.cy.ts`. After `groups_Query`, filter for `Agent de la ville`, create a group using the wizard, edit its details and verify removal for an ordinary test group. The restricted-group case leaves the row visible and displays `admin.group.delete.last-restricted-viewer-group`.

## Gotchas

- Reopen the group to confirm saved membership changes. The existing update spec checks group metadata and does not assert the changed member count.
