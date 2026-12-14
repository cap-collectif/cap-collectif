# Configure geographical areas

Administrators can create a district, configure the map overlay and verify its saved geometry.

## Sub-features

- Create and edit a localized area.
- Configure map display for a GeoJSON shape.
- Find or remove the area in the list.

## How to get to it (user POV)

- Open Parameters → Geographical areas at `/admin-next/geographical-areas`; Add opens `/admin-next/geographical-area`.

## Driving it with Playwright

Use a disposable fixture stack with geographical areas enabled. Use a uniquely named fixture and a small synthetic GeoJSON polygon.

- Wait for `GeographicalAreasListQuery`, open Add geographical area and fill `name` and `geojson`. Enable display on the map, then create. Look for `zone-geo-created` and the new list entry.
- Reopen the area from the list and confirm the geometry and map display settings persisted. Delete only the newly created fixture and confirm the list entry disappears.

## Gotchas

- A tile-provider failure can leave the basemap empty while the GeoJSON is valid. Check persisted geometry and the rendered overlay as separate outcomes. See the [area form](../../../../admin-next/components/BackOffice/GeographicalArea/GeographicalAreaForm.tsx).
