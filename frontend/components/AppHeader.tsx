import Link from "next/link";

type AppHeaderProps = {
  current: "plan" | "setup";
  provider?: string;
};

export function AppHeader({ current, provider }: AppHeaderProps) {
  return (
    <header className="topbar">
      <div className="brand">
        <span className="brand-mark" aria-hidden="true" />
        <div>
          <p className="brand-name">Bike It List</p>
          <p className="brand-tag">Route planner demo</p>
        </div>
      </div>
      <nav className="topbar-nav" aria-label="Demo">
        {provider ? (
          <span className="provider-chip" title="Selected in backend/.env">
            Provider: {provider}
          </span>
        ) : null}
        <Link href="/" className={current === "plan" ? "nav-link is-active" : "nav-link"}>
          Plan route
        </Link>
        <Link href="/setup" className={current === "setup" ? "nav-link is-active" : "nav-link"}>
          Setup
        </Link>
      </nav>
    </header>
  );
}
