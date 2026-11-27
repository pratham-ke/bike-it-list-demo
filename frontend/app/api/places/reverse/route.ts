import { proxyLaravel } from "@/lib/laravel-proxy";

export async function GET(request: Request) {
  return proxyLaravel("/api/places/reverse", request);
}
