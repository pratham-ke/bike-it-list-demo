# KEAE-156 — Pricing worksheet

**Date checked:** 26 November 2026  
**Companion:** [`KEAE-156_PROVIDER_EVALUATION.md`](KEAE-156_PROVIDER_EVALUATION.md)

All **usage volumes below are illustrative**. Bike It List source documents do **not** specify MAU, map loads, or API counts. Change the yellow input block and recompute with the formulas. Prices are **list** rates from official pages, USD unless marked EUR. VAT and support plans are excluded.

Do not treat this sheet as a vendor quote or as approval to enable billing.

---

## 1. Inputs (illustrative — replace)

| Input | Symbol | Pilot | Initial production | Growth | Notes |
| --- | --- | --- | --- | --- | --- |
| Monthly active web users | `MAU_w` | 200 | 2,000 | 15,000 | Not from source docs |
| Map inits per MAU | `L` | 5 | 6 | 5 | Each GL JS `new Map()` = 1 load |
| Web map loads | `Loads = MAU_w × L` | 1,000 | 12,000 | 75,000 | |
| Route calculates (all engines) | `R` | 2,000 | 25,000 | 90,000 | Includes recalculates |
| Of which motorcycle-curvature | `R_mc` | 0 | 3,000 | 20,000 | 0 until spike ships |
| Temporary geocode / reverse | `G` | 5,000 | 40,000 | 150,000 | Lab cache 30 days should cut this |
| Search Box sessions | `S` | 400 | 8,000 | 40,000 | Autocomplete UX |
| Search Box category/reverse req | `C` | 200 | 5,000 | 20,000 | Along-route POI |
| Tilequery elevation samples | `T` | 0 | 8,000 | 40,000 | After elevation ships |
| OpenWeather lookups after cache | `W` | 500 | 8,000 | 25,000 | Lab TTL 1 hour |
| Mobile map MAU | `MAU_m` | 0 | 0 | 3,000 | Phase 5 |
| Nav SDK MAU / trips | `MAU_n` / `Trips` | 0 / 0 | 0 / 0 | 0 / 0 | Phase 6; not in growth total |
| FX for EUR (optional) | — | **not applied** | — | — | Keep GraphHopper in EUR |

**Billable-event rules (do not count UI noise as requests):**

- Mapbox **map load** = one Mapbox GL JS `Map` construction, unlimited pan/zoom/style in that instance. Official: [Mapbox pricing](https://www.mapbox.com/pricing) (26 Nov 2026).
- Search Box **session** = up to 50 `/suggest` + 1 `/retrieve`, expires after 2 minutes idle. Same page.
- Directions **request** = one HTTP directions call, even with many vias (≤25). Same page.
- GraphHopper **credit**: 2–10 locations = 1 credit; alternatives = 2 credits; Kurviger motorcycle = **10×**. Official: [What is one credit?](https://www.graphhopper.com/faq/what-is-one-credit/) (26 Nov 2026).
- OpenWeather One Call: 1,000 **calls/day** free, then $0.0015/call. Official: [OpenWeather price](https://openweathermap.org/price) (26 Nov 2026).

---

## 2. Formulas

### Mapbox GL JS loads

Tiers (cost per 1,000 loads): 0–50k free; 50,001–100k **$5**; 100,001–200k **$4**; 200,001–1,000,000 **$3**; 1,000,001–5,000,000 **$2.50**.

```
cost_loads =
  5.00 * max(0, min(Loads, 100000) - 50000) / 1000
+ 4.00 * max(0, min(Loads, 200000) - 100000) / 1000
+ 3.00 * max(0, min(Loads, 1000000) - 200000) / 1000
+ 2.50 * max(0, min(Loads, 5000000) - 1000000) / 1000
```

### Mapbox Directions

0–100,000 free; then $2 / $1.60 / $1.20 per 1,000 in the published bands.

```
cost_dir = 2.00 * max(0, min(R, 500000) - 100000) / 1000
         + 1.60 * max(0, min(R, 1000000) - 500000) / 1000
         + …
```

(For all three scenarios, `R ≤ 100,000` → **$0**.)

### Temporary Geocoding

0–100,000 free; then $0.75 / 1,000 (100,001–500,000).

```
cost_geo = 0.75 * max(0, min(G, 500000) - 100000) / 1000
```

### Search Box sessions (budget **standard**, not preview)

0–2,500 free; then $11.50 / 1,000 (2,501–100,000).

```
cost_sess = 11.50 * max(0, min(S, 100000) - 2500) / 1000
```

If Mapbox confirms **introductory preview**: 0–500 free, then $3 / 1,000. Do not mix the two ladders.

### Search Box category requests (standard)

0–25,000 free; then $1.70 / 1,000.

```
cost_cat = 1.70 * max(0, min(C, 100000) - 25000) / 1000
```

### Tilequery

0–100,000 free; then $1.50 / 1,000.

```
cost_tq = 1.50 * max(0, min(T, 500000) - 100000) / 1000
```

### Maps SDK mobile MAU

0–25,000 free; then $4 **per 1,000 MAUs**.

```
cost_mobile_maps = 4.00 * max(0, MAU_m - 25000) / 1000
```

### Navigation SDK v3 metered (not in scenario totals)

```
cost_nav_mau  = 0.30 * max(0, MAU_n - 100)
cost_nav_trip = 0.08 * max(0, Trips - 1000)
```

### OpenWeather One Call

Free 1,000/day ≈ 30,000/month if spread evenly. Extra calls $0.0015.

```
cost_weather = 0.0015 * max(0, W - 30000)     # conservative monthly free cap
```

(If bursts exceed 1,000 on a single day, cost can appear even when `W < 30,000`. Use daily caps in production.)

### GraphHopper motorcycle (hosted)

Daily credits `R_mc / 30 * 10` (motorcycle 10×). Pick the smallest plan whose **credits/day** and **1 / 2 / 10 rps** limits fit.

| Plan | EUR / month | Credits / day | rps |
| --- | --- | --- | --- |
| Basic | 69 | 5,000 | 1 |
| Standard | 199 | 15,000 | 2 |
| Premium | 479 | 50,000 | 10 |

Free plan is **non-commercial** — not usable for Bike It List.

```
credits_day = (R_mc / 30) * 10
plan = first plan with credits_day ≤ plan.credits_day
cost_gh = plan.eur     # plus VAT; 20% attribution discount if eligible
```

### Google comparison (not recommended)

Dynamic Maps: 10,000 free, then $7 / 1,000 (to 100k).  
Autocomplete: 10,000 free, then $2.83 / 1,000.  
Compute Routes Essentials: 10,000 free, then $5 / 1,000.  
TWO_WHEELER would use Enterprise $15 / 1,000 after 1,000 free — **and is not available in the USA**.

```
cost_g_maps = 7.00 * max(0, min(Loads, 100000) - 10000) / 1000
cost_g_ac   = 2.83 * max(0, min(S_as_requests, 100000) - 10000) / 1000
cost_g_rte  = 5.00 * max(0, min(R, 100000) - 10000) / 1000
```

For a fair autocomplete comparison, if each session were ~8 billed Autocomplete **requests** instead of one Mapbox session, `S_as_requests = 8S`.

### Valhalla infrastructure (**estimate, not a quote**)

| Scenario | What we are modelling | Monthly USD estimate |
| --- | --- | --- |
| Pilot | 1 small VM (demo-scale region), OSM extract, backups | 50–150 |
| Initial | 4–8 vCPU, 16–32 GB RAM, regional US extract, weekly rebuild | 150–400 |
| Growth | HA pair, CONUS or multi-region, elevation tiles, on-call | 400–1,200 |

Plus **0.25–0.5 FTE** engineering/ops at growth. Demo evidence (NorCal, ~1.5 GiB RAM peak) does **not** scale linearly to CONUS.

AWS/list VM prices change; re-quote at purchase. OSM data is ODbL (attribution required), not a Mapbox SKU.

---

## 3. Scenario calculations

### 3.1 Pilot (illustrative)

| Line | Qty | Formula result |
| --- | --- | --- |
| Mapbox GL JS | 1,000 loads | $0 (under 50,000) |
| Directions | 2,000 | $0 (under 100,000) |
| Temporary Geocoding | 5,000 | $0 |
| Search Box sessions | 400 | $0 (under 2,500) |
| Search Box category | 200 | $0 |
| Tilequery | 0 | $0 |
| OpenWeather | 500/mo | $0 |
| **Managed subtotal** | | **$0 / month** |
| GraphHopper (`R_mc=0`) | | €0 |
| Valhalla (if spiked) | | estimate $50–150 |

### 3.2 Initial production (illustrative)

| Line | Qty | Result |
| --- | --- | --- |
| Mapbox GL JS | 12,000 | $0 |
| Directions | 25,000 | $0 |
| Temporary Geocoding | 40,000 | $0 |
| Search Box sessions | 8,000 | `(8000 − 2500) / 1000 × 11.50 =` **$63.25** |
| Search Box category | 5,000 | $0 |
| Tilequery | 8,000 | $0 |
| OpenWeather | 8,000 | $0 |
| **Managed subtotal** | | **$63.25 / month** |
| If preview Search Box pricing | 8,000 | `(8000 − 500) / 1000 × 3.00 = $22.50` |
| GraphHopper motorcycle 3,000/mo | 1,000 credits/day | **Basic 69€ / month** (5,000 credits/day) |
| **Hybrid + GH Basic** | | **~$63 + 69€** |

Google-centric (maps + 8× autocomplete requests + essentials routes):

- Maps: `(12000 − 10000) / 1000 × 7 = $14`
- Autocomplete: `8 × 8000 = 64,000` → `(64000 − 10000) / 1000 × 2.83 ≈ $153`
- Routes: `(25000 − 10000) / 1000 × 5 = $75`  
**≈ $242 / month** at this volume — still without Places Pro or TWO_WHEELER. At **growth** Google maps dominate (see 3.3).

### 3.3 Growth (illustrative)

| Line | Qty | Result |
| --- | --- | --- |
| Mapbox GL JS | 75,000 | `(75000 − 50000) / 1000 × 5.00 =` **$125.00** |
| Directions | 90,000 | $0 |
| Temporary Geocoding | 150,000 | `(150000 − 100000) / 1000 × 0.75 =` **$37.50** |
| Search Box sessions | 40,000 | `(40000 − 2500) / 1000 × 11.50 =` **$431.25** |
| Search Box category | 20,000 | $0 |
| Tilequery | 40,000 | $0 |
| Mobile maps MAU | 3,000 | $0 (under 25,000) |
| OpenWeather | 25,000 | $0 if under daily 1,000 |
| **Managed Mapbox + weather** | | **$593.75 / month** |
| GraphHopper `R_mc=20,000` | `20000/30×10 ≈ 6,667` credits/day | **Standard 199€ / month** (Basic 5,000/day too small) |
| **Hybrid + GH Standard** | | **~$594 + 199€** |
| If Permanent Geocoding used instead of Temporary for all `G` | 150,000 × $5 / 1,000 | **+$750** — avoid unless legally required |
| Nav SDK later: 2,000 MAU, 8,000 trips | `(2000−100)×0.30 + (8000−1000)×0.08` | **$570 + $560 = $1,130** |

Google-centric growth (Dynamic Maps + autocomplete 8× sessions + essentials routes):

- Maps: `(75000 − 10000) / 1000 × 7 = $455` (only to 100k band)
- Autocomplete: `8 × 40000 = 320,000` → 10k free + 90k×$2.83 + 220k×$2.27 ≈ **$754**
- Routes: `(90000 − 10000) / 1000 × 5 = $400`  
**≈ $1,609 / month** before Places or Enterprise motorcycle (which would not cover the US anyway).

---

## 4. Managed vs self-hosted (same illustrative volumes)

| | Pilot | Initial | Growth |
| --- | --- | --- | --- |
| Mapbox + OpenWeather (recommended core) | ~$0 | ~$63 | ~$594 |
| + GraphHopper motorcycle | +€0–69 | +€69 | +€199 |
| Valhalla instead of GH (routing only; maps still Mapbox) | Mapbox same + **$50–150 est.** | Mapbox same + **$150–400 est.** | Mapbox same + **$400–1,200 est.** + FTE |
| All-Google maps/search/routes (no TWO_WHEELER) | ~$0 | ~$242 | ~$1,609 |
| Yelp Base (if Lab dining kept on Yelp) | +$229 | +$229 | +$229 + overage |

Self-hosting is **not free**. It removes GraphHopper’s monthly fee and Mapbox Directions fees (already $0 in these volumes) but **does not** remove Mapbox map/search SKUs if you keep GL JS and Search Box.

---

## 5. Sensitivity (what moves the number)

1. **Search Box sessions** — largest Mapbox line once autocomplete is live. Debounce, reuse session tokens, and cache retrieves.
2. **Permanent Geocoding** — $5/1,000 with no free tier. Do not store provider results unless legal requires this SKU.
3. **Map loads after 50k** — extra `Map()` on every page, iframe, or Strict-Mode remount shows up here.
4. **Motorcycle 10× credits** — putting every drag-recalculate on Kurviger will jump Basic → Standard/Premium. Use Mapbox driving for live drag; Kurviger on “Calculate scenic.”
5. **Navigation SDK** — first mobile TBT launch can exceed all web SKUs combined.
6. **OpenWeather daily burst** — 1,000/day free is generous **if cached 1 hour** as the Lab spec requires.

---

## 6. Excluded costs

Hosting for Next.js, Laravel, Redis, PostgreSQL/PostGIS, object storage, CI, observability, OSM download bandwidth, GraphHopper/Mapbox **attribution**, Kurviger **on-screen credit**, legal review, rider testers, LLM tokens for Route Lab, Ultimate Member, and any Google/HERE/TomTom contract minimums.

---

## 7. Source list (26 November 2026)

| Item | URL |
| --- | --- |
| Mapbox SKUs | https://www.mapbox.com/pricing |
| Mapbox Directions profiles | https://docs.mapbox.com/api/navigation/directions/ |
| Mapbox Search Box | https://docs.mapbox.com/api/search/search-box/ |
| Google core pricing | https://developers.google.com/maps/billing-and-pricing/pricing |
| Google TWO_WHEELER | https://developers.google.com/maps/documentation/javascript/routes/route-two-wheel |
| Google TWO_WHEELER coverage | https://developers.google.com/maps/documentation/routes/coverage-two-wheeled |
| GraphHopper plans | https://www.graphhopper.com/pricing/ |
| GraphHopper credits | https://www.graphhopper.com/faq/what-is-one-credit/ |
| GraphHopper OSM profiles | https://docs.graphhopper.com/openapi/map-data-and-routing-profiles/openstreetmap |
| OpenWeather | https://openweathermap.org/price |
| Yelp Places | https://business.yelp.com/data/resources/pricing/ |
| HERE Base Plan | https://www.here.com/get-started/pricing |
| TomTom | https://docs.tomtom.com/pricing |
| Valhalla motorcycle costing | https://valhalla.github.io/valhalla/api/route/api-reference/ |
