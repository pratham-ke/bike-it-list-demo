import { laravelApiUrl } from "@/lib/laravel";

export type BackendHealth = {
  status?: string;
  service?: string;
  routing_provider?: string;
  mapbox_secret_configured?: boolean;
  valhalla_url_configured?: boolean;
};

export async function loadHealth(): Promise<BackendHealth | null> {
  try {
    const response = await fetch(`${laravelApiUrl()}/api/health`, {
      cache: "no-store",
      headers: { Accept: "application/json" },
    });

    if (!response.ok) {
      return null;
    }

    return (await response.json()) as BackendHealth;
  } catch {
    return null;
  }
}

export function publicMapToken(): string {
  return process.env.NEXT_PUBLIC_MAPBOX_ACCESS_TOKEN?.trim() ?? "";
}
