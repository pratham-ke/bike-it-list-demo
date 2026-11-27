import { loadHealth, publicMapToken } from "@/lib/health";
import { TokenRequired } from "@/components/TokenRequired";

export async function RouteScreen() {
  const token = publicMapToken();
  const health = await loadHealth();
  const configuredProvider = health?.routing_provider ?? "unknown";

  if (!token) {
    return (
      <TokenRequired
        configuredProvider={configuredProvider}
        mapboxSecretConfigured={health?.mapbox_secret_configured}
      />
    );
  }

  const { RoutePlanner } = await import("@/components/RoutePlanner");

  return (
    <RoutePlanner mapboxToken={token} configuredProvider={configuredProvider} />
  );
}
