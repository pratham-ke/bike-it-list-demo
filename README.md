# Bike It List R&D Demo

Development foundation for **KEAE-156**: a Next.js frontend and Laravel API used to evaluate Mapbox and alternative motorcycle routing providers.

This is an evaluation demo only. **No production routing provider has been selected.** Valhalla’s `motorcycle` costing is documented Beta and must not be treated as production-validated motorcycle routing.

Target market for this evaluation is the **USA**. The live Valhalla graph on this host is a **Northern California** OSM extract (San Francisco → San Jose). Do not use UK extracts for this evaluation, and do not build statewide California on this Docker memory budget.

GraphHopper is not implemented. WordPress production is out of scope.

## Architecture

- `frontend/` — Next.js 16 App Router UI and Mapbox GL JS map
- `backend/` — Laravel 13 API and routing providers
- `docker-compose.yml` — local development stack (Valhalla is an optional Compose profile)
- `valhalla/custom_files/` — gitignored OSM extract and generated tiles
- Existing Bike It List PDFs/DOCX at the repository root are project documents, not application source

The Laravel API owns provider credentials, geocoding, routing, and GPX parsing. The browser never calls Mapbox Directions/Geocoding with a secret token and never sees Valhalla URLs. The map uses a restricted public token; Directions and place search use the backend token.

Routing providers are swapped through `App\Contracts\RoutingProvider` and `ROUTING_PROVIDER` in `backend/.env`. Supported values: `none`, `mapbox`, `valhalla`. The browser does not choose the engine.

The demo acceptance-criteria matrix lives in [`EVALUATION.md`](EVALUATION.md). The production provider and cost evaluation (HOD/PM) lives in [`KEAE-156_PROVIDER_EVALUATION.md`](KEAE-156_PROVIDER_EVALUATION.md) and [`KEAE-156_PRICING_WORKSHEET.md`](KEAE-156_PRICING_WORKSHEET.md).

### How a route request travels

1. Open `http://localhost:3000` (or `/map`). Search for start and destination by name, or enter coordinates.
2. The page sends coordinates (and optional waypoints, avoid list, alternatives flag) to Next.js `POST /api/routes`.
3. Next.js proxies that request to Laravel `POST /api/routes` using `LARAVEL_API_URL` (`http://backend:8000` in Compose).
4. Laravel validates the payload, then calls the provider selected by `ROUTING_PROVIDER`.
5. Mapbox: Laravel `GET`s Mapbox Directions v5 (`mapbox/driving`, `geometries=geojson`) with the **secret** token.
6. Valhalla: Laravel `POST`s `{VALHALLA_BASE_URL}/route` on the Docker network (`http://valhalla:8002`). Default costing name is `motorcycle` (Beta).
7. Laravel returns a normalized JSON body: `provider`, GeoJSON `LineString` (`[longitude, latitude]`), `distance_meters`, `duration_seconds`, `elevation`, and optional `alternatives`.
8. The map draws the geometry, fits the route bounds once, then leaves zoom/pan to the user. Distance and duration appear on the map overlay and in the side panel.

If `ROUTING_PROVIDER=none`, or the selected provider is missing its token/URL, Laravel returns a configuration error (HTTP 503) with no secrets.

## Versions

| Component | Version |
| --- | --- |
| Next.js | 16.4.6 |
| React | 19.3.0 |
| Mapbox GL JS | 3.35.x |
| Node (Docker) | 22 (LTS) |
| Laravel | 13.11.0 skeleton / framework ^13.17 |
| PHP (Docker) | 8.4 |
| Valhalla image | `ghcr.io/valhalla/valhalla-scripted:3.9.3` |
| Docker Compose | v2+ (`docker compose`) |

## Ports

| Service | Container port | Default host port | Override |
| --- | --- | --- | --- |
| Next.js frontend | 3000 | 3000 | `FRONTEND_PORT` in `.env` |
| Laravel API | 8000 | 8000 | `BACKEND_PORT` in `.env` |
| Valhalla (optional profile) | 8002 | **not published** | Internal Docker DNS only (`http://valhalla:8002`) |

If those host ports are already in use, copy `.env.example` to `.env` and change the values before starting Compose.

Inside Docker, Next.js reaches Laravel at `http://backend:8000`. The browser talks to Next.js on the published frontend port. From the host machine, Laravel is `http://localhost:8000` (or your chosen `BACKEND_PORT`).

## Database

No database server is included in Docker Compose.

The demo API uses array/sync drivers for session, cache, and queue. PostgreSQL/PostGIS and Redis remain future work when routes, POIs, or GPX storage are implemented.

## Environment variables

Create Mapbox tokens at [https://account.mapbox.com/access-tokens/](https://account.mapbox.com/access-tokens/). Put values only in local `.env` files. **Never commit credentials.** Never put a secret token in a `NEXT_PUBLIC_` variable.

| Variable | File | Secret? | Purpose |
| --- | --- | --- | --- |
| `FRONTEND_PORT` | root `.env` | No | Host port for Next.js (default 3000) |
| `BACKEND_PORT` | root `.env` | No | Host port for Laravel (default 8000) |
| `LARAVEL_API_URL` | `frontend/.env` | No | Laravel base URL. Compose overrides this to `http://backend:8000`. Host-only Next.js should use `http://localhost:8000`. |
| `NEXT_PUBLIC_MAPBOX_ACCESS_TOKEN` | `frontend/.env` | **Public** | Restricted public token (`pk.`) for Mapbox GL JS map rendering. URL-restrict it in the Mapbox console. |
| `ROUTING_PROVIDER` | `backend/.env` | No | `none` (safe default), `mapbox`, or `valhalla` |
| `MAPBOX_SECRET_TOKEN` | `backend/.env` | Backend-only | Token Laravel sends to Mapbox Directions and Geocoding. Do not put this in the browser. This demo accepts a `pk.` token here; an `sk.` token is not required. Do not copy values between env files. |
| `MAPBOX_DIRECTIONS_URL` | `backend/.env` | No | Optional. Default `https://api.mapbox.com/directions/v5` |
| `MAPBOX_GEOCODING_URL` | `backend/.env` | No | Optional. Default `https://api.mapbox.com/geocoding/v5/mapbox.places` |
| `MAPBOX_DIRECTIONS_PROFILE` | `backend/.env` | No | Optional. Default `mapbox/driving` (Mapbox has no motorcycle profile) |
| `MAPBOX_HTTP_TIMEOUT` | `backend/.env` | No | Optional. Default `15` seconds |
| `VALHALLA_BASE_URL` | `backend/.env` | Internal | Required for Valhalla. Compose: `http://valhalla:8002`. No public default. |
| `VALHALLA_COSTING` | `backend/.env` | No | Optional. Default `motorcycle` (Valhalla costing name; documented Beta) |
| `VALHALLA_HTTP_TIMEOUT` | `backend/.env` | No | Optional. Default `15` seconds |
| `VALHALLA_SERVER_THREADS` | root `.env` | No | Optional. Default `2`. Official image default is `nproc`. |

`.env` files are gitignored (`backend/.env`, `frontend/.env`, root `.env`). Copy from the matching `.env.example` if a file is missing.

After changing env files, **recreate** the affected container so Compose reloads `env_file`. `docker compose restart` is not enough:

```bash
docker compose up -d --force-recreate --no-deps backend
docker compose up -d --force-recreate --no-deps frontend
```

## Route API

`POST /api/routes`

USA evaluation pair (San Francisco City Hall → San Jose City Hall):

```json
{
  "origin_longitude": -122.4192,
  "origin_latitude": 37.7792,
  "destination_longitude": -121.8914,
  "destination_latitude": 37.3378,
  "waypoints": [{"longitude": -122.1, "latitude": 37.5}],
  "avoid": ["toll"],
  "alternatives": false
}
```

`waypoints` (max 8), `avoid` (`highway`, `toll`, `ferry`), and `alternatives` are optional. Alternatives are requested only from Mapbox.

Normalized success response:

```json
{
  "provider": "valhalla",
  "geometry": {
    "type": "LineString",
    "coordinates": [[-122.4192, 37.7792], [-121.8914, 37.3378]]
  },
  "distance_meters": 78247,
  "duration_seconds": 3598.605,
  "elevation": {
    "available": false,
    "reason": "Valhalla /route only includes elevation when elevation_interval is requested and the service has elevation data."
  }
}
```

Coordinates are `[longitude, latitude]` GeoJSON order. The numeric example above is from a live Valhalla NorCal request. Live Mapbox numbers for the same pair are in the comparison table below.

Place search (proxied through Next.js to Laravel, token stays on Laravel):

- `GET /api/places/search?q=...`
- `GET /api/places/reverse?longitude=...&latitude=...`
- `GET /api/places/nearby?longitude=...&latitude=...` (Mapbox `types=poi`)

GPX:

- `POST /api/gpx/import` (GPX XML body)
- `POST /api/gpx/export` (JSON geometry)

`GET /api/health` reports `routing_provider` plus booleans `mapbox_secret_configured` and `valhalla_url_configured`. It never returns token or URL values.

## Prerequisites

- Docker Desktop with Docker Compose v2
- Free host ports for the frontend and backend (defaults 3000 and 8000)
- Optional: Mapbox public `pk.` token (map rendering) and secret token (Directions)
- Optional: NorCal OSM extract in `valhalla/custom_files/` for local Valhalla

The stack starts without Mapbox tokens. `/map` shows a setup message until the public token is present. Route requests fail with a configuration error until the selected provider is fully configured.

## Local startup and shutdown

From the repository root:

```bash
copy .env.example .env
copy backend\.env.example backend\.env
copy frontend\.env.example frontend\.env
```

On macOS/Linux, use `cp` instead of `copy`. Skip a copy if that `.env` already exists.

Leave `ROUTING_PROVIDER=none` unless you are actively testing a provider.

Start the default stack (frontend + backend only):

```bash
docker compose up --build
```

Docker generates a Laravel `APP_KEY` on first start if it is empty.

URLs:

- Route planner (primary): http://localhost:3000
- Route planner alias: http://localhost:3000/map
- Setup / status: http://localhost:3000/setup
- Laravel health: http://localhost:8000/api/health
- Laravel route API: `POST http://localhost:8000/api/routes`

Stop frontend and backend:

```bash
docker compose down
```

Stop optional Valhalla without stopping the rest of the stack:

```bash
docker compose --profile valhalla stop valhalla
```

`docker compose down` does not remove the optional Valhalla service unless that profile is included:

```bash
docker compose --profile valhalla down
```

Generated tiles in `valhalla/custom_files/` remain on disk after stop. Do not commit them.

## Switching routing providers

Change `ROUTING_PROVIDER` in `backend/.env`, then:

```bash
docker compose up -d --force-recreate --no-deps backend
```

The status page and map panel read the configured provider from `/api/health`. Each route response includes `provider`.

### Mapbox

```
ROUTING_PROVIDER=mapbox
MAPBOX_SECRET_TOKEN=<secret token from the Mapbox account page>
```

Uses Mapbox Directions `mapbox/driving`. Recreate the frontend too if you change `NEXT_PUBLIC_MAPBOX_ACCESS_TOKEN`.

### Valhalla

Laravel `POST`s `{VALHALLA_BASE_URL}/route` with `locations` (`lat`/`lon`), `costing`, `units=kilometers`, `directions_type=none`, and `shape_format=polyline6`. Shapes are decoded from Valhalla's six-digit encoded polyline (lat/lng in the encoding) to GeoJSON `[longitude, latitude]`.

```
ROUTING_PROVIDER=valhalla
VALHALLA_BASE_URL=http://valhalla:8002
```

Do not treat results as verified motorcycle-friendly routing. Restore `ROUTING_PROVIDER=none` when you are done testing.

## Optional local Valhalla (evaluation only)

The frontend/backend stack does **not** start Valhalla. Enable it only with the Compose profile after an OSM extract is in `valhalla/custom_files/`. This repository does not auto-download extracts.

### Enable / disable

```bash
docker compose --profile valhalla up -d valhalla
docker compose --profile valhalla exec valhalla curl -sf http://localhost:8002/status
docker compose --profile valhalla stop valhalla
```

The container is not published to the host.

### Image and data

- Image: `ghcr.io/valhalla/valhalla-scripted:3.9.3` ([Valhalla Docker README](https://github.com/valhalla/valhalla/blob/master/docker/README.md))
- OSM PBF goes in `valhalla/custom_files/` (gitignored). The official image builds tiles from files in that directory on first start.
- `tile_urls` is **not** set, so the container will not download an extract by itself.
- Elevation tiles are off (`build_elevation=False`).
- First NorCal build on this host took ~34 minutes and peaked around 1.5 GiB RAM. Later starts reuse `valhalla_tiles.tar` if `force_rebuild=False`.
- Compose healthcheck `start_period` is 300s, which is shorter than a first build. Watch logs and `/status`, not only the Compose healthy flag.

Do not commit `.osm.pbf` files, `valhalla_tiles.tar`, or other generated graph data.

### Providing an extract (manual)

Place **one** `.osm.pbf` in `valhalla/custom_files/`, then start the profile. The extract used for this evaluation:

| Evaluation extract | Example URL | Approx. PBF size | Notes |
| --- | --- | --- | --- |
| Northern California | `https://download.geofabrik.de/north-america/us/california/norcal-latest.osm.pbf` | ~627 MB | Covers San Francisco City Hall → San Jose City Hall. Verified Content-Length 657,141,969 bytes. |

Do **not** download statewide California on this Docker memory budget (~7.6 GB). UK / London–Oxford extracts are not used for this evaluation.

Routes only succeed when both coordinates sit inside the built graph.

## Manual test walkthrough

1. **Start the demo** from the repository root: `docker compose up --build`. Wait until the backend is healthy.
2. **Open** http://localhost:3000/setup. Confirm Laravel reachable. Provider should be `none` unless you changed it. Public map token and Mapbox secret flags should match your local `.env` (set or missing — values are never shown).
3. **Configure a provider** in `backend/.env` (`mapbox` or `valhalla`). For Mapbox, set `MAPBOX_SECRET_TOKEN`. For Valhalla, start the optional profile and set `VALHALLA_BASE_URL=http://valhalla:8002`. Recreate backend with `docker compose up -d --force-recreate --no-deps backend`. Reload `/setup` and confirm `routing_provider`.
4. **Open** http://localhost:3000 (or `/map`). If the public token is missing, the page explains how to add `NEXT_PUBLIC_MAPBOX_ACCESS_TOKEN` and recreate the frontend. If the token is present, the map loads on the San Francisco Bay Area with the evaluation pair filled in.
5. **Search by place name** in Start and Destination (autocomplete). Selecting a result uses that feature’s coordinates and display name. Coordinate fields remain under **Enter coordinates**. Map click sets the highlighted field and reverse-geocodes when Mapbox returns a name; otherwise the caption is the coordinates.
6. **Use the evaluation pair** with **Load SF → San Jose**: origin `-122.4192, 37.7792`, destination `-121.8914, 37.3378`. Optionally **Add stop**, reorder, and set avoid options.
7. **Submit** Calculate route. On a 390×844 sheet the primary Calculate/Recalculate control stays pinned at the bottom of the card (scroll the stop list, not the action). Expect `provider`, distance, duration on the map overlay, and a LineString. The map fits the route once; you can still zoom and pan. Use **Reset** to restore the evaluation pair and clear the drawn line. Import/export GPX from the buttons under the form.
8. **Check errors**
   - `ROUTING_PROVIDER=none`: HTTP 503, “No routing provider is configured…”
   - Mapbox without secret: HTTP 503, “Mapbox secret token is not configured.”
   - Invalid coordinates (for example longitude `200`): HTTP 422 validation errors
   - Provider down / bad token: safe 502/503 messages, no token in the response
9. **Stop**: `docker compose --profile valhalla stop valhalla` if Valhalla was started; `docker compose down` for frontend/backend. Restore `ROUTING_PROVIDER=none` only when you are finished with provider testing.

### Verified live comparison (same coordinates)

Payload: origin `-122.4192, 37.7792` (San Francisco City Hall) → destination `-121.8914, 37.3378` (San Jose City Hall).

| Field | Mapbox (live) | Valhalla (live, NorCal graph) |
| --- | --- | --- |
| HTTP | 200 | 200 |
| Provider | `mapbox` | `valhalla` |
| Distance | 88,857.078 m (88.86 km) | 78,247 m (78.25 km) |
| Duration | 3,783.854 s (63 min 4 s) | 3,598.605 s (59 min 59 s) |
| Geometry | LineString, 2,248 points | LineString, 1,276 points |
| First vertex | `-122.419979, 37.779101` | `-122.41998, 37.779101` |
| Last vertex | `-121.891415, 37.33782` | `-121.891415, 37.33782` |
| Elevation | not available | not available |
| Costing / profile | Mapbox Directions `mapbox/driving` | Valhalla `motorcycle` (documented Beta) |

These are **live provider requests**, not mocked tests. Both snapped to the same start/end vertices, so the ~10.6 km / ~3 min gap is not a coordinate-order or unit-conversion defect. Mapbox returns metres; Valhalla `length` was requested in kilometres and converted with `× 1000`. Different graphs and cost models (car vs motorcycle Beta) explain different paths. Do not treat Valhalla as motorcycle-validated. Do not choose a production provider from this pair.

Headed Chrome (DevTools screenshot of the compositor, not headless) verified Mapbox streets tiles, the SF→SJ route line, A/B markers, zoom/pan after fit, and the 390×844 pinned Calculate control. Files: `eval-screenshots/desktop.png`, `tablet.png`, `mobile.png`. Headless Chrome still paints a blank WebGL canvas and is not used as tile evidence. The primary OS display was occupied during this pass, so headed capture used a separate Chrome debugging window rather than the physical primary monitor.

## Troubleshooting

| Symptom | What to check |
| --- | --- |
| `/` or `/map` says a public token is required | `NEXT_PUBLIC_MAPBOX_ACCESS_TOKEN` in `frontend/.env` starts with `pk.`. Recreate frontend. Do not use `sk.` here. |
| Route 503 “No routing provider is configured” | `ROUTING_PROVIDER` is `none`. That is the safe default. |
| Route 503 “Mapbox secret token is not configured” | `MAPBOX_SECRET_TOKEN` empty. Add it to `backend/.env` only, then recreate backend. |
| Route 503 Valhalla URL / unavailable | `VALHALLA_BASE_URL=http://valhalla:8002`, Valhalla profile running, `/status` 200. Recreate backend after env change. |
| Env change has no effect | Use `docker compose up -d --force-recreate --no-deps <service>`, not `restart`. |
| Valhalla stays unhealthy for a long time | First tile build can take ~30–45 minutes. Watch `docker compose --profile valhalla logs -f valhalla`. Do not retry with statewide data if it OOMs. |
| Route works in API but no line on the map | Public token missing or map style failed to load. The panel still shows distance/duration when the API succeeds. |
| Secrets in the browser | They must not appear. Confirm `/api/health` and `/api/routes` error bodies have no token strings. |

## Checks

Automated tests are **mocked**. They do not call Mapbox or Valhalla.

```bash
docker compose exec backend php artisan test
docker compose exec frontend npm test
docker compose exec frontend npm run lint
docker compose exec frontend npm run build
docker compose config --quiet
docker compose --profile valhalla config --quiet
```

Host-only equivalents, if PHP 8.3+ and Node 20.9+ are installed:

```bash
cd backend
composer install
copy .env.example .env
php artisan key:generate
php artisan test

cd ..\frontend
copy .env.example .env
npm install
npm run lint
npm run build
```

Composer dependencies run inside the backend container and are stored in the `backend_vendor` Docker volume. After `composer.lock` changes, run `docker compose exec backend composer install`. After `frontend/package-lock.json` changes, restart the frontend service so it runs `npm install`.

## Evaluation status

- Demo stack: implemented (Next.js + Laravel + provider interface + Mapbox + Valhalla + optional Compose profile).
- Live Valhalla NorCal route (SF City Hall → San Jose City Hall): verified again (78,247 m, 3,598.605 s).
- Live Mapbox route for the same coordinates: verified (88,857.078 m, 3,783.854 s API; headed UI this pass 88.86 km / 64 min 16 s). Public map token paints streets tiles in headed Chrome (`eval-screenshots/desktop.png`).
- Oakland then Palo Alto vs reversed vias: live payloads kept the requested order (104,388.477 m vs 175,228.672 m). Difference is Mapbox driving, not swapped state. See [`EVALUATION.md`](EVALUATION.md).
- Distance/duration difference: explainable by different graphs and cost models, not a parsing bug. See the comparison table above.
- Tokens: `NEXT_PUBLIC_MAPBOX_ACCESS_TOKEN` is the browser map token (`pk.`). `MAPBOX_SECRET_TOKEN` is Laravel’s Mapbox token for Directions/Geocoding; this demo’s verified live flows use a `pk.` prefix in that slot. Do not copy tokens between files. An `sk.` token is not required for the current demo.
- **Recommendation:** this is still an evaluation, not a production-provider decision. Do not claim motorcycle-route quality from this limited test. See [`EVALUATION.md`](EVALUATION.md).

## Out of scope

- GraphHopper integration
- Elevation profiles (no live elevation source in this demo)
- Multi-day / long-distance itineraries
- Flutter SDK work
- WordPress production changes
- Selecting a production routing provider
