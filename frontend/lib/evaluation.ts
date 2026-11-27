export const EVALUATION_ORIGIN = {
  longitude: -122.4192,
  latitude: 37.7792,
  label: "San Francisco City Hall",
} as const;

export const EVALUATION_DESTINATION = {
  longitude: -121.8914,
  latitude: 37.3378,
  label: "San Jose City Hall",
} as const;

export const EVALUATION_MAP_CENTER: [number, number] = [-122.1553, 37.5585];
export const EVALUATION_MAP_ZOOM = 8;

export function coordinateString(point: { longitude: number; latitude: number }): string {
  return `${point.longitude}, ${point.latitude}`;
}
