# Manage the media library

Editors can upload site assets, find them in the library and remove a test asset.

## Sub-features

- Upload a site asset and confirm it persists.
- Switch grid and list views and search by filename.
- Download or delete the selected asset.

## How to get to it (user POV)

- In administration choose Content → Media, or open `/admin-next/medias`.

## Driving it with Playwright

Use a disposable local stack, an authorized administrator and a small uniquely named synthetic image.

- Wait for `mediasQuery`, use Add or the dropzone, and confirm the upload success message. Search for the image name, switch between List and Grid, and reload to check the image still appears.
- Open the image actions and download it. In a disposable run delete the image and confirm its row or tile stays absent after reload.

## Gotchas

- Use a synthetic public asset for this journey. Keep private contribution attachments out of screenshots and downloads. See the [media list page](../../../../admin-next/pages/admin-next/medias.tsx) for allowed file types and response handling.
