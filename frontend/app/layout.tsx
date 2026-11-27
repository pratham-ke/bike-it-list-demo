import type { Metadata } from "next";
import "./globals.css";

export const metadata: Metadata = {
  title: "Bike It List — Route planner",
  description: "KEAE-156 routing evaluation demo for Bike It List.",
};

export default function RootLayout({ children }: LayoutProps<"/">) {
  return (
    <html lang="en">
      <body>{children}</body>
    </html>
  );
}
