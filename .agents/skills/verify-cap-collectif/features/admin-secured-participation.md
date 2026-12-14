# Manage participation codes and view SMS usage

Administrators can import identification code lists and inspect SMS usage in the same settings area.

## Sub-features

- Import a synthetic code list and verify it appears after reload.
- Download the test list.
- Read the SMS totals and processed orders when present.

## How to get to it (user POV)

- Open Parameters → Secured participation at `/admin-next/secured-participation`.

## Driving it with Playwright

Use a disposable stack and an authorized fixture admin. Use synthetic values in the form's CSV template and configured modules for each section.

- Wait for `SectionIdentificationCodesQuery`, start the import wizard, give the list a unique name and upload the CSV. Generate codes and download the resulting test list. Reopen the screen and confirm the same named list exists.
- For SMS usage, wait for `SectionSmsQuery` and check the totals or empty state against the fixture. Verify listed processed orders where fixture data exists.

## Gotchas

- Keep identification codes out of evidence. View SMS usage without purchasing or refilling credits. See the [secured participation page](../../../../admin-next/pages/admin-next/secured-participation.tsx).
