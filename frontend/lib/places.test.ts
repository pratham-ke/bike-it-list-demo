import assert from "node:assert/strict";
import { test } from "node:test";
import { parseCoordinatePair, stopFromCoordinates, stopFromPlace } from "./places.ts";

test("parseCoordinatePair reads GeoJSON longitude, latitude", () => {
  assert.deepEqual(parseCoordinatePair("-122.4192, 37.7792"), {
    longitude: -122.4192,
    latitude: 37.7792,
  });
});

test("parseCoordinatePair reads latitude, longitude when the second value cannot be latitude", () => {
  assert.deepEqual(parseCoordinatePair("37.7792, -122.4192"), {
    latitude: 37.7792,
    longitude: -122.4192,
  });
});

test("parseCoordinatePair rejects empty, short, and out-of-range queries", () => {
  assert.equal(parseCoordinatePair(""), null);
  assert.equal(parseCoordinatePair("San Jose"), null);
  assert.equal(parseCoordinatePair("200, 37"), null);
});

test("stopFromPlace keeps the provider coordinates and display name", () => {
  const stop = stopFromPlace({
    id: "poi.1",
    name: "City Hall",
    place_name: "San Francisco City Hall, San Francisco, California",
    longitude: -122.4192,
    latitude: 37.7792,
  });

  assert.equal(stop.longitude, -122.4192);
  assert.equal(stop.latitude, 37.7792);
  assert.equal(stop.label, "San Francisco City Hall, San Francisco, California");
});

test("stopFromCoordinates labels the point without inventing a place name", () => {
  const stop = stopFromCoordinates(-121.8914, 37.3378);
  assert.equal(stop.longitude, -121.8914);
  assert.equal(stop.latitude, 37.3378);
  assert.match(stop.label, /-121\.89140, 37\.33780/);
});
