"use client";

import { KeyboardEvent, useEffect, useId, useRef, useState } from "react";
import {
  coordinateLabel,
  parseCoordinatePair,
  searchPlaces,
  stopFromCoordinates,
  type Place,
  type Stop,
} from "@/lib/places";

type PlaceSearchFieldProps = {
  label: string;
  value: Stop | null;
  onChange: (stop: Stop | null) => void;
  proximity?: { longitude: number; latitude: number };
  disabled?: boolean;
};

type SearchState = {
  query: string;
  places: Place[];
  status: "idle" | "loading" | "empty" | "error";
};

export function PlaceSearchField({
  label,
  value,
  onChange,
  proximity,
  disabled,
}: PlaceSearchFieldProps) {
  const listId = useId();
  const [query, setQuery] = useState(value?.label ?? "");
  const [longitudeInput, setLongitudeInput] = useState(value ? String(value.longitude) : "");
  const [latitudeInput, setLatitudeInput] = useState(value ? String(value.latitude) : "");
  const [coordError, setCoordError] = useState<string | null>(null);
  const [open, setOpen] = useState(false);
  const [activeIndex, setActiveIndex] = useState(0);
  const [search, setSearch] = useState<SearchState>({
    query: "",
    places: [],
    status: "idle",
  });
  const requestId = useRef(0);
  const proximityLongitude = proximity?.longitude;
  const proximityLatitude = proximity?.latitude;

  const trimmed = query.trim();
  const parsedQuery = parseCoordinatePair(trimmed);
  const shouldSearch = trimmed.length >= 2 && trimmed !== value?.label && parsedQuery === null;

  useEffect(() => {
    if (!shouldSearch) {
      return;
    }

    const handle = window.setTimeout(async () => {
      const current = ++requestId.current;
      setSearch({ query: trimmed, places: [], status: "loading" });

      try {
        const places = await searchPlaces(
          trimmed,
          proximityLongitude !== undefined && proximityLatitude !== undefined
            ? { longitude: proximityLongitude, latitude: proximityLatitude }
            : undefined,
        );
        if (current !== requestId.current) {
          return;
        }
        setSearch({
          query: trimmed,
          places,
          status: places.length === 0 ? "empty" : "idle",
        });
        setActiveIndex(0);
        setOpen(true);
      } catch {
        if (current !== requestId.current) {
          return;
        }
        setSearch({ query: trimmed, places: [], status: "error" });
      }
    }, 280);

    return () => window.clearTimeout(handle);
  }, [shouldSearch, trimmed, proximityLatitude, proximityLongitude]);

  function selectPlace(place: Place) {
    onChange({
      id: place.id,
      longitude: place.longitude,
      latitude: place.latitude,
      label: place.place_name || place.name,
    });
    setQuery(place.place_name || place.name);
    setOpen(false);
    setSearch({ query: "", places: [], status: "idle" });
    setCoordError(null);
  }

  function applyCoordinates(longitude: number, latitude: number) {
    const stop = stopFromCoordinates(longitude, latitude);
    onChange(stop);
    setQuery(stop.label);
    setLongitudeInput(String(longitude));
    setLatitudeInput(String(latitude));
    setOpen(false);
    setSearch({ query: "", places: [], status: "idle" });
    setCoordError(null);
  }

  function onKeyDown(event: KeyboardEvent<HTMLInputElement>) {
    const parsed = parseCoordinatePair(query);
    const results = search.query === trimmed ? search.places : [];

    if (event.key === "Enter") {
      event.preventDefault();
      if (parsed && results.length === 0) {
        applyCoordinates(parsed.longitude, parsed.latitude);
      } else if (open && results.length > 0) {
        selectPlace(results[activeIndex]);
      }
      return;
    }

    if (!open || results.length === 0) {
      return;
    }

    if (event.key === "ArrowDown") {
      event.preventDefault();
      setActiveIndex((index) => (index + 1) % results.length);
    } else if (event.key === "ArrowUp") {
      event.preventDefault();
      setActiveIndex((index) => (index - 1 + results.length) % results.length);
    } else if (event.key === "Escape") {
      setOpen(false);
    }
  }

  function submitManualCoordinates() {
    const longitude = Number(longitudeInput);
    const latitude = Number(latitudeInput);

    if (
      !Number.isFinite(longitude) ||
      !Number.isFinite(latitude) ||
      longitude < -180 ||
      longitude > 180 ||
      latitude < -90 ||
      latitude > 90
    ) {
      setCoordError("Enter longitude (-180 to 180) and latitude (-90 to 90).");
      return;
    }

    applyCoordinates(longitude, latitude);
  }

  const results = search.query === trimmed ? search.places : [];
  const status = search.query === trimmed ? search.status : "idle";

  return (
    <div className="place-search">
      <label>
        {label}
        <input
          value={query}
          disabled={disabled}
          role="combobox"
          aria-expanded={open}
          aria-controls={listId}
          aria-autocomplete="list"
          autoComplete="off"
          placeholder="Search a place, address, or lon, lat"
          onChange={(event) => {
            setQuery(event.target.value);
            if (event.target.value.trim() === "") {
              onChange(null);
            }
          }}
          onKeyDown={onKeyDown}
          onFocus={() => {
            if (results.length > 0) {
              setOpen(true);
            }
          }}
          onBlur={() => {
            window.setTimeout(() => setOpen(false), 120);
          }}
        />
      </label>
      {value ? (
        <p className="field-caption">{coordinateLabel(value.longitude, value.latitude)}</p>
      ) : null}
      {parsedQuery ? (
        <button
          type="button"
          className="btn-secondary coord-apply"
          onClick={() => applyCoordinates(parsedQuery.longitude, parsedQuery.latitude)}
        >
          Use coordinates {coordinateLabel(parsedQuery.longitude, parsedQuery.latitude)}
        </button>
      ) : null}
      {open && results.length > 0 ? (
        <ul id={listId} role="listbox" className="place-results">
          {results.map((place, index) => (
            <li key={place.id} role="option" aria-selected={index === activeIndex}>
              <button
                type="button"
                className={index === activeIndex ? "is-active" : undefined}
                onMouseDown={(event) => event.preventDefault()}
                onClick={() => selectPlace(place)}
              >
                <strong>{place.name}</strong>
                <span>{place.place_name}</span>
              </button>
            </li>
          ))}
        </ul>
      ) : null}
      {status === "loading" ? <p className="field-caption">Searching…</p> : null}
      {status === "empty" ? <p className="field-caption">No places found.</p> : null}
      {status === "error" ? (
        <p className="field-caption">Place search is unavailable. Enter coordinates instead.</p>
      ) : null}
      <details className="coord-entry">
        <summary>Enter coordinates</summary>
        <div className="coord-grid">
          <label>
            Longitude
            <input
              inputMode="decimal"
              value={longitudeInput}
              disabled={disabled}
              onChange={(event) => setLongitudeInput(event.target.value)}
            />
          </label>
          <label>
            Latitude
            <input
              inputMode="decimal"
              value={latitudeInput}
              disabled={disabled}
              onChange={(event) => setLatitudeInput(event.target.value)}
            />
          </label>
        </div>
        <button type="button" className="btn-secondary coord-apply" onClick={submitManualCoordinates} disabled={disabled}>
          Use these coordinates
        </button>
        {coordError ? <p className="field-caption">{coordError}</p> : null}
      </details>
    </div>
  );
}
