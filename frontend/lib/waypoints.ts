import type { Stop } from "./places";

export type WaypointSlot = { id: string; stop: Stop | null };

let waypointSeq = 0;

export function createWaypointSlot(stop: Stop | null = null): WaypointSlot {
  waypointSeq += 1;
  return { id: `via-${waypointSeq}`, stop };
}

export function addWaypoint(slots: WaypointSlot[], stop: Stop | null = null, max = 8): WaypointSlot[] {
  if (slots.length >= max) {
    return slots;
  }

  return [...slots, createWaypointSlot(stop)];
}

export function removeWaypoint(slots: WaypointSlot[], id: string): WaypointSlot[] {
  return slots.filter((slot) => slot.id !== id);
}

export function moveWaypoint(
  slots: WaypointSlot[],
  index: number,
  direction: -1 | 1,
): WaypointSlot[] {
  const target = index + direction;

  if (index < 0 || index >= slots.length || target < 0 || target >= slots.length) {
    return slots;
  }

  const next = [...slots];
  const [item] = next.splice(index, 1);
  next.splice(target, 0, item);
  return next;
}

export function updateWaypoint(
  slots: WaypointSlot[],
  id: string,
  stop: Stop | null,
): WaypointSlot[] {
  return slots.map((slot) => (slot.id === id ? { ...slot, stop } : slot));
}

export function fillOrAppendWaypoint(slots: WaypointSlot[], stop: Stop, max = 8): WaypointSlot[] {
  const emptyIndex = slots.findIndex((slot) => slot.stop === null);

  if (emptyIndex >= 0) {
    return slots.map((slot, index) => (index === emptyIndex ? { ...slot, stop } : slot));
  }

  return addWaypoint(slots, stop, max);
}

export function committedStops(slots: WaypointSlot[]): Stop[] {
  const stops: Stop[] = [];

  for (const slot of slots) {
    if (slot.stop) {
      stops.push(slot.stop);
    }
  }

  return stops;
}

export function serializeWaypointCoordinates(
  slots: WaypointSlot[],
): { longitude: number; latitude: number }[] {
  return committedStops(slots).map((stop) => ({
    longitude: stop.longitude,
    latitude: stop.latitude,
  }));
}
