import { proxyLaravel } from "@/lib/laravel-proxy";

export async function POST(request: Request) {
  return proxyLaravel("/api/gpx/import", request);
}
