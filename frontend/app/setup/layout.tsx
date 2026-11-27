import type { Metadata } from "next";

export const metadata: Metadata = {
  title: "Setup — Bike It List",
};

export default function SetupLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return children;
}
