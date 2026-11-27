import { laravelApiUrl } from "@/lib/laravel";
import { SetupView } from "@/components/SetupView";
import { publicMapToken, type BackendHealth } from "@/lib/health";

export const dynamic = "force-dynamic";

type BackendCheck = {
  ok: boolean;
  url: string;
  data?: BackendHealth;
  error?: string;
};

async function loadBackendHealth(): Promise<BackendCheck> {
  let url: string;

  try {
    url = `${laravelApiUrl()}/api/health`;
  } catch {
    return {
      ok: false,
      url: "(not configured)",
      error: "LARAVEL_API_URL is not configured.",
    };
  }

  try {
    const response = await fetch(url, {
      cache: "no-store",
      headers: { Accept: "application/json" },
    });

    if (!response.ok) {
      return {
        ok: false,
        url,
        error: `Laravel responded with HTTP ${response.status}`,
      };
    }

    const data = (await response.json()) as BackendHealth;

    return {
      ok: data.status === "ok",
      url,
      data,
      error: data.status === "ok" ? undefined : "Unexpected health payload",
    };
  } catch (error) {
    const message = error instanceof Error ? error.message : "Unknown error";

    return {
      ok: false,
      url,
      error: message,
    };
  }
}

export default async function SetupPage() {
  const backend = await loadBackendHealth();

  return (
    <SetupView backend={backend} publicMapTokenSet={Boolean(publicMapToken())} />
  );
}
