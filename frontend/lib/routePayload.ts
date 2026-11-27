import type { Stop } from "./places";

export type RouteRequestBody = {
  origin_longitude: number;
  origin_latitude: number;
  destination_longitude: number;
  destination_latitude: number;
  waypoints: { longitude: number; latitude: number }[];
  avoid: string[];
  alternatives: boolean;
};

export type RoutePayloadResult =
  | { ok: true; body: RouteRequestBody }
  | { ok: false; message: string };

export function buildRoutePayload(input: {
  origin: Stop | null;
  destination: Stop | null;
  waypoints: Array<Stop | null>;
  avoid: string[];
  alternatives: boolean;
}): RoutePayloadResult {
  if (!input.origin || !input.destination) {
    return { ok: false, message: "Choose a start and destination." };
  }

  const waypoints: { longitude: number; latitude: number }[] = [];

  for (const stop of input.waypoints) {
    if (!stop) {
      continue;
    }

    waypoints.push({
      longitude: stop.longitude,
      latitude: stop.latitude,
    });
  }

  return {
    ok: true,
    body: {
      origin_longitude: input.origin.longitude,
      origin_latitude: input.origin.latitude,
      destination_longitude: input.destination.longitude,
      destination_latitude: input.destination.latitude,
      waypoints,
      avoid: [...input.avoid],
      alternatives: input.alternatives,
    },
  };
}
