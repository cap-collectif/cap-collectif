# Record and review a voice message

A visitor can record and send a standalone voice message. Administrators can find the recording, play it and download it from the back office.

## Sub-features

- `voice-record` records audio and allows review before sending.
- `voice-submit` uploads audio and completes any configured participation requirements.
- `voice-admin` finds the recording and verifies private playback and download.

## How to get to it (user POV)

- Open the configured homepage voice entry or `/#dicter`.
- In the administration sidebar choose Contributions → Voice messages, or open `/admin-next/voice-messages`.

## Driving it with Playwright

Use a disposable local stack with `vocal_contribution` enabled, a configured vocal contribution step, HTTPS and a microphone or a browser fake audio source. Use a synthetic recording.

- Open the homepage entry and wait for `[data-screen="intro"]`. Start recording, stop after the minimum duration shown by the UI and require `[data-screen="review"]`. Play the preview and send it. Observe the upload and `AddVocalContributionMutation` and finish the participation flow if prompted. Require `your-participation-is-confirmed`.
- As a fixture administrator, open `/admin-next/voice-messages` and wait for `voiceMessages_Query`. Find the new fixture row and play or download it. In a separate anonymous context, the same `/admin/voice-messages/…/file` URL must deny access. Capture status and controls without retaining audio or tokens.

## Gotchas

- An uploaded recording can remain pending while participation requirements are incomplete. Use the list's status filter when checking that transition.
- See the [homepage recorder](../../../../frontend/js/components/VocalContribution/VocalContributionModal.tsx) and [protected file controller](../../../../src/Capco/AdminBundle/Controller/VoiceMessageController.php) for the UI and access contract.
