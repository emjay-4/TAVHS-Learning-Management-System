export class ApiError extends Error {
  constructor(
    public status: number,
    message: string,
    public errors: Record<string, string[]> = {},
  ) {
    super(message);
  }
}

function xsrfToken() {
  const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
  return match ? decodeURIComponent(match[1]) : "";
}

export async function api<T = unknown>(
  path: string,
  options: { method?: string; body?: object | FormData } = {},
): Promise<T> {
  const method = options.method ?? "GET";
  const headers: Record<string, string> = { Accept: "application/json" };

  if (method !== "GET") {
    if (!xsrfToken()) await fetch("/sanctum/csrf-cookie");
    headers["X-XSRF-TOKEN"] = xsrfToken();
  }

  let body: BodyInit | undefined;
  if (options.body instanceof FormData) {
    body = options.body;
  } else if (options.body) {
    headers["Content-Type"] = "application/json";
    body = JSON.stringify(options.body);
  }

  const res = await fetch(`/api/${path}`, { method, headers, body, cache: "no-store" });

  if (res.status === 204) return undefined as T;
  const data = await res.json().catch(() => null);

  if (!res.ok || data === null) {
    if (res.status === 401 && path !== "me") window.dispatchEvent(new Event("tavhs:signed-out"));
    const message =
      res.status === 419
        ? "Your session expired. Reload the page and try again."
        : res.status === 429
          ? "Too many tries. Wait a minute, then try again."
          : res.status >= 500 || data === null
            ? "The server could not be reached. Check that the backend is running."
            : data.message;
    throw new ApiError(res.status, message, data?.errors);
  }

  return data as T;
}

export function query(params: Record<string, string | number | undefined | null>) {
  const search = new URLSearchParams();
  for (const [key, value] of Object.entries(params)) {
    if (value !== undefined && value !== null && value !== "") search.set(key, String(value));
  }
  const text = search.toString();
  return text ? `?${text}` : "";
}
