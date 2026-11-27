import assert from "node:assert/strict";
import { test } from "node:test";
import { buildRoutePayload } from "./routePayload.ts";
import { EVALUATION_DESTINATION, EVALUATION_ORIGIN } from "./evaluation.ts";

const origin = {
  id: "a",
  longitude: EVALUATION_ORIGIN.longitude,
  latitude: EVALUATION_ORIGIN.latitude,
  label: EVALUATION_ORIGIN.label,
};

const destination = {
  id: "b",
  longitude: EVALUATION_DESTINATION.longitude,
  latitude: EVALUATION_DESTINATION.latitude,
  label: EVALUATION_DESTINATION.label,
};

test("buildRoutePayload maps selected places onto the Laravel request body", () => {
  const result = buildRoutePayload({
    origin,
    destination,
    waypoints: [{ id: "via", longitude: -122.1, latitude: 37.5, label: "Via" }],
    avoid: ["toll"],
    alternatives: true,
  });

  assert.equal(result.ok, true);
  if (!result.ok) {
    return;
  }

  assert.deepEqual(result.body, {
    origin_longitude: -122.4192,
    origin_latitude: 37.7792,
    destination_longitude: -121.8914,
    destination_latitude: 37.3378,
    waypoints: [{ longitude: -122.1, latitude: 37.5 }],
    avoid: ["toll"],
    alternatives: true,
  });
});

test("buildRoutePayload requires start and destination and omits empty stops", () => {
  assert.deepEqual(
    buildRoutePayload({
      origin: null,
      destination,
      waypoints: [],
      avoid: [],
      alternatives: false,
    }),
    { ok: false, message: "Choose a start and destination." },
  );

  const skipped = buildRoutePayload({
    origin,
    destination,
    waypoints: [null],
    avoid: [],
    alternatives: false,
  });

  assert.equal(skipped.ok, true);
  if (!skipped.ok) {
    return;
  }

  assert.deepEqual(skipped.body.waypoints, []);
});
