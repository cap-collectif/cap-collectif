# Prepare paper proposals and manage mediated participation

Project staff can print a proposal catalog and manage participants registered by a mediator.

## Sub-features

- Generate the paper catalog for a proposal step.
- Add a mediator and find the saved assignment.
- Open the mediator workspace and register a test participant on an eligible step.

## How to get to it (user POV)

- In the project's proposal administration choose a step and the paper catalog action. It opens `/admin-next/paper-catalog/…`.
- Use the project's Mediators tab under `/admin-next/project/…/mediators`. The assigned mediator opens their workspace under `/admin-next/project/…/mediator-view`.

## Driving it with Playwright

Use a disposable stack with a populated proposal step, configured mediator access and separate accounts for project manager and mediator.

- For the catalog, wait for `StepIdQuery`, confirm the selected step and proposal cards, then choose Print catalog. Use print media emulation to capture the printable view when the browser's native dialog cannot be automated.
- In the project Mediators tab, use Add mediator, search for the fixture and confirm the row after `mediatorsQuery` and reload. Switch to the mediator account, select an eligible step and use New participant. Confirm its row after `mediatorViewQuery`.

## Gotchas

- Use synthetic participant data. The mediator export can include personal data. The [project proposal page](../../../../frontend/js/components/Admin/Project/ProjectAdminProposals.tsx) and [mediator workspace](../../../../admin-next/pages/admin-next/project/[projectId]/mediator-view.tsx) define the user controls.
