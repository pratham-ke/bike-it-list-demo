import { laravelApiUrl } from "@/lib/laravel";

export async function proxyLaravel(path: string, request: Request): Promise<Response> {
  let upstreamUrl: string;

  try {
    upstreamUrl = `${laravelApiUrl()}${path}`;
  } catch {
    return Response.json(
      { message: "Laravel API URL is not configured." },
      { status: 503 },
    );
  }

  const url = new URL(upstreamUrl);
  const incoming = new URL(request.url);
  incoming.searchParams.forEach((value, key) => {
    url.searchParams.set(key, value);
  });

  const headers: HeadersInit = {
    Accept: request.headers.get("Accept") ?? "application/json",
  };

  const contentType = request.headers.get("Content-Type");
  if (contentType) {
    headers["Content-Type"] = contentType;
  }

  try {
    const response = await fetch(url, {
      method: request.method,
      headers,
      body: request.method === "GET" || request.method === "HEAD" ? undefined : await request.arrayBuffer(),
      cache: "no-store",
    });

    return new Response(await response.arrayBuffer(), {
      status: response.status,
      headers: {
        "Content-Type": response.headers.get("Content-Type") ?? "application/json",
        ...(response.headers.get("Content-Disposition")
          ? { "Content-Disposition": response.headers.get("Content-Disposition") as string }
          : {}),
      },
    });
  } catch {
    return Response.json(
      { message: "The Laravel API is currently unreachable." },
      { status: 503 },
    );
  }
}
