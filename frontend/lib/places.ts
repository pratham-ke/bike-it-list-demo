export type Place = {
  id: string;
  name: string;
  place_name: string;
  longitude: number;
  latitude: number;
};

export type Stop = {
  id: string;
  longitude: number;
  latitude: number;
  label: string;
};

export function stopFromPlace(place: Place): Stop {
  return {
    id: place.id,
    longitude: place.longitude,
    latitude: place.latitude,
    label: place.place_name || place.name,
  };
}

export function coordinateLabel(longitude: number, latitude: number): string {
  return `${longitude.toFixed(5)}, ${latitude.toFixed(5)}`;
}

export function parseCoordinatePair(
  query: string,
): { longitude: number; latitude: number } | null {
  const match = query.trim().match(/^(-?\d+(?:\.\d+)?)\s*[, ]\s*(-?\d+(?:\.\d+)?)$/);

  if (!match) {
    return null;
  }

  const first = Number(match[1]);
  const second = Number(match[2]);

  if (!Number.isFinite(first) || !Number.isFinite(second)) {
    return null;
  }

  const firstIsLatitude = first >= -90 && first <= 90;
  const secondIsLatitude = second >= -90 && second <= 90;
  const firstIsLongitude = first >= -180 && first <= 180;
  const secondIsLongitude = second >= -180 && second <= 180;

  if (firstIsLatitude && secondIsLongitude && Math.abs(second) > 90) {
    return { latitude: first, longitude: second };
  }

  if (firstIsLongitude && secondIsLatitude) {
    return { longitude: first, latitude: second };
  }

  return null;
}

export function stopFromCoordinates(longitude: number, latitude: number, id?: string): Stop {
  return {
    id: id ?? `coord-${longitude}-${latitude}`,
    longitude,
    latitude,
    label: coordinateLabel(longitude, latitude),
  };
}

export async function searchPlaces(
  query: string,
  proximity?: { longitude: number; latitude: number },
  signal?: AbortSignal,
): Promise<Place[]> {
  const params = new URLSearchParams({ q: query });

  if (proximity) {
    params.set("proximity_longitude", String(proximity.longitude));
    params.set("proximity_latitude", String(proximity.latitude));
  }

  const response = await fetch(`/api/places/search?${params.toString()}`, {
    headers: { Accept: "application/json" },
    signal,
  });

  if (!response.ok) {
    throw new Error("Place search failed.");
  }

  const data = (await response.json()) as { places?: Place[] };

  return data.places ?? [];
}

export async function reverseGeocode(
  longitude: number,
  latitude: number,
  signal?: AbortSignal,
): Promise<Place | null> {
  const params = new URLSearchParams({
    longitude: String(longitude),
    latitude: String(latitude),
  });

  const response = await fetch(`/api/places/reverse?${params.toString()}`, {
    headers: { Accept: "application/json" },
    signal,
  });

  if (!response.ok) {
    return null;
  }

  const data = (await response.json()) as { place?: Place | null };

  return data.place ?? null;
}

export async function nearbyPlaces(
  longitude: number,
  latitude: number,
): Promise<Place[]> {
  const params = new URLSearchParams({
    longitude: String(longitude),
    latitude: String(latitude),
  });

  const response = await fetch(`/api/places/nearby?${params.toString()}`, {
    headers: { Accept: "application/json" },
  });

  if (!response.ok) {
    return [];
  }

  const data = (await response.json()) as { places?: Place[] };

  return data.places ?? [];
}
