import type { Metadata } from "next";

export const metadata: Metadata = {
  title: "Plan a route — Bike It List",
};

export default function MapLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return children;
}
