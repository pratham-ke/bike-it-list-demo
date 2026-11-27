# KEAE-156 evaluation and demo status

Evidence-based status for the **KEAE-156 Next.js + Laravel demo**. **This is not a production-provider decision.**

Production mapping/routing recommendation, official pricing (checked 26 November 2026), and cost scenarios: [`KEAE-156_PROVIDER_EVALUATION.md`](KEAE-156_PROVIDER_EVALUATION.md) and [`KEAE-156_PRICING_WORKSHEET.md`](KEAE-156_PRICING_WORKSHEET.md).

Valhalla `motorcycle` costing is documented Beta.

Live tests and mocked automated tests are listed separately.

## Acceptance-criteria matrix

| Requirement | Demo status | Code path | Evidence | Limitation / next action |
| --- | --- | --- | --- | --- |
| Interactive Next.js map | **Implemented and verified** | `RoutePlanner` + Mapbox GL JS `streets-v12` | Headed Chrome (CDP) screenshots: tiles, SF→SJ geometry, A/B markers, zoom/pan, fit-bounds. `eval-screenshots/desktop.png` | Public token must be URL-restricted. Headless Chrome does not paint WebGL tiles. |
| Place search / autocomplete | **Implemented** (live if Mapbox token works) | Laravel `GET /api/places/search` → Mapbox Geocoding v5 `country=us`; Next `/api/places/search`; `PlaceSearchField` | Mocked tests; frontend coordinate/label mapping tests; live Mapbox search | Search is Mapbox Geocoding v5, USA-biased (`country=us`), not Valhalla. Cities, many landmarks, and street addresses work. Some POI names such as “San Francisco City Hall” can rank behind similarly named streets; use the evaluation-pair button, an address, or map click. Mapbox Search Box is a follow-up. Coordinate entry remains as an alternative. |
| Reverse geocoding | **Implemented** | `GET /api/places/reverse`; map click | If Mapbox returns no feature, UI shows coordinates only | Does not invent names |
| Start + destination | **Implemented and verified** | `POST /api/routes` | Live SF→SJ Mapbox and Valhalla | — |
| Multiple waypoints, add/remove/reorder | **Implemented** | `frontend/lib/waypoints.ts`; Laravel `waypoints[]` | Frontend serialize-order tests; PHPUnit Mapbox URL path order; live Next `/api/routes` both via orders (104,388.477 m vs 175,228.672 m) with matching geometry visit order | Max 8 vias. Empty slots are omitted from the payload. Distance difference is valid Mapbox driving, not a swapped-waypoint bug. |
| Generate and display route | **Implemented and verified** | Mapbox Directions / Valhalla `/route` | Live 200 responses | — |
| Edit and recalculate | **Implemented** | Recalculate uses current stops | UI | — |
| Distance and duration | **Implemented and verified** | `RouteResult` | Live Mapbox 88,857.078 m / 3,783.854 s; Valhalla 78,247 m / 3,598.605 s | Different profiles/graphs, not a parser bug |
| Elevation profile | **Missing in live data** | Result flag `elevation.available=false` | Directions has no profile; Valhalla elevation tiles were not built | Do not show a chart |
| POI markers | **Partial** | `GET /api/places/nearby` Mapbox reverse `types=poi` | Mocked test; live reverse at the evaluation origin returned zero features | Not a Bike It List POI database. Live coverage with Geocoding v5 reverse POI is limited. |
| GPX import/export | **Implemented** | `POST /api/gpx/import`, `POST /api/gpx/export` | Feature tests | Import simplifies dense tracks |
| Motorcycle-friendly routing | **Not verified** | Valhalla costing name `motorcycle` | Live route exists | Beta; Mapbox uses `driving` (no motorcycle profile) |
| Alternative routes | **Partial** | Mapbox `alternatives=true` | Requested only when checked; UI can switch geometries | Not requested for Valhalla |
| Avoid highway/toll/ferry | **Partial** | Mapbox `exclude`; Valhalla `costing_options` | Mocked Mapbox exclude | Not a motorcycle-quality claim |
| Multi-day / long-distance | **Missing** | — | — | Out of demo scope |
| Flutter SDK | **Not implemented** | — | Docs only | Mapbox and Valhalla have mobile options; not in this demo |
| API key security | **Implemented** | Browser uses `NEXT_PUBLIC_MAPBOX_ACCESS_TOKEN` for Mapbox GL JS only. Laravel `MAPBOX_SECRET_TOKEN` is used for Directions and Geocoding. Next.js proxies Laravel. | Health flags only; live JSON had no `sk.` / `access_token=` / Valhalla URL | This demo’s working backend token is a `pk.` prefix. That is accepted. Do not copy tokens between env files. An `sk.` token is **not** required for the verified live flows. |
| Provider comparison + recommendation | **Documented; no production pick** | This file + README | Live + mocked evidence | Insufficient motorcycle evidence |

## This pass (final verification)

Focused pass after the waypoint fix. No provider redesign.

### Mobile Calculate (390×844)

The directions sheet is a 52vh column: scrollable stop list (`.route-scroll`) plus a pinned `.calculate-bar` so **Calculate / Recalculate** stays on screen without scrolling through the sheet. Coordinate `<details>` stay hidden at this width. Map zoom controls remain top-right, above the sheet. Headed capture: Recalculate at y≈779–827 of 844 (`eval-screenshots/mobile.png`).

### Headed map verification

Headless Chrome still cannot paint Mapbox WebGL tiles (blank canvas). Headed Chrome was driven through DevTools (`Page.captureScreenshot`, `fromSurface: true`) because the primary desktop was occupied by another fullscreen window.

Verified in headed Chrome on `http://localhost:3000`:

- Streets tiles, Mapbox zoom controls, attribution
- SF→SJ route LineString after Calculate (UI 88.86 km / 64 min 16 s / `mapbox`)
- A/B markers after fit-bounds
- Wheel zoom/pan still works after fit (`eval-screenshots/headed-desktop-zoom.png`, copied to `desktop.png`)

Layout captures with tiles: `eval-screenshots/desktop.png` (1440×900), `tablet.png` (768×1024), `mobile.png` (390×844).

### Oakland / Palo Alto waypoint order

Live `POST http://127.0.0.1:3000/api/routes` (this pass), same SF City Hall → San Jose City Hall ends:

| Requested vias | HTTP | Distance | Duration | Points | Geometry visit order |
| --- | --- | --- | --- | --- | --- |
| Oakland then Palo Alto | 200 | 104,388.477 m | 8,028.052 s | 2,116 | oak index 574 then palo 1,582 (both snapped, ~0.02 km) |
| Palo Alto then Oakland | 200 | 175,228.672 m | 11,780.094 s | 3,154 | palo index 1,234 then oak 2,176 |

Request JSON contained the intended waypoint order. PHPUnit `test_mapbox_preserves_multiple_waypoint_order_in_upstream_path` asserts the Mapbox Directions path string for both orders. Snapped start/end vertices match. The longer reverse is a real Peninsula-then-East-Bay detour under `mapbox/driving`, not a frontend/backend ordering defect. Distances were **not** forced to match.

### Checks (this pass)

| Check | Result |
| --- | --- |
| `docker compose exec backend php artisan test` | 37 passed |
| `docker compose exec frontend npm test` | 12 passed |
| `docker compose exec frontend npm run lint` | clean |
| `docker compose exec frontend npm run build` | Next.js 16.4.6 compiled |
| `docker compose config --quiet` | ok |
| `docker compose --profile valhalla config --quiet` | ok |

Frontend was recreated after the production build so the volume-mounted `.next` cache did not leave `next dev` broken.

### Remaining limitations

- Mapbox compact logo can still sit on the pinned Calculate control at ≤960px even after lifting `.mapboxgl-ctrl-bottom-*` above the sheet.
- Nearby POI at the evaluation origin still returns 0 features (Geocoding v5 coverage, not faked).
- Valhalla motorcycle costing remains Beta; this pass did not re-run Valhalla.
- No commit/push. Token values are not printed.

## Live comparison (same coordinates)

Origin `-122.4192, 37.7792` → destination `-121.8914, 37.3378`.

| | Mapbox | Valhalla NorCal |
| --- | --- | --- |
| HTTP | 200 | 200 |
| Distance | 88,857.078 m | 78,247 m |
| Duration | 3,783.854 s | 3,598.605 s |
| Geometry | LineString, 2,248 pts | LineString, 1,276 pts |
| Ends | same snapped vertices | same snapped vertices |
| Profile | `mapbox/driving` | `motorcycle` (Beta) |

Coordinate order is GeoJSON `[longitude, latitude]`. Mapbox metres vs Valhalla km×1000. Gap is route choice, not a unit defect.

The screenshot globe view was a **manual zoom-out**, not a bug. Initial map center remains the Bay Area; `fitBounds` runs only after a successful route.

A **real label defect** existed: start/end captions always showed “San Francisco City Hall” / “San Jose City Hall” even after coordinates changed. Labels now follow the selected place, reverse-geocoded name, or raw coordinates.

## Provider comparison

| Topic | Mapbox | Valhalla (self-hosted) | GraphHopper |
| --- | --- | --- | --- |
| This demo | Map, geocoding, driving directions, optional alternatives/exclude, POI search | Optional Compose profile, NorCal graph, motorcycle costing name | **Not implemented** |
| Flutter | Mapbox Maps/Navigation SDKs exist | No first-party Flutter SDK; HTTP API | SDKs exist; unused here |
| Motorcycle | No motorcycle Directions profile | Costing `motorcycle` documented **Beta** | Not evaluated in this demo |
| Geocoding | Geocoding v5 used here | Not used for search in this demo | — |
| Elevation | Not in Directions | Requires elevation tiles (off here) | — |
| GPX | Client/API import-export of demo geometry | Same DTO | — |
| Security | Secret/token on Laravel only | Internal Docker DNS, port unpublished | — |
| Pricing | Confirm [Mapbox pricing](https://www.mapbox.com/pricing) at time of purchase. This demo does **not** invent a cost model. | Hosting/OSM extract cost; no per-request Mapbox Directions fee | Not quoted here |
| Licensing | Mapbox TOS + attribution | ODbL for OSM data | Check vendor TOS |

**Recommendation:** keep Mapbox for the interactive map and geocoding in this R&D demo. Keep Valhalla as an optional comparison engine only. **Do not select a production routing provider** until motorcycle quality is tested on representative USA rides, elevation is available if required, and commercial pricing is reviewed with current published rates.

Confidence in a production pick: **low**.

## Sources

- Mapbox Directions, Geocoding, and GL JS as used in this repository
- Valhalla 3.9.3 scripted image, NorCal Geofabrik extract
- Mapbox motorcycle: no Directions motorcycle profile; Valhalla motorcycle costing documented Beta
