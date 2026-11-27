# KEAE-156 — Mapping and routing provider evaluation

**Audience:** HOD and PM  
**Date:** 26 November 2026  
**Scope:** Full Bike It List product (Route Planner, Route Lab, website, future iOS/Android), not the KEAE-156 demo alone.  
**Status:** Provisional production recommendation. Motorcycle routing is **not** production-validated.

This document is separate from [`EVALUATION.md`](EVALUATION.md), which records **demo** results only.

Legend used below:

- **Documented** — stated in a Bike It List source document
- **Inference** — technical implication of a documented requirement
- **Open** — needs HOD/PM confirmation
- **Official** — taken from a provider’s current public documentation (date checked)
- **Estimate** — labelled assumption, not a vendor quote

---

## 1. Executive summary

Bike It List is a **motorcycle-focused** planning and discovery platform: riders create and share routes (Route Planner), generate multi-day itineraries with AI (Route Lab), and later record and navigate rides in native apps. Mapping, search, routing, elevation, POIs, weather, GPX, and (later) turn-by-turn are all in scope. The current WordPress plugin and the KEAE-156 Next.js/Laravel demo prove **maps and driving directions** work. They do **not** prove motorcycle scenic routing, elevation profiles, licensed POI storage, multi-day geometry, or in-app navigation.

**Provisional recommendation (confidence: maps/search high; motorcycle engine medium-low):**

| Layer | Recommendation | Buy now? |
| --- | --- | --- |
| Interactive web maps | **Mapbox GL JS** (map loads) | Yes, if traffic will exceed the free 50,000 loads |
| Flutter/mobile maps | **Mapbox Maps SDK for Flutter** when mobile starts | Defer until mobile MVP |
| Place search / geocoding | **Mapbox Search Box (sessions)** + **Temporary Geocoding** | Yes for search UX; use Permanent Geocoding only if results must be stored |
| Default route calculation | **Mapbox Directions** `mapbox/driving` | Yes (100,000 free requests/month) |
| Motorcycle / scenic routing | **Do not lock in.** Spike **GraphHopper + Kurviger** (managed, curvature profile) **and** self-hosted **Valhalla `motorcycle` (Beta)** | Spike budget only until rider tests pass |
| Elevation | Mapbox Terrain / Tilequery + **Bike It List** gain/loss math | After map/routing spike |
| POIs | **Bike It List POI database** as system of record; Mapbox Search Box category / along-route for discovery | Own DB now; paid Search Box as usage grows |
| Weather | **OpenWeather One Call** (already in the product docs), cached | Yes, keep; cache is mandatory |
| GPX | **Bike It List** import/export | No vendor SKU |
| Turn-by-turn | **Mapbox Navigation SDK v3** (native) — future | No for web launch |
| Dining/accommodation APIs | Yelp / booking affiliates | Defer; Yelp has a paid monthly minimum |

**Do not** select Google Maps Platform as the motorcycle engine: `TWO_WHEELER` is billed as Routes Enterprise, is documented **beta**, requires an in-app warning, and **does not list the United States** in the official coverage table (checked 26 November 2026). **Do not** treat Valhalla `motorcycle` or Google `TWO_WHEELER` as “motorcycle-friendly” without rider validation. **Do not** treat the KEAE-156 demo’s `pk.` token setup as a production security model.

**Smallest sensible purchase set for web launch:** Mapbox (GL JS + Directions + Search Box or Geocoding) + OpenWeather One Call + Bike It List-owned POI/GPX/elevation math. Add a motorcycle routing subscription **only after** the spike.

---

## 2. Documents reviewed

| Document | Role |
| --- | --- |
| `BIL-KE-TECHNOLOGY-SOW (1).pdf` (13 July 2026) | Three-product SOW: website, Route Planner/Lab app, native mobile |
| `BIL-KE-ROUTE-PLANNER-TECH.pdf` (13 July 2026) | Route Planner functional, data, API, and provider-evaluation requirements |
| `BIL-KE-ROUTE-LAB-TECH.pdf` (13 July 2026) | Route Lab AI multi-day itineraries, caching, GPX, Planner integration |
| `Bike It List — Mapbox & Routing Technology R&D.docx` (research date 24 November 2026) | Prior Mapbox feasibility and hybrid-architecture recommendation |
| `BIL-INVESTOR-DECK-2026-04-01-final.pdf`, `GTL_Pitchdeck_260126.pdf` | Product context; **no usable MAU or API-volume figures extracted** |
| `README.md`, `EVALUATION.md` | KEAE-156 demo architecture and verified live results |

No source document states monthly active users, map loads, or route-request volume. Cost scenarios in [`KEAE-156_PRICING_WORKSHEET.md`](KEAE-156_PRICING_WORKSHEET.md) are **illustrative only**.

---

## 3. Product goals (from source documents)

### 3.1 Documented product goal

Route Planner is “the core route planning and discovery engine” for motorcyclists to **discover, create, save, edit, share, and export** motorcycle routes (`BIL-KE-ROUTE-PLANNER-TECH`). Route Lab is a **separate** AI-assisted **multi-day** itinerary engine (`BIL-KE-ROUTE-LAB-TECH`). The SOW adds **bikeitlist.com** community/dashboard and **native iOS/Android** ride recording plus CarPlay/Android Auto navigation (`BIL-KE-TECHNOLOGY-SOW`).

The interface must be “specifically designed for motorcycle riders rather than generic automotive navigation” (Planner §2).

### 3.2 User journeys (documented)

1. **Anonymous / limited planner** — view public routes; planning-without-login is **Open** (Planner §6).
2. **Registered rider** — search/geocode start, end, vias; set preferences; calculate/recalculate; see distance, duration, elevation; nearby POIs; weather; save; GPX export; favorites (Planner §§5.1–5.9).
3. **Route Lab subscriber** — describe a trip in natural language; receive day-by-day segments with geometry, lodging, POIs; refine; save; export GPX; transfer a day into Route Planner and save back (Lab §§4.1–4.7).
4. **Mobile rider (future)** — sync saved Planner/Lab routes; record GPS rides; glanceable turn-by-turn; later concierge reroute for closures/weather (SOW Product 3).

### 3.3 Requirement checklist

| ID | Requirement | Source | Class | Launch vs later |
| --- | --- | --- | --- | --- |
| RP-01 | Location search and geocoding for start, end, waypoints | Planner §5.1 | Documented | Launch |
| RP-02 | Start/end, multiple vias, reorder, delete, click-to-add, drag if provider supports | Planner §5.1 | Documented | Launch |
| RP-03 | Automatic recalculation when waypoints change | Planner §5.1 | Documented | Launch |
| RP-04 | Driving profile; avoid highways/tolls/ferries; fastest/shortest; alternatives | Planner §5.2 | Documented | Launch |
| RP-05 | Motorcycle-specific scenic routing | Planner §5.2 | Documented as “may require specialized provider or custom scoring”; Mapbox/Google “do not automatically understand motorcycle desirability” | **Open for MVP** — spike before claiming |
| RP-06 | Distance, duration, waypoint count | Planner §5.3 | Documented | Launch |
| RP-07 | Elevation gain/loss and high/low points “if supported by provider” | Planner §5.3 | Documented, conditional | Launch-desired; provider-dependent |
| RP-08 | GPX import/export including tracks, routes, waypoints, POIs as appropriate | Planner §5.4; Lab §4.8 | Documented | Launch |
| RP-09 | Saved routes with metadata, visibility, moderation | Planner §5.5 | Documented | Launch (needs identity/DB, not a map SKU) |
| RP-10 | Public route pages + discovery filters | Planner §5.6 | Documented | Launch |
| RP-11 | First-party POI model (gas, scenic, food, lodging, shops, caution, …) | Planner §5.7 | Documented | Launch |
| RP-12 | Weather at start, destination, selected vias; **cached** | Planner §5.8; Lab cache TTLs | Documented | Launch |
| RP-13 | Map layers: default, satellite, hybrid, topographic | Planner §4 | Documented (current plugin) | Launch |
| RP-14 | Units miles/km; admin API keys, cache durations | Planner §5.10 | Documented | Launch |
| RL-01 | Multi-day itinerary with daily geometry, mileage, duration | Lab §4.2 | Documented | Launch for Lab |
| RL-02 | Turn-by-turn waypoints per daily segment | Lab §4.2 | Documented | Launch for Lab |
| RL-03 | Elevation profile on daily segments if provider available | Lab §4.2 | Documented, conditional | Same as RP-07 |
| RL-04 | Transfer Lab day ↔ Planner | Lab §4.7 | Documented | Launch for Lab |
| RL-05 | Cache geocoding 30 days; weather 1 hour; route segments 7 days | Lab §9 | Documented | Launch |
| MOB-01 | Native iOS/Android; sync routes; GPS recording; elevation from device/API | SOW Product 3 | Documented | **Future** |
| MOB-02 | Apple CarPlay / Android Auto; motorcycle glanceable TBT | SOW Product 3 | Documented | **Future** |
| MOB-03 | Offline itinerary access | Lab §8 future | Documented future | Future |
| MOB-04 | Concierge reroute for closures, weather, traffic | SOW future Level 1 | Documented future | Future |
| ARCH-01 | Evaluate Mapbox, Google, HERE, TomTom, GraphHopper, Valhalla, ORS, OSRM, self-hosted OSM | Planner §8 | Documented | This document |
| ARCH-02 | Hybrid WordPress + dedicated app (Option B) is the prior preferred balance | Planner §7; R&D doc | Documented recommendation, not a locked decision | Open |
| INF-01 | Monthly API cost estimates at projected traffic | Planner §8 | Documented need | **Blocked:** no traffic numbers in sources |

**Inferences (not claimed as product requirements):**

- Route calculation and map tiles can be different vendors (stated as a “key consideration” in the R&D doc).
- Directions and Geocoding secrets belong on Laravel, not in the browser (demo practice + Mapbox token model).
- Fuel-stop range logic is application code, not a Mapbox feature (R&D doc §7).

**Open questions:** see §12.

---

## 4. Service / API inventory

Smallest set that can meet **documented launch** goals is marked **core**. Everything else is optional or future.

| Service | Supports | Web | Laravel | Flutter | Need | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| Interactive vector map | RP-10, RP-13, Lab maps | Mapbox GL JS | Style/token config only | Maps SDK later | **Core** | One map load per `Map` init (Official Mapbox) |
| Place autocomplete | RP-01 | Search Box `/suggest`+`/retrieve` **or** Geocoding | Proxy + cache (Lab 30-day TTL) | Same APIs | **Core** | Search Box billed per **session**, not per keystroke (Official) |
| Forward/reverse geocoding | RP-01, click-to-add | Via proxy | Temporary vs Permanent SKU | Via backend | **Core** | Permanent required to **store** provider results (Official) |
| Route calculation | RP-02–RP-06, RL-01 | Draw GeoJSON | Provider HTTP, normalize DTO | Later | **Core** | Keep a `RoutingProvider` interface (already in demo) |
| Motorcycle costing / curvature | RP-05 | Display only | Separate engine | Later | **Spike** | Not native in Mapbox Directions profiles (Official) |
| Alternatives + avoid | RP-04 | Toggle | Query flags | Later | **Core** | Mapbox: up to 2 alternatives, exclude highway/toll/ferry (Official / R&D) |
| Elevation samples | RP-07, RL-03 | Chart | Sample along geometry | Device GPS later | **Core-desired** | Not inside Mapbox Directions; BIL computes gain/loss |
| First-party POI DB | RP-11 | Markers | CRUD, moderation | Sync later | **Core** | Do not treat Search Box hits as the system of record |
| Search-along-route / category | Fuel/food along line | Overlay | Search Box category | Later | Optional launch | Licensing: Search Box results are typically **temporary use** (R&D; confirm TOS) |
| Weather | RP-12 | Widget | OpenWeather + 1h cache | Recording later | **Core** | Documented cache to limit cost |
| GPX I/O | RP-08 | Upload/download | Parse/write XML | Import to nav device | **Core** | BIL implementation |
| Map matching | Ride recording | — | Snap GPS | MOB-01 | Future | Mapbox Map Matching or GraphHopper |
| Navigation SDK | MOB-02 | — | — | Native SDKs; Flutter Nav is not first-party Mapbox | Future | Separate MAU + trip SKUs |
| Traffic / incident | Concierge L1 | Overlay | Traffic-aware profile or incidents API | Future | Future | Mapbox `driving-traffic` or TomTom/HERE traffic |
| Offline maps | MOB-03 | — | — | HERE Navigate / Mapbox offline | Future | Extra licence |
| Isochrone / Optimization | Nice-to-have reachability; stop order | — | Optional | — | Optional | Mapbox Optimization v1 max 12 points (R&D) |
| AI / LLM | Route Lab | Chat UI | Anthropic/OpenAI (existing) | Concierge later | Lab core | **Out of mapping SKU set**; still a cost driver |
| Yelp / lodging affiliates | Lab dining/hotels | Cards | Yelp Places / Expedia later | — | Defer | Yelp has a paid monthly floor (Official Yelp) |

**Dependencies:** Search and routing need a map to display results. Lab itineraries need routing **and** geocoding before AI text is shown. Permanent storage of third-party POI/geocodes needs the correct SKU and licence. Motorcycle scoring needs a geometry source first.

---

## 5. Provider comparison

Sources checked **26 November 2026** unless noted. Demo live numbers stay in `EVALUATION.md` and are **not** reused as production proof of motorcycle quality.

### 5.1 Capability matrix (native vs ours vs unsupported)

| Capability | Mapbox | Valhalla (self-host) | GraphHopper Cloud | Google Maps Platform | HERE | TomTom | OpenRouteService |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Web map SDK | **Native** GL JS | No map SDK | No map SDK | Maps JavaScript | JS API + Flutter SDK | Maps SDK | No full GL map product |
| Official Flutter maps | **Native** Maps SDK for Flutter | HTTP only | HTTP / GH SDKs | Maps SDK for Flutter | **Native** Flutter Explore/Navigate | Native SDKs; Flutter not first-class | HTTP |
| Official Flutter navigation | Community plugins; **native** iOS/Android Nav SDK | Unsupported | Unsupported as GH product | Navigation SDK (native) | **Navigate licence** (contract) | Native | Unsupported |
| Autocomplete / geocode | Search Box + Geocoding | Needs Pelias/other | Geocoding API (paid plans) | Places + Geocoding | Geocoding/Autosuggest | Search APIs | Public geocode quota |
| Motorcycle profile | **No** Directions motorcycle profile. `driving` “may be used” for motorcycle as **car-like fastest path** (Official Directions + Swift profile comment) | **`motorcycle` costing, documented Beta** | **Kurviger `motorcycle_curvature` / `motorcycle_fastest` on paid GH**; 10× credits; attribution required | **`TWO_WHEELER`, documented beta**, Enterprise SKU, **US not in coverage table** | **`scooter`** defaults 60 km/h + avoid highways; docs say for motorcycles use **car + avoidance** | Vehicle settings; motorcycle touring **not verified** | **No motorcycle profile**; maintainers declined adding one |
| Waypoints | Up to 25 coords / request | Native locations array | Up to plan max (Basic 150 locations) | Essentials ≤10 vias; more can lift SKU | Native | Native | Native |
| Alternatives | Up to 2 | Supported via request params | `alternative_route` = 2 credits | Supported | Supported | Supported | Supported |
| Avoid highway/toll/ferry | `exclude` | costing options | profiles / custom model | Route modifiers | AvoidanceOptions | Supported | Supported |
| Elevation | Terrain/Tilequery; **not** in Directions | Elevation tiles if built | Not a map product | Elevation SKU | Terrain APIs (licence) | Not verified | Elevation where enabled |
| POI | Search Box POI; temp-use risk | OSM POIs only | Not a POI product | Places (expensive Pro/Enterprise) | Places | Places | OSM |
| GPX | **BIL** | **BIL** | **BIL** | **BIL** | **BIL** | **BIL** | **BIL** |
| Multi-day | **BIL** segmentation | Same | Same | Same | Same | Same | Same |
| USA coverage | Yes (maps/directions) | OSM extract size is the limit | OSM | Maps yes; **TWO_WHEELER no** | Yes | Yes | OSM |
| Motorcycle maturity | Unverified scenic quality | **Beta** | **Commercial motorcycle product (Kurviger)**; still needs BIL rider tests | **Beta**, wrong geography for US touring | Scooter ≠ touring motorcycle | Not verified | Unsupported |
| Pricing model | Usage SKUs, large free tiers | Infra + engineering | **€69 / €199 / €479 per month** credits | Per SKU; maps $7/1k after 10k | Base Plan; **public rate card incomplete** | Free monthly caps; **paid $ not published** | Public API quotas; self-host free of licence |
| Lock-in | High for maps/search | Low for routing | Medium (Kurviger unique) | High | High | High | Low |

### 5.2 Mapbox

**Pros:** Already in production WordPress and the demo; GL JS and Flutter Maps SDK are official; one map load includes tiles; 50k free web loads and 100k free Directions; Search Box sessions match autocomplete UX; token URL restrictions; Laravel can hold server credentials.

**Cons:** No motorcycle Directions profile; `driving` prefers highways; Search Box persistence restricted; Optimization v1 max 12 points; Navigation SDK is a separate expensive MAU+trip product.

**Security:** Browser `pk.` for GL JS only; Directions/Geocoding/Search retrieve should use restricted server tokens. The demo’s use of a `pk.` value in `MAPBOX_SECRET_TOKEN` is **acceptable only for that demo**, not a production pattern.

**Official:** [Pricing](https://www.mapbox.com/pricing), [Directions](https://docs.mapbox.com/api/navigation/directions/), [Search Box](https://docs.mapbox.com/api/search/search-box/), [Flutter maps tutorial](https://docs.mapbox.com/help/tutorials/getting-started-flutter/).

### 5.3 Valhalla (self-hosted)

**Pros:** Motorcycle costing with `use_highways`, `use_trails`, `use_curvature`; no per-request vendor fee; demo already ran NorCal `motorcycle` vs Mapbox `driving` (different distances; **not** a quality endorsement). Provider interface already exists.

**Cons:** Costing is **Beta**; you operate OSM extracts, tile builds, RAM, updates, monitoring; no map/search/POI product; USA-wide motorcycle graph is much larger than the demo’s NorCal extract (demo first build ~34 minutes / ~1.5 GiB RAM — **not** a CONUS quote).

**Official:** [Valhalla route API](https://valhalla.github.io/valhalla/api/route/api-reference/).

### 5.4 GraphHopper + Kurviger

**Pros:** Only evaluated commercial API that **documents a motorcycle curvature profile** (“favors curves and slopes while avoiding cities and highways”). Paid plans from Basic. Hosted OSM updates weekly. Alternatives and many vias. Can sit behind Laravel while Mapbox draws the line.

**Cons:** Motorcycle pack is **on request**, **10× credits**, Kurviger **attribution required**. Free plan is **non-commercial** and excludes motorcycle. Basic is 5,000 credits/day and 1 request/second — a busy planner UI can hit that. Self-hosted GraphHopper **does not automatically include Kurviger**.

**Official:** [Pricing](https://www.graphhopper.com/pricing/), [OSM profiles](https://docs.graphhopper.com/openapi/map-data-and-routing-profiles/openstreetmap), [credit FAQ](https://www.graphhopper.com/faq/what-is-one-credit/), Kurviger API notes (GraphHopper/Kurviger docs).

### 5.5 Google Maps Platform

**Pros:** Strong Places; Flutter maps; Dynamic Maps; Elevation SKU.

**Cons:** Web Dynamic Maps **$7 / 1,000** after only **10,000** free — far dearer than Mapbox loads. `TWO_WHEELER` is **Enterprise ($15 / 1,000** after 1,000 free), **beta**, requires a user warning, and **USA is not in the coverage list**. Autocomplete is $2.83 / 1,000 after 10,000.

**Official:** [Core pricing](https://developers.google.com/maps/billing-and-pricing/pricing), [TWO_WHEELER](https://developers.google.com/maps/documentation/javascript/routes/route-two-wheel), [coverage](https://developers.google.com/maps/documentation/routes/coverage-two-wheeled), [SKU details](https://developers.google.com/maps/billing-and-pricing/sku-details/routes).

### 5.6 HERE

**Pros:** First-party Flutter Explore/Navigate; scooter mode uses motorcycle-legal roads; Navigate adds offline TBT (contract).

**Cons:** Scooter defaults are **city low-power** (60 km/h, avoid highways). Docs recommend **car + AvoidanceOptions** for motorcycles — that is not scenic costing. Base Plan **excludes** several asset-tracking/optimization cases. **Public list prices are not on the marketing pricing page** (contact sales). Partner blogs quote rates; those are **not** used as official prices here.

**Official:** [Base Plan](https://www.here.com/get-started/pricing), [restrictions](https://www.here.com/get-started/pricing/base-plan-restrictions), [scooter routing](https://docs.here.com/routing/docs/routing-v8-scooter-routing), [Flutter editions](https://docs.here.com/here-sdk/docs/flutter-introduction-editions).

### 5.7 TomTom

**Pros:** Large free monthly caps (e.g. 200k vector tiles, 20k routing — Official pricing page). Routing with vehicle settings and waypoints.

**Cons:** Paid **USD rates are not shown** on the public pricing page (slider UI, contact sales). Motorcycle touring profile **not verified**. Flutter is not the primary SDK story.

**Official:** [TomTom pricing](https://docs.tomtom.com/pricing).

### 5.8 OpenRouteService / OSRM

**ORS:** Maintainers stated they are **unlikely to add a motorcycle profile** (forum, 2022; still the public position in comparison tables). Public API has daily quotas; self-host is licence-free but still no motorcycle profile.

**OSRM:** Excellent car routing, **no motorcycle costing**. Useful only as a generic fallback.

**Excluded as primary motorcycle engine.**

---

## 6. Official pricing (checked 26 November 2026)

Full formulas live in [`KEAE-156_PRICING_WORKSHEET.md`](KEAE-156_PRICING_WORKSHEET.md).

| Vendor | SKU / plan | Unit | Free | First paid rate | Source |
| --- | --- | --- | --- | --- | --- |
| Mapbox | GL JS Map Loads | Map object init | 50,000 / mo | $5 / 1,000 (next 50k) | [mapbox.com/pricing](https://www.mapbox.com/pricing) |
| Mapbox | Maps SDK Mobile | MAU | 25,000 | $4 / 1,000 MAUs | same |
| Mapbox | Directions | Request | 100,000 | $2 / 1,000 | same |
| Mapbox | Map Matching | Request | 100,000 | $2 / 1,000 (same table family) | same |
| Mapbox | Temporary Geocoding | Request | 100,000 | $0.75 / 1,000 | same |
| Mapbox | Permanent Geocoding | Request | None shown | $5 / 1,000 | same |
| Mapbox | Search Box Sessions (standard) | Session = up to 50 `/suggest` + 1 `/retrieve`, 2 min idle | 2,500 | $11.50 / 1,000 | same |
| Mapbox | Search Box Sessions (intro preview*) | Session | 500 | $3 / 1,000 | same; **confirm which rate the account has** |
| Mapbox | Search Box Requests (standard) | `/category` and `/reverse` | 25,000 | $1.70 / 1,000 | same |
| Mapbox | Tilequery | Request | 100,000 | $1.50 / 1,000 | same |
| Mapbox | Nav SDK v3 metered | MAU + trip | 100 MAU; 1,000 trips | $0.30 / MAU; $0.08 / trip | same |
| Google | Dynamic Maps | Map load | 10,000 | $7 / 1,000 | [Google pricing](https://developers.google.com/maps/billing-and-pricing/pricing) |
| Google | Maps SDK (mobile native SKU) | — | Unlimited listed | $0 listed | same |
| Google | Compute Routes Essentials | Request | 10,000 | $5 / 1,000 | same |
| Google | Compute Routes Enterprise (TWO_WHEELER trigger) | Request | 1,000 | $15 / 1,000 | same + SKU details |
| Google | Autocomplete Requests | Request | 10,000 | $2.83 / 1,000 | same |
| Google | Elevation | Request | 5,000 | $5 / 1,000 | same |
| GraphHopper | Basic / Standard / Premium | Credits / day, monthly fee | Free = **non-commercial** | **69€ / 199€ / 479€** per month; 5k / 15k / 50k credits/day | [graphhopper.com/pricing](https://www.graphhopper.com/pricing/) |
| GraphHopper | Motorcycle (Kurviger) | Credits | Not on free | **10×** a normal route credit | GH docs + Kurviger API notes |
| OpenWeather | One Call pay-per-call | Call | 1,000 / **day** | **$0.0015** / extra call | [openweathermap.org/price](https://openweathermap.org/price) |
| Yelp Places | Base / Enhanced / Premium | Month + overage | 30-day trial 5,000 calls | **$229 / $299 / $643** per month; 30,000 calls included | [Yelp pricing](https://business.yelp.com/data/resources/pricing/) |
| HERE | Base Plan transactions | Transaction | Allowances cited in docs (e.g. 5k routing) | **Not verified** — official page is a sales form | [here.com pricing](https://www.here.com/get-started/pricing) |
| TomTom | Routing / tiles | Request | 20k routing; 200k vector tiles | **Not verified** — no USD on public page | [docs.tomtom.com/pricing](https://docs.tomtom.com/pricing) |
| Valhalla | — | Infrastructure | N/A | **Estimate only** (worksheet) | Not a SaaS SKU |

\*Mapbox Search Box “introductory preview” vs “standard” both appear on the official pricing page. Budget **standard** unless Mapbox confirms preview eligibility.

**Not included in API prices:** Laravel/Next hosting, Redis, PostgreSQL/PostGIS, OSM extracts, Valhalla compute, monitoring, support plans, VAT, Mapbox/GraphHopper attribution compliance, engineering time.

---

## 7. Cost scenarios (illustrative)

**The project documents do not provide usage.** Full maths: [`KEAE-156_PRICING_WORKSHEET.md`](KEAE-156_PRICING_WORKSHEET.md).

| | Pilot | Initial production | Growth |
| --- | --- | --- | --- |
| Assumed MAU (web) | 200 | 2,000 | 15,000 |
| Map loads | 1,000 | 12,000 | 75,000 |
| Directions requests | 2,000 | 25,000 | 90,000 |
| Temporary geocodes | 5,000 | 40,000 | 150,000 |
| Search Box sessions | 400 | 8,000 | 40,000 |
| Search Box category | 200 | 5,000 | 20,000 |
| OpenWeather (after cache) | 500 | 8,000 | 25,000 |
| **Hybrid (recommended): Mapbox + OpenWeather, no motorcycle SKU** | **~$0** | **~$63** | **~$594** |
| **+ GraphHopper Basic (motorcycle)** | +69€ | +69€ | Basic may be too small; **+199€ Standard** |
| **Google-centric (maps + essentials routes + autocomplete; no TWO_WHEELER)** | ~$0 | **~$1,200+** | **~$8,000+** |
| **Self-host Valhalla routing** (infra estimate, not a quote) | ~$50–150 | ~$150–400 | ~$400–1,200 + 0.25–0.5 FTE |

Major cost drivers, in order, for the hybrid path: **Search Box sessions**, then **map loads** after 50k, then **Permanent Geocoding** if enabled, then **Navigation SDK** at mobile launch, then **GraphHopper credits ×10** if every calculate is motorcycle curvature.

---

## 8. Architecture recommendation

### 8.1 Three approaches

| Approach | What it is | Verdict |
| --- | --- | --- |
| A. Managed-only (Mapbox or Google for everything) | Fastest to ship maps/search/driving | **Insufficient** for documented motorcycle desirability; Google TWO_WHEELER fails US coverage |
| B. Self-hosted-only (Valhalla + OSM tiles + Nominatim) | Lowest vendor SKU | **High ops**; weak POI/search/map UX vs Mapbox; motorcycle still Beta |
| C. Hybrid (recommended) | Mapbox maps + search + driving fallback; Laravel `RoutingProvider`; motorcycle engine spiked (Kurviger **or** Valhalla) | **Best fit** for web launch + future Flutter maps |

### 8.2 Recommended combination

```
Browser / Flutter  ── Mapbox GL JS or Maps SDK (pk., URL-restricted)
        │
Laravel  ── Mapbox Directions (driving)           ─┐
        ── Mapbox Search Box / Geocoding          │  server tokens
        ── OpenWeather (cached)                   │
        ── RoutingProvider ── GraphHopper Kurviger┤  after spike
                         └── Valhalla motorcycle  ┘  after spike
        ── BIL POI DB, GPX, elevation math, Lab AI
WordPress / Ultimate Member ── identity (until replaced)
```

**Why:** Matches Planner §8 (evaluate many vendors, possibly split map vs route). Matches the R&D document’s hybrid conclusion, **updated** with 2026 Google coverage (no US TWO_WHEELER) and GraphHopper’s documented motorcycle product. Keeps the demo’s provider interface. Avoids buying Navigation, Yelp, and Permanent Geocoding until needed.

**Bike It List should implement:** waypoint UI, recalculation, GPX, saved routes, first-party POIs, Lab day-splitting, fuel-range logic, caching, SSO, elevation gain/loss, provider abstraction.

**Buy initially:** Mapbox GL JS + Directions + Search Box (or Geocoding) + OpenWeather One Call.

**Defer:** Navigation SDK, Map Matching, Optimization, Yelp, HERE Navigate, Google Places Pro, Mapbox Permanent Geocoding (until legal confirms storage).

**Separate routing engine:** **Yes, if RP-05 is in MVP.** If HOD defers scenic routing, Mapbox driving + avoid highways is enough to launch Planner CRUD — but marketing must not say “motorcycle routing.”

### 8.3 Risks and fallback

| Risk | Mitigation |
| --- | --- |
| Kurviger unavailable in target country or 10× credits blow the budget | Keep Mapbox driving; run Valhalla in parallel |
| Valhalla Beta produces unsafe or dull routes | Rider scorecard; do not ship as default |
| Search Box TOS blocks storing POIs | First-party POI DB; Temporary Geocoding only for display |
| Mapbox price or free-tier change | Abstraction already in Laravel; GL JS is the stickiest piece |
| WordPress/app DB still split | Out of mapping SKU; still a launch blocker per SOW |
| Mobile Nav cost ($0.30 MAU + $0.08 trip) | Ship GPX-to-Garmin/CarPlay first; add Nav SDK after a usage forecast |

### 8.4 Spike before production approval (must-do)

1. **USA scenic corridors** (not only SF→SJ): Mapbox driving vs Valhalla motorcycle vs GraphHopper curvature — same waypoints, rider scoring (fun, legality, highway share, time).
2. Confirm **Search Box** country coverage and **temporary vs permanent** licence with Mapbox for BIL’s POI write path.
3. Confirm which **Search Box price column** (preview vs standard) applies to the BIL account.
4. Load test **GraphHopper Basic 1 rps** against realistic recalculate behaviour (or start on Standard).
5. Elevation: Tilequery vs Terrain RGB vs Google Elevation — sample density vs cost.
6. Token model: production `sk.` (or correctly scoped secret) on Laravel; URL-restricted `pk.` on GL JS.
7. Do **not** enable billing experiments or load tests against paid Google TWO_WHEELER.

---

## 9. Implementation phases

| Phase | Work | Mapping spend |
| --- | --- | --- |
| 0 — Demo (done) | KEAE-156 Mapbox driving + optional Valhalla | Existing tokens |
| 1 — Web launch | Mapbox maps/search/driving, OpenWeather cache, BIL POI/GPX/save | Mapbox + OpenWeather |
| 2 — Motorcycle spike | Kurviger + Valhalla on real rides | GH Basic **or** Valhalla VM |
| 3 — Elevation + along-route fuel | Tilequery + range logic | Tilequery if over free cap |
| 4 — Lab multi-day | Segment Directions/motorcycle engine; cache | Directions volume |
| 5 — Flutter maps | Mapbox Maps SDK | Mobile MAU (free to 25k) |
| 6 — In-app nav | Nav SDK or GPX-only | Nav SKUs — **new decision** |

---

## 10. Coverage vs the recommendation

| Requirement | Hybrid recommendation |
| --- | --- |
| Interactive maps, layers, Flutter maps | **Covered** (Mapbox) |
| Search, geocode, reverse | **Covered** (Search Box / Geocoding) |
| A/B, vias, avoid, alternatives, distance/time | **Covered** (Mapbox Directions) |
| Motorcycle scenic / twisty | **Partial** until spike; engines exist, quality unverified |
| Elevation profile | **Partial** — data source exists, BIL must implement |
| First-party POIs | **Covered** by BIL DB; discovery **partial** (Search Box + moderation) |
| Weather | **Covered** (OpenWeather + cache) |
| GPX | **Covered** (BIL) |
| Multi-day Lab | **Partial** — routing yes; AI/lodging/Yelp separate |
| Turn-by-turn, CarPlay, offline, concierge | **Not covered** in launch buy-list (future SDKs) |
| Traffic-aware motorcycle reroute | **Not covered** |

---

## 11. What could not be verified

- HERE and TomTom **paid USD rate cards** (official pages do not publish a full public ladder).
- Whether the BIL Mapbox account is on Search Box **preview** or **standard**.
- Kurviger **availability and contract terms** for Bike It List’s exact countries (docs say “upon request”).
- CONUS Valhalla **RAM/build time** (only NorCal demo evidence).
- Live FX for EUR GraphHopper prices (worksheet keeps EUR).
- Investor decks’ **subscriber counts** (not extracted as reliable usage).
- Yelp plan attribute table vs current checkout (pricing page fetched via third-party confirmation + official URL; re-open [Yelp pricing](https://business.yelp.com/data/resources/pricing/) at purchase time).

---

## 12. HOD / PM decisions

1. Is **motorcycle scenic routing in web MVP**, or is “driving + avoid highways” acceptable at launch if we do not market it as motorcycle routing?
2. Target **countries** for maps, search, and motorcycle legality (USA-only vs US+CA+EU)?
3. May we **store** Mapbox Search Box / Geocoding results, or only first-party POIs?
4. Approve **illustrative** usage in the worksheet, or supply real MAU / session forecasts?
5. Pay **GraphHopper Basic (69€/mo)** for the motorcycle spike vs only self-hosted Valhalla?
6. Keep **WordPress identity** during hybrid launch (Planner Option B)?
7. Is **in-app turn-by-turn** in mobile MVP, or is GPX export enough?
8. Approve production **Mapbox secret token** (not a public `pk.` in the server slot) and URL-restricted public token?

Until (1), (2), and (4) are answered, the motorcycle engine and the dollar budget cannot be finalized. Maps + driving + search + weather can proceed on Mapbox + OpenWeather with low SKU cost under the illustrative pilot/initial volumes.
