import { laravelApiUrl } from "@/lib/laravel";

export async function POST(request: Request) {
  let upstreamUrl: string;

  try {
    upstreamUrl = `${laravelApiUrl()}/api/routes`;
  } catch {
    return Response.json(
      { message: "Laravel API URL is not configured." },
      { status: 503 },
    );
  }

  let body: unknown;

  try {
    body = await request.json();
  } catch {
    return Response.json({ message: "Request body must be JSON." }, { status: 400 });
  }

  try {
    const response = await fetch(upstreamUrl, {
      method: "POST",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
      },
      body: JSON.stringify(body),
      cache: "no-store",
    });

    return new Response(await response.text(), {
      status: response.status,
      headers: {
        "Content-Type": response.headers.get("Content-Type") ?? "application/json",
      },
    });
  } catch {
    return Response.json(
      { message: "The Laravel API is currently unreachable." },
      { status: 503 },
    );
  }
}
