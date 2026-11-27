import assert from "node:assert/strict";
import { test } from "node:test";
import {
  addWaypoint,
  committedStops,
  createWaypointSlot,
  fillOrAppendWaypoint,
  moveWaypoint,
  removeWaypoint,
  serializeWaypointCoordinates,
  updateWaypoint,
  type WaypointSlot,
} from "./waypoints.ts";
import { buildRoutePayload } from "./routePayload.ts";

const oakland = {
  id: "oakland",
  longitude: -122.2711,
  latitude: 37.8044,
  label: "Oakland",
};

const paloAlto = {
  id: "palo-alto",
  longitude: -122.161,
  latitude: 37.4419,
  label: "Palo Alto",
};

const origin = {
  id: "a",
  longitude: -122.4192,
  latitude: 37.7792,
  label: "Start",
};

const destination = {
  id: "b",
  longitude: -121.8914,
  latitude: 37.3378,
  label: "End",
};

test("createWaypointSlot issues unique ids without Date.now collisions", () => {
  const first = createWaypointSlot(null);
  const second = createWaypointSlot(oakland);
  assert.notEqual(first.id, second.id);
  assert.equal(first.stop, null);
  assert.equal(second.stop, oakland);
});

test("add, remove, reorder, and edit keep UI order for the serialized payload", () => {
  let slots: WaypointSlot[] = [];
  slots = addWaypoint(slots, null);
  slots = addWaypoint(slots, paloAlto);
  assert.equal(slots.length, 2);
  assert.equal(slots[0].stop, null);
  assert.equal(slots[1].stop?.label, "Palo Alto");

  slots = updateWaypoint(slots, slots[0].id, oakland);
  assert.equal(slots[0].stop?.label, "Oakland");
  assert.equal(slots[1].stop?.label, "Palo Alto");

  const idsBeforeMove = slots.map((slot) => slot.id);
  slots = moveWaypoint(slots, 1, -1);
  assert.deepEqual(
    slots.map((slot) => slot.id),
    [idsBeforeMove[1], idsBeforeMove[0]],
  );
  assert.deepEqual(serializeWaypointCoordinates(slots), [
    { longitude: paloAlto.longitude, latitude: paloAlto.latitude },
    { longitude: oakland.longitude, latitude: oakland.latitude },
  ]);

  slots = removeWaypoint(slots, slots[0].id);
  assert.deepEqual(serializeWaypointCoordinates(slots), [
    { longitude: oakland.longitude, latitude: oakland.latitude },
  ]);
});

test("empty slots are omitted from the route payload and never send 0,0 or map-center leftovers", () => {
  const empty = addWaypoint([], null);
  const mixed = updateWaypoint(empty, empty[0].id, oakland);
  const withBlank = addWaypoint(mixed, null);

  assert.deepEqual(serializeWaypointCoordinates(withBlank), [
    { longitude: oakland.longitude, latitude: oakland.latitude },
  ]);

  const payload = buildRoutePayload({
    origin,
    destination,
    waypoints: committedStops(withBlank),
    avoid: [],
    alternatives: false,
  });

  assert.equal(payload.ok, true);
  if (!payload.ok) {
    return;
  }

  assert.deepEqual(payload.body.waypoints, [
    { longitude: oakland.longitude, latitude: oakland.latitude },
  ]);
});

test("map-click fillOrAppendWaypoint uses the first empty slot then appends", () => {
  let slots = addWaypoint([], null);
  const emptyId = slots[0].id;
  slots = fillOrAppendWaypoint(slots, oakland);
  assert.equal(slots[0].id, emptyId);
  assert.equal(slots[0].stop?.label, "Oakland");

  slots = fillOrAppendWaypoint(slots, paloAlto);
  assert.equal(slots.length, 2);
  assert.deepEqual(
    committedStops(slots).map((stop) => stop.label),
    ["Oakland", "Palo Alto"],
  );
});

test("addWaypoint stops at eight slots", () => {
  let slots: WaypointSlot[] = [];
  for (let index = 0; index < 10; index += 1) {
    slots = addWaypoint(slots, oakland);
  }
  assert.equal(slots.length, 8);
});
