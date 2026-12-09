---
name: evidence
description: Gather empirical evidence that a bug fix or implementation meets the original spec. Run the changed build on the actual platform and capture what happens. Use when asked to prove a fix, demonstrate a user flow, or check acceptance criteria with screenshots, video, or direct runtime output.
---

# Verify a platform change empirically

## Define a test that can fail

Find the original bug report or spec. Before running each check, identify the starting state, the action or input, what observation would count as a pass, and what would count as a failure. Use the reported case, including any role, data, device, or timing that matters. If the user supplies a reference screenshot, use its UI language unless the user requests another language. If part of the original report or spec is missing, verify what is explicit and flag the missing requirement.

## Run the actual product

Confirm that the running app or service includes the change. Use the project's documented run or verification workflow, or an authorized preview built from the changed code. A local or staging instance of the real product can use test accounts and records created through its normal workflows. Keep the affected behavior and any dependencies material to the claim real. Mockups, isolated components, and recreated scenarios cannot verify behavior on the platform.

For a bug fix, run the same case on the pre-fix build when feasible and record what happens on both builds under equivalent conditions. If the baseline is unavailable or the original failure does not reproduce, report that alongside the result on the changed build. For an intermittent bug, repeat the check under the reported conditions and record the number of failures and attempts for each build tested.

Drive the normal user flow with the product UI or an end-to-end runner that operates it. For a CLI or API change, use the actual command or supported endpoint. Check persistence after reload or through a fresh read when the requirement calls for it. If access, data, or the changed build is unavailable, try an authorized route to the same product and report a blocker if the check remains out of reach.

For localized UI evidence, set the language in the running product and load its real translation catalog. If the test environment shows translation keys or fallback text, enable the catalog for the captured session or use an authorized build that loads it.

## Capture evidence that answers the claim

- For a visible UI result, save a screenshot of the relevant state in the running, changed product. Record a short clip as well when gestures, timing, or other behavior unfolds on screen. If recording is unavailable, capture an ordered sequence and say which part of the interaction the stills cannot show.
- For behavior without a visual result, save direct evidence from the running product, such as a CLI transcript, an API response, or a readback of persisted state. An end-to-end assertion can establish a result when it drives the changed build through its normal entry point.
- Open the artifacts to confirm they show the relevant result. For localized screenshots, verify that the changed copy and surrounding labels render in the expected language. Unit tests, build success, and code inspection can supplement direct evidence. They cannot establish that the affected flow worked on the platform.

For a drag-and-drop fix, open the real board with cards in order A, B, C and drag C above A. The check passes when the resulting order is C, A, B and fails if the card stays put or lands elsewhere. Capture the starting order, the drag and drop, and the resulting order. If the order must persist, reload the board and check it again.

## Report what happened

Attach or embed the screenshot in the first evidence report. Link directly to the saved screenshot when inline display is unavailable. If the localized capture is blocked after trying the available authorized routes, mark the localized UI **Unverified** and name the blocker in that same report.

Name the tested build and environment. For each checked criterion, give the expected and observed behavior, mark it **Passed**, **Failed**, or **Unverified**, and link the evidence. Limit each conclusion to the conditions exercised. Include the steps and conditions needed to repeat the check when the artifact alone leaves them unclear. Mark criteria **Unverified** when the case could not be exercised or the observation is inconclusive, and say what prevented a verdict.
