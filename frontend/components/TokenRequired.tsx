import { AppHeader } from "@/components/AppHeader";
import {
  coordinateString,
  EVALUATION_DESTINATION,
  EVALUATION_ORIGIN,
} from "@/lib/evaluation";

type TokenRequiredProps = {
  configuredProvider: string;
  mapboxSecretConfigured?: boolean;
};

export function TokenRequired({
  configuredProvider,
  mapboxSecretConfigured,
}: TokenRequiredProps) {
  return (
    <div className="app-frame">
      <AppHeader current="plan" provider={configuredProvider} />
      <main className="setup-main">
        <section className="hero-card">
          <p className="eyebrow">Map display</p>
          <h1>A public Mapbox token is required to show the map</h1>
          <p>
            Add a URL-restricted public token (<code>pk.</code>) to{" "}
            <code>frontend/.env</code> as <code>NEXT_PUBLIC_MAPBOX_ACCESS_TOKEN</code>,
            then recreate the frontend container. Do not put a secret{" "}
            <code>sk.</code> token in the frontend.
          </p>
          <p className="hint">
            <code>docker compose up -d --force-recreate --no-deps frontend</code>
          </p>
          <dl className="flag-list">
            <div>
              <dt>Routing provider</dt>
              <dd>{configuredProvider}</dd>
            </div>
            <div>
              <dt>Public map token</dt>
              <dd>missing</dd>
            </div>
            <div>
              <dt>Backend Mapbox token</dt>
              <dd>{mapboxSecretConfigured ? "set" : "missing"}</dd>
            </div>
          </dl>
          <p>
            You can still post the evaluation pair to Laravel{" "}
            <code>POST /api/routes</code> after a provider is configured:
          </p>
          <p>
            {EVALUATION_ORIGIN.label} ({coordinateString(EVALUATION_ORIGIN)}) →{" "}
            {EVALUATION_DESTINATION.label} ({coordinateString(EVALUATION_DESTINATION)})
          </p>
        </section>
      </main>
    </div>
  );
}
