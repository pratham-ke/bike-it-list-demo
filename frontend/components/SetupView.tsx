import Link from "next/link";
import { AppHeader } from "@/components/AppHeader";
import {
  coordinateString,
  EVALUATION_DESTINATION,
  EVALUATION_ORIGIN,
} from "@/lib/evaluation";
import type { BackendHealth } from "@/lib/health";

type SetupViewProps = {
  backend: {
    ok: boolean;
    url: string;
    data?: BackendHealth;
    error?: string;
  };
  publicMapTokenSet: boolean;
};

function flag(value: boolean | undefined): string {
  if (value === true) {
    return "set";
  }

  if (value === false) {
    return "missing";
  }

  return "unknown";
}

export function SetupView({ backend, publicMapTokenSet }: SetupViewProps) {
  const provider = backend.data?.routing_provider ?? "unknown";

  return (
    <div className="app-frame">
      <AppHeader current="setup" provider={provider} />
      <main className="setup-main">
        <section className="hero-card">
          <p className="eyebrow">KEAE-156 evaluation</p>
          <h1>Demo setup</h1>
          <p>
            This stack evaluates Mapbox and Valhalla behind a shared Laravel
            routing API. The browser never chooses the engine and never sees
            secret tokens or Valhalla URLs.
          </p>
          <Link className="button-link" href="/">
            Open route planner
          </Link>
        </section>

        <section className="status-grid">
          <article className="info-card">
            <p className={publicMapTokenSet ? "status-ok" : "status-warn"}>Frontend</p>
            <dl className="flag-list">
              <div>
                <dt>Next.js</dt>
                <dd>running</dd>
              </div>
              <div>
                <dt>Public map token</dt>
                <dd>{publicMapTokenSet ? "set" : "missing"}</dd>
              </div>
            </dl>
          </article>

          <article className="info-card">
            <p className={backend.ok ? "status-ok" : "status-error"}>Laravel API</p>
            <dl className="flag-list">
              <div>
                <dt>Health</dt>
                <dd>{backend.ok ? "reachable" : backend.error ?? "unreachable"}</dd>
              </div>
              <div>
                <dt>Routing provider</dt>
                <dd>{provider}</dd>
              </div>
              <div>
                <dt>Backend Mapbox token</dt>
                <dd>{flag(backend.data?.mapbox_secret_configured)}</dd>
              </div>
              <div>
                <dt>Valhalla URL</dt>
                <dd>{flag(backend.data?.valhalla_url_configured)}</dd>
              </div>
            </dl>
          </article>
        </section>

        <section className="info-card">
          <h2>Select a provider</h2>
          <p>
            Set <code>ROUTING_PROVIDER</code> in <code>backend/.env</code> to{" "}
            <code>none</code>, <code>mapbox</code>, or <code>valhalla</code>, then
            recreate the backend. This page does not switch engines.
          </p>
          <p className="hint">
            <code>docker compose up -d --force-recreate --no-deps backend</code>
          </p>
          <p>
            Safe default is <code>none</code>. Valhalla <code>motorcycle</code>{" "}
            costing is documented Beta and is not a motorcycle-quality claim.
          </p>
        </section>

        <section className="info-card">
          <h2>Evaluation pair</h2>
          <dl className="flag-list">
            <div>
              <dt>Start</dt>
              <dd>
                {EVALUATION_ORIGIN.label} ({coordinateString(EVALUATION_ORIGIN)})
              </dd>
            </div>
            <div>
              <dt>Destination</dt>
              <dd>
                {EVALUATION_DESTINATION.label} ({coordinateString(EVALUATION_DESTINATION)})
              </dd>
            </div>
          </dl>
        </section>
      </main>
    </div>
  );
}
