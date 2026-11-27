"use client";

import { ChangeEvent, FormEvent, useEffect, useRef, useState } from "react";
import * as mapboxgl from "mapbox-gl/esm";
import "mapbox-gl/dist/mapbox-gl.css";
import { AppHeader } from "@/components/AppHeader";
import { PlaceSearchField } from "@/components/PlaceSearchField";
import {
  EVALUATION_DESTINATION,
  EVALUATION_MAP_CENTER,
  EVALUATION_MAP_ZOOM,
  EVALUATION_ORIGIN,
} from "@/lib/evaluation";
import {
  coordinateLabel,
  nearbyPlaces,
  reverseGeocode,
  type Place,
  type Stop,
} from "@/lib/places";
import { buildRoutePayload } from "@/lib/routePayload";
import {
  committedStops,
  createWaypointSlot,
  fillOrAppendWaypoint,
  moveWaypoint as reorderWaypoint,
  removeWaypoint,
  updateWaypoint,
  type WaypointSlot,
} from "@/lib/waypoints";

type RouteGeometry = {
  type: "LineString";
  coordinates: number[][];
};

type RouteAlternative = {
  distance_meters: number;
  duration_seconds: number;
  geometry: RouteGeometry;
};

type RouteResponse = {
  provider: string;
  geometry: RouteGeometry;
  distance_meters: number;
  duration_seconds: number;
  elevation: {
    available: boolean;
    reason?: string;
  };
  alternatives?: RouteAlternative[];
};

type ValidationErrors = Record<string, string[]>;

type RoutePlannerProps = {
  mapboxToken: string;
  configuredProvider?: string;
};

const ROUTE_SOURCE_ID = "demo-route";
const ROUTE_LAYER_ID = "demo-route-line";
const ROUTE_CASING_ID = "demo-route-casing";
const POI_SOURCE_ID = "demo-pois";

function evaluationOrigin(): Stop {
  return {
    id: "eval-origin",
    longitude: EVALUATION_ORIGIN.longitude,
    latitude: EVALUATION_ORIGIN.latitude,
    label: EVALUATION_ORIGIN.label,
  };
}

function evaluationDestination(): Stop {
  return {
    id: "eval-destination",
    longitude: EVALUATION_DESTINATION.longitude,
    latitude: EVALUATION_DESTINATION.latitude,
    label: EVALUATION_DESTINATION.label,
  };
}

export function RoutePlanner({ mapboxToken, configuredProvider }: RoutePlannerProps) {
  const mapContainerRef = useRef<HTMLDivElement | null>(null);
  const mapRef = useRef<mapboxgl.Map | null>(null);
  const markersRef = useRef<mapboxgl.Marker[]>([]);
  const gpxInputRef = useRef<HTMLInputElement | null>(null);

  const [origin, setOrigin] = useState<Stop | null>(evaluationOrigin);
  const [destination, setDestination] = useState<Stop | null>(evaluationDestination);
  const [waypoints, setWaypoints] = useState<WaypointSlot[]>([]);
  const [clickTarget, setClickTarget] = useState<"origin" | "destination" | "waypoint">("origin");
  const [mapReady, setMapReady] = useState(false);
  const [loading, setLoading] = useState(false);
  const [clientError, setClientError] = useState<string | null>(null);
  const [apiError, setApiError] = useState<string | null>(null);
  const [validationErrors, setValidationErrors] = useState<ValidationErrors>({});
  const [route, setRoute] = useState<RouteResponse | null>(null);
  const [activeGeometry, setActiveGeometry] = useState<RouteGeometry | null>(null);
  const [avoid, setAvoid] = useState<string[]>([]);
  const [wantAlternatives, setWantAlternatives] = useState(false);
  const [pois, setPois] = useState<Place[]>([]);
  const [showPois, setShowPois] = useState(false);
  const [mobileOpen, setMobileOpen] = useState(true);

  useEffect(() => {
    if (!mapContainerRef.current || mapRef.current) {
      return;
    }

    const map = new mapboxgl.Map({
      accessToken: mapboxToken,
      container: mapContainerRef.current,
      style: "mapbox://styles/mapbox/streets-v12",
      center: EVALUATION_MAP_CENTER,
      zoom: EVALUATION_MAP_ZOOM,
    });

    map.addControl(new mapboxgl.NavigationControl({ showCompass: false }), "top-right");
    mapRef.current = map;
    const resizeMap = () => {
      map.resize();
      const offset = window.innerWidth <= 960 ? "calc(52vh + 0.4rem)" : "";
      for (const node of map
        .getContainer()
        .querySelectorAll(".mapboxgl-ctrl-bottom-left, .mapboxgl-ctrl-bottom-right")) {
        (node as HTMLElement).style.bottom = offset;
      }
    };
    map.on("load", () => {
      resizeMap();
      setMapReady(true);
    });
    const resizeObserver = new ResizeObserver(resizeMap);
    resizeObserver.observe(mapContainerRef.current);

    map.on("click", async (event) => {
      const longitude = roundCoordinate(event.lngLat.lng);
      const latitude = roundCoordinate(event.lngLat.lat);
      const fallback: Stop = {
        id: `click-${longitude}-${latitude}`,
        longitude,
        latitude,
        label: coordinateLabel(longitude, latitude),
      };

      let stop = fallback;
      try {
        const place = await reverseGeocode(longitude, latitude);
        if (place) {
          stop = {
            id: place.id,
            longitude: place.longitude,
            latitude: place.latitude,
            label: place.place_name || place.name,
          };
        }
      } catch {
        stop = fallback;
      }

      setClickTarget((current) => {
        if (current === "origin") {
          setOrigin(stop);
          return "destination";
        }
        if (current === "destination") {
          setDestination(stop);
          return "origin";
        }
        setWaypoints((currentWaypoints) => fillOrAppendWaypoint(currentWaypoints, stop));
        return "waypoint";
      });
    });

    return () => {
      resizeObserver.disconnect();
      markersRef.current.forEach((marker) => marker.remove());
      map.remove();
      mapRef.current = null;
      setMapReady(false);
    };
  }, [mapboxToken]);

  useEffect(() => {
    const map = mapRef.current;
    if (!map || !mapReady) {
      return;
    }

    markersRef.current.forEach((marker) => marker.remove());
    const next: mapboxgl.Marker[] = [];

    if (origin) {
      next.push(placeMarker(map, origin, "start", "A"));
    }
    waypoints.forEach((slot, index) => {
      if (slot.stop) {
        next.push(placeMarker(map, slot.stop, "via", String(index + 1)));
      }
    });
    if (destination) {
      next.push(placeMarker(map, destination, "end", "B"));
    }

    markersRef.current = next;
  }, [origin, destination, waypoints, mapReady]);

  useEffect(() => {
    const map = mapRef.current;
    if (!map || !mapReady) {
      return;
    }

    if (!showPois || pois.length === 0) {
      if (map.getLayer("demo-poi-circles")) {
        map.removeLayer("demo-poi-circles");
      }
      if (map.getSource(POI_SOURCE_ID)) {
        map.removeSource(POI_SOURCE_ID);
      }
      return;
    }

    const data = {
      type: "FeatureCollection" as const,
      features: pois.map((poi) => ({
        type: "Feature" as const,
        properties: { name: poi.name },
        geometry: {
          type: "Point" as const,
          coordinates: [poi.longitude, poi.latitude],
        },
      })),
    };

    const source = map.getSource(POI_SOURCE_ID);
    if (source && source.type === "geojson") {
      source.setData(data);
      return;
    }

    map.addSource(POI_SOURCE_ID, { type: "geojson", data });
    map.addLayer({
      id: "demo-poi-circles",
      type: "circle",
      source: POI_SOURCE_ID,
      paint: {
        "circle-radius": 5,
        "circle-color": "#7c3aed",
        "circle-stroke-width": 1,
        "circle-stroke-color": "#fff",
      },
    });
  }, [pois, showPois, mapReady]);

  function loadEvaluationPair() {
    setOrigin(evaluationOrigin());
    setDestination(evaluationDestination());
    setWaypoints([]);
    setClientError(null);
    setApiError(null);
    setValidationErrors({});
    setRoute(null);
    setActiveGeometry(null);
    setPois([]);
    clearRouteFromMap();
  }

  function resetPlanner() {
    loadEvaluationPair();
    setAvoid([]);
    setWantAlternatives(false);
    setShowPois(false);
    setClickTarget("origin");
  }

  function swapEnds() {
    setOrigin(destination);
    setDestination(origin);
  }

  function moveWaypoint(index: number, direction: -1 | 1) {
    setWaypoints((current) => reorderWaypoint(current, index, direction));
  }

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (loading) {
      return;
    }

    setClientError(null);
    setApiError(null);
    setValidationErrors({});

    const payload = buildRoutePayload({
      origin,
      destination,
      waypoints: committedStops(waypoints),
      avoid,
      alternatives: wantAlternatives,
    });

    if (!payload.ok) {
      setClientError(payload.message);
      return;
    }

    setLoading(true);

    try {
      const response = await fetch("/api/routes", {
        method: "POST",
        headers: {
          Accept: "application/json",
          "Content-Type": "application/json",
        },
        body: JSON.stringify(payload.body),
      });

      const data = (await response.json()) as RouteResponse & {
        message?: string;
        errors?: ValidationErrors;
      };

      if (!response.ok) {
        setValidationErrors(data.errors ?? {});
        setApiError(data.message ?? `Laravel responded with HTTP ${response.status}`);
        setRoute(null);
        setActiveGeometry(null);
        clearRouteFromMap();
        return;
      }

      setRoute(data);
      setActiveGeometry(data.geometry);
      drawRoute(data.geometry);
      if (typeof window !== "undefined" && window.matchMedia("(max-width: 960px)").matches) {
        setMobileOpen(false);
      }
    } catch {
      setApiError("The routing request failed. Check that the API is reachable and try again.");
      setRoute(null);
      setActiveGeometry(null);
      clearRouteFromMap();
    } finally {
      setLoading(false);
    }
  }

  async function loadNearby() {
    if (!origin || !destination) {
      return;
    }

    const samples = [origin, ...committedStops(waypoints), destination];
    const collected: Place[] = [];

    for (const sample of samples) {
      const found = await nearbyPlaces(sample.longitude, sample.latitude);
      collected.push(...found);
    }

    const unique = new Map<string, Place>();
    collected.forEach((place) => unique.set(place.id, place));
    setPois([...unique.values()].slice(0, 12));
    setShowPois(true);
  }

  async function exportGpx() {
    if (!activeGeometry) {
      setApiError("Calculate a route before exporting GPX.");
      return;
    }

    const response = await fetch("/api/gpx/export", {
      method: "POST",
      headers: {
        Accept: "application/gpx+xml",
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        name: `${origin?.label ?? "Start"} to ${destination?.label ?? "Destination"}`,
        geometry: activeGeometry,
      }),
    });

    if (!response.ok) {
      setApiError("GPX export failed.");
      return;
    }

    const blob = await response.blob();
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.href = url;
    link.download = "bike-it-list-route.gpx";
    link.click();
    URL.revokeObjectURL(url);
  }

  async function importGpx(event: ChangeEvent<HTMLInputElement>) {
    const file = event.target.files?.[0];
    event.target.value = "";
    if (!file) {
      return;
    }

    const response = await fetch("/api/gpx/import", {
      method: "POST",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/gpx+xml",
      },
      body: await file.text(),
    });

    const data = (await response.json()) as {
      points?: { longitude: number; latitude: number; name?: string | null }[];
      message?: string;
    };

    if (!response.ok || !data.points || data.points.length < 2) {
      setApiError(data.message ?? "The GPX file could not be imported.");
      return;
    }

    const [first, ...rest] = data.points;
    const last = rest.pop() as (typeof data.points)[number];
    setOrigin(stopFromPoint(first, "gpx-start"));
    setDestination(stopFromPoint(last, "gpx-end"));
    setWaypoints(rest.slice(0, 8).map((point, index) => ({
      id: `gpx-via-${index}`,
      stop: stopFromPoint(point, `gpx-via-${index}`),
    })));
    setRoute(null);
    setActiveGeometry(null);
    setClientError(null);
    setApiError(null);
    clearRouteFromMap();
  }

  function drawRoute(geometry: RouteGeometry) {
    const map = mapRef.current;
    if (!map) {
      return;
    }

    const data = {
      type: "Feature" as const,
      properties: {},
      geometry: {
        type: "LineString" as const,
        coordinates: geometry.coordinates,
      },
    };

    const source = map.getSource(ROUTE_SOURCE_ID);
    if (source && source.type === "geojson") {
      source.setData(data);
    } else {
      map.addSource(ROUTE_SOURCE_ID, { type: "geojson", data });
      map.addLayer({
        id: ROUTE_CASING_ID,
        type: "line",
        source: ROUTE_SOURCE_ID,
        layout: { "line-cap": "round", "line-join": "round" },
        paint: { "line-color": "#fff7ed", "line-width": 10 },
      });
      map.addLayer({
        id: ROUTE_LAYER_ID,
        type: "line",
        source: ROUTE_SOURCE_ID,
        layout: { "line-cap": "round", "line-join": "round" },
        paint: { "line-color": "#c2410c", "line-width": 5 },
      });
    }

    const bounds = new mapboxgl.LngLatBounds();
    for (const coordinate of geometry.coordinates) {
      bounds.extend([coordinate[0], coordinate[1]]);
    }
    map.fitBounds(bounds, { padding: 72, maxZoom: 12 });
  }

  function clearRouteFromMap() {
    const map = mapRef.current;
    if (!map) {
      return;
    }
    if (map.getLayer(ROUTE_LAYER_ID)) {
      map.removeLayer(ROUTE_LAYER_ID);
    }
    if (map.getLayer(ROUTE_CASING_ID)) {
      map.removeLayer(ROUTE_CASING_ID);
    }
    if (map.getSource(ROUTE_SOURCE_ID)) {
      map.removeSource(ROUTE_SOURCE_ID);
    }
  }

  const hasErrors = Boolean(clientError || apiError) || Object.keys(validationErrors).length > 0;
  const displayedRoute = route && activeGeometry
    ? {
        ...route,
        geometry: activeGeometry,
        distance_meters:
          activeGeometry === route.geometry
            ? route.distance_meters
            : route.alternatives?.find((item) => item.geometry === activeGeometry)?.distance_meters ??
              route.distance_meters,
        duration_seconds:
          activeGeometry === route.geometry
            ? route.duration_seconds
            : route.alternatives?.find((item) => item.geometry === activeGeometry)?.duration_seconds ??
              route.duration_seconds,
      }
    : null;

  return (
    <div className="app-frame">
      <AppHeader current="plan" provider={configuredProvider} />
      <div className="planner">
        <section className="map-stage" aria-label="Map">
          <div className="map-canvas" ref={mapContainerRef} />
          {displayedRoute ? (
            <div className="map-summary">
              <strong>{formatDistance(displayedRoute.distance_meters)}</strong>
              <span>{formatDuration(displayedRoute.duration_seconds)}</span>
              <span>{displayedRoute.provider}</span>
            </div>
          ) : null}
          <div className="map-legend">
            <span>
              <i className="legend-dot start" /> Start
            </span>
            <span>
              <i className="legend-dot via" /> Stop
            </span>
            <span>
              <i className="legend-dot end" /> Destination
            </span>
            <span>
              <i className="legend-line" /> Route
            </span>
          </div>
        </section>
        <aside className={`route-card ${mobileOpen ? "is-open" : ""}`}>
          <button
            type="button"
            className="sheet-toggle"
            onClick={() => setMobileOpen((open) => !open)}
          >
            {mobileOpen ? "Hide route controls" : displayedRoute
              ? `${formatDistance(displayedRoute.distance_meters)} · ${formatDuration(displayedRoute.duration_seconds)}`
              : "Show route controls"}
          </button>
          {displayedRoute ? (
            <div className="summary summary-compact" aria-live="polite">
              <strong>{formatDistance(displayedRoute.distance_meters)}</strong>
              <span>{formatDuration(displayedRoute.duration_seconds)}</span>
              <span>{displayedRoute.provider}</span>
            </div>
          ) : null}
          <p className="eyebrow">Bike It List</p>
          <h1>Directions</h1>

          {configuredProvider === "none" ? (
            <div className="banner banner-warn" role="status">
              No routing provider is selected. Set <code>ROUTING_PROVIDER</code> in{" "}
              <code>backend/.env</code> and recreate the backend.
            </div>
          ) : null}
          {configuredProvider === "valhalla" ? (
            <p className="hint">
              Valhalla motorcycle costing is documented Beta, not a quality claim.
            </p>
          ) : null}

          <form onSubmit={handleSubmit} aria-busy={loading}>
            <div className="route-scroll">
            <div className="stop-stack">
              <div className="stop-row">
                <span className="pin pin-start">A</span>
                <PlaceSearchField
                  key={origin?.id ?? "origin-empty"}
                  label="Start"
                  value={origin}
                  onChange={setOrigin}
                  proximity={origin ?? destination ?? undefined}
                  disabled={loading}
                />
              </div>

              {waypoints.map((slot, index) => (
                <div className="stop-row" key={slot.id}>
                  <span className="pin pin-via">{index + 1}</span>
                  <PlaceSearchField
                    label={`Stop ${index + 1}`}
                    value={slot.stop}
                    onChange={(stop) => setWaypoints((current) => updateWaypoint(current, slot.id, stop))}
                    disabled={loading}
                  />
                  <div className="waypoint-actions">
                    <button type="button" className="btn-ghost" onClick={() => moveWaypoint(index, -1)} aria-label={`Move stop ${index + 1} up`}>
                      Up
                    </button>
                    <button type="button" className="btn-ghost" onClick={() => moveWaypoint(index, 1)} aria-label={`Move stop ${index + 1} down`}>
                      Down
                    </button>
                    <button
                      type="button"
                      className="btn-ghost"
                      onClick={() => setWaypoints((current) => removeWaypoint(current, slot.id))}
                      aria-label={`Remove stop ${index + 1}`}
                    >
                      Remove
                    </button>
                  </div>
                </div>
              ))}

              <div className="stop-row">
                <span className="pin pin-end">B</span>
                <PlaceSearchField
                  key={destination?.id ?? "destination-empty"}
                  label="Destination"
                  value={destination}
                  onChange={setDestination}
                  proximity={destination ?? origin ?? undefined}
                  disabled={loading}
                />
              </div>
            </div>

            <div className="action-row">
              <button
                type="button"
                className="btn-secondary"
                onClick={() => {
                  const slot = createWaypointSlot(null);
                  setWaypoints((current) => (current.length >= 8 ? current : [...current, slot]));
                }}
                disabled={loading || waypoints.length >= 8}
              >
                Add stop
              </button>
              <button type="button" className="btn-ghost" onClick={swapEnds} disabled={loading}>
                Swap
              </button>
            </div>

            {hasErrors ? (
              <div className="banner banner-error" role="alert">
                {clientError ? <p>{clientError}</p> : null}
                {apiError ? <p>{apiError}</p> : null}
                {Object.keys(validationErrors).length > 0 ? (
                  <ul>
                    {Object.entries(validationErrors).flatMap(([field, messages]) =>
                      messages.map((message) => (
                        <li key={`${field}-${message}`}>
                          {humanField(field)}: {message}
                        </li>
                      )),
                    )}
                  </ul>
                ) : null}
              </div>
            ) : null}

            <div className="action-row">
              <button type="button" className="btn-secondary" onClick={loadEvaluationPair} disabled={loading}>
                Load SF → San Jose
              </button>
              <button type="button" className="btn-ghost" onClick={resetPlanner} disabled={loading}>
                Reset
              </button>
            </div>

            <div className="click-mode" role="group" aria-label="Map click target">
              {(["origin", "destination", "waypoint"] as const).map((mode) => (
                <button
                  key={mode}
                  type="button"
                  className={clickTarget === mode ? "is-active" : ""}
                  onClick={() => setClickTarget(mode)}
                >
                  {mode === "origin" ? "Click sets start" : mode === "destination" ? "Click sets end" : "Click adds stop"}
                </button>
              ))}
            </div>

            <details className="prefs-card">
              <summary>Route preferences</summary>
              {["highway", "toll", "ferry"].map((option) => (
                <label key={option} className="check-row">
                  <input
                    type="checkbox"
                    checked={avoid.includes(option)}
                    onChange={(event) => {
                      setAvoid((current) =>
                        event.target.checked
                          ? [...current, option]
                          : current.filter((item) => item !== option),
                      );
                    }}
                  />
                  Avoid {option}s
                </label>
              ))}
              {configuredProvider === "mapbox" ? (
                <label className="check-row">
                  <input
                    type="checkbox"
                    checked={wantAlternatives}
                    onChange={(event) => setWantAlternatives(event.target.checked)}
                  />
                  Request Mapbox alternatives
                </label>
              ) : (
                <p className="hint">Alternative routes are requested only for Mapbox.</p>
              )}
            </details>

          {displayedRoute ? (
            <section className="summary" aria-live="polite">
              <p className="summary-kicker">Route ready</p>
              <div className="metrics">
                <article>
                  <h2>Distance</h2>
                  <p className="metric-value">{formatDistance(displayedRoute.distance_meters)}</p>
                </article>
                <article>
                  <h2>Duration</h2>
                  <p className="metric-value">{formatDuration(displayedRoute.duration_seconds)}</p>
                </article>
              </div>
              <div className="summary-meta">
                <div>
                  <h2>Provider</h2>
                  <p>{displayedRoute.provider}</p>
                </div>
                <div>
                  <h2>Elevation</h2>
                  {displayedRoute.elevation.available ? (
                    <p>Returned by provider</p>
                  ) : (
                    <>
                      <p>Not available</p>
                      {displayedRoute.elevation.reason ? (
                        <p className="metric-sub">{displayedRoute.elevation.reason}</p>
                      ) : null}
                    </>
                  )}
                </div>
              </div>
              {route?.alternatives && route.alternatives.length > 0 ? (
                <div className="alt-row">
                  <button type="button" className="btn-secondary" onClick={() => {
                    setActiveGeometry(route.geometry);
                    drawRoute(route.geometry);
                  }}>
                    Main route
                  </button>
                  {route.alternatives.map((alternative, index) => (
                    <button
                      key={`alt-${index}`}
                      type="button"
                      className="btn-ghost"
                      onClick={() => {
                        setActiveGeometry(alternative.geometry);
                        drawRoute(alternative.geometry);
                      }}
                    >
                      Alt {index + 1}
                    </button>
                  ))}
                </div>
              ) : null}
            </section>
          ) : null}

          <div className="gpx-row">
            <button type="button" className="btn-secondary" onClick={exportGpx} disabled={!activeGeometry}>
              Export GPX
            </button>
            <button type="button" className="btn-ghost" onClick={() => gpxInputRef.current?.click()}>
              Import GPX
            </button>
            <button type="button" className="btn-ghost" onClick={loadNearby} disabled={!origin || !destination}>
              Show nearby Mapbox POIs
            </button>
          </div>
            </div>

            <div className="calculate-bar">
              <button type="submit" className="btn-primary" disabled={loading}>
                {loading ? "Calculating route…" : route ? "Recalculate route" : "Calculate route"}
              </button>
              {loading ? (
                <p className="loading-copy" role="status">
                  Requesting a route from Laravel…
                </p>
              ) : null}
            </div>
          </form>

          <input
            ref={gpxInputRef}
            className="gpx-file-input"
            type="file"
            accept=".gpx,application/gpx+xml,text/xml"
            hidden
            style={{ display: "none" }}
            onChange={importGpx}
          />
        </aside>
      </div>
    </div>
  );
}

function stopFromPoint(
  point: { longitude: number; latitude: number; name?: string | null },
  id: string,
): Stop {
  return {
    id,
    longitude: point.longitude,
    latitude: point.latitude,
    label: point.name || coordinateLabel(point.longitude, point.latitude),
  };
}

function placeMarker(
  map: mapboxgl.Map,
  point: Stop,
  kind: "start" | "end" | "via",
  label: string,
): mapboxgl.Marker {
  const el = document.createElement("div");
  el.className = `map-pin map-pin-${kind}`;
  el.textContent = label;
  el.title = point.label;
  el.setAttribute("aria-label", point.label);

  return new mapboxgl.Marker({ element: el, anchor: "bottom" })
    .setLngLat([point.longitude, point.latitude])
    .addTo(map);
}

function roundCoordinate(value: number): number {
  return Math.round(value * 1_000_000) / 1_000_000;
}

function formatDistance(meters: number): string {
  return `${(meters / 1000).toFixed(2)} km`;
}

function formatDuration(seconds: number): string {
  const minutes = Math.floor(seconds / 60);
  const remaining = Math.round(seconds % 60);
  return `${minutes} min ${remaining} s`;
}

function humanField(field: string): string {
  return field.replaceAll("_", " ");
}
