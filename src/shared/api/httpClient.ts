import { visitHeaders } from "@/shared/analytics/session";
/**
 * Talks only to the Laravel API configured by VITE_LARAVEL_API_URL.
 */
import { ApiError } from "./apiError";
import {
  adaptIncoming,
  adaptOutgoing,
  aliasPath,
  roleSlugFromOutgoing,
  toLaravelSearch,
  withoutRoleSlug,
} from "./laravelAdapt";

export { ApiError };

/** Sanctum bearer token saved by staff login. */
export const LARAVEL_TOKEN_KEY = "token";

/** Empty when `.env` has no VITE_LARAVEL_API_URL. */
export const LARAVEL_API_URL = (import.meta.env.VITE_LARAVEL_API_URL ?? "").replace(
  /\/$/,
  "",
);

const API_BASE = LARAVEL_API_URL;

function requireLaravel(): void {
  if (!LARAVEL_API_URL) {
    throw new ApiError(0, "VITE_LARAVEL_API_URL is not set in .env");
  }
}

let roleIds: Map<string, number> | null = null;

async function laravelRoleId(slug: string): Promise<number | undefined> {
  if (!roleIds) {
    const payload = await laravelCall("GET", "/roles");
    const rows = Array.isArray(payload) ? payload : [];
    roleIds = new Map();
    rows.forEach((row) => {
      if (
        row &&
        typeof row === "object" &&
        "id" in row &&
        "slug" in row &&
        typeof row.slug === "string" &&
        typeof row.id === "number"
      ) {
        roleIds?.set(row.slug, row.id);
      }
    });
  }
  return roleIds.get(slug);
}

async function laravelCall(
  method: "GET" | "POST" | "PUT" | "PATCH" | "DELETE",
  pathAndQuery: string,
  body?: unknown,
): Promise<unknown> {
  const queryAt = pathAndQuery.indexOf("?");
  const pathname = aliasPath(queryAt === -1 ? pathAndQuery : pathAndQuery.slice(0, queryAt));
  const search = toLaravelSearch(
    new URLSearchParams(queryAt === -1 ? "" : pathAndQuery.slice(queryAt + 1)),
  );
  let outgoing = adaptOutgoing(pathname, body);
  const slug = roleSlugFromOutgoing(outgoing);
  if (slug) {
    outgoing = withoutRoleSlug({
      ...(outgoing as Record<string, unknown>),
      role_id: await laravelRoleId(slug),
    });
  }

  const token = localStorage.getItem(LARAVEL_TOKEN_KEY);
  const headers: Record<string, string> = { Accept: "application/json", ...visitHeaders() };
  if (outgoing !== undefined) headers["Content-Type"] = "application/json";
  if (token) headers.Authorization = `Bearer ${token}`;

  const verb = method === "PATCH" ? "PUT" : method;
  if (pathname.startsWith("/finance/debts")) search.set("limit", search.get("per_page") ?? "100");
  const first = await fetch(`${LARAVEL_API_URL}${pathname}?${search.toString()}`, {
    method: verb,
    headers,
    body: outgoing === undefined ? undefined : JSON.stringify(outgoing),
  });
  const page = await readLaravel(first, `${verb} ${pathname}`);
  const rows = adaptIncoming(pathname, page.data);

  if (
    method === "GET" &&
    Array.isArray(rows) &&
    page.lastPage > 1 &&
    !pathname.startsWith("/finance/debts")
  ) {
    const rest: unknown[] = [];
    const pageCap = pathname.startsWith("/entrance-logs") ? 40 : 10;
    for (let pageNo = 2; pageNo <= Math.min(page.lastPage, pageCap); pageNo += 1) {
      search.set("page", String(pageNo));
      const next = await fetch(`${LARAVEL_API_URL}${pathname}?${search.toString()}`, {
        method: "GET",
        headers,
      });
      const more = await readLaravel(next, `GET ${pathname}`);
      const adapted = adaptIncoming(pathname, more.data);
      if (Array.isArray(adapted)) rest.push(...adapted);
    }
    return [...rows, ...rest];
  }

  return rows;
}

async function readLaravel(
  response: Response,
  label: string,
): Promise<{ data: unknown; lastPage: number; total: number }> {
  if (response.status === 204) return { data: undefined, lastPage: 1, total: 0 };
  const payload = (await response.json().catch(() => null)) as {
    data?: unknown;
    message?: string;
    errors?: Record<string, string[] | string>;
    meta?: { last_page?: number; total?: number };
  } | null;
  if (!response.ok) {
    const fieldErrors = payload?.errors
      ? Object.entries(payload.errors)
          .flatMap(([field, messages]) => {
            const list = Array.isArray(messages) ? messages : [messages];
            return list.map((message) => `${field}: ${message}`);
          })
          .join(" ")
      : "";
    const message = [payload?.message, fieldErrors].filter(Boolean).join(" ");
    throw new ApiError(response.status, message || `${label} failed (${response.status})`);
  }
  const data = payload && "data" in payload ? payload.data : payload;
  return {
    data,
    lastPage: payload?.meta?.last_page ?? 1,
    total: payload?.meta?.total ?? (Array.isArray(data) ? data.length : 0),
  };
}

async function request<T>(
  method: "GET" | "POST" | "PUT" | "PATCH" | "DELETE",
  path: string,
  body?: unknown,
): Promise<T> {
  requireLaravel();
  return (await laravelCall(method, path, body)) as T;
}

/** Builds a query string, skipping undefined values. */
export function query(params: Record<string, string | number | boolean | undefined>) {
  const search = new URLSearchParams();
  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined) search.set(key, String(value));
  });
  const text = search.toString();
  return text ? `?${text}` : "";
}

export const api = {
  get: <T>(path: string) => request<T>("GET", path),
  post: <T>(path: string, body: unknown) => request<T>("POST", path, body),
  put: <T>(path: string, body: unknown) => request<T>("PUT", path, body),
  patch: <T>(path: string, body: unknown) => request<T>("PATCH", path, body),
  delete: (path: string) => request<unknown>("DELETE", path),
};

/** GET that resolves to null on 404 instead of throwing. */
export async function getOrNull<T>(path: string): Promise<T | null> {
  try {
    return await api.get<T>(path);
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) return null;
    throw error;
  }
}

/** Total number of records. Laravel uses paginator `meta.total`. */
export async function countRecords(collection: string): Promise<number> {
  requireLaravel();
  const pathname = aliasPath(`/${collection}`);
  const token = localStorage.getItem(LARAVEL_TOKEN_KEY);
  const response = await fetch(`${LARAVEL_API_URL}${pathname}?per_page=1`, {
    headers: {
      Accept: "application/json",
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
  });
  const page = await readLaravel(response, `GET ${pathname}`);
  if (isRow(page.data) && Array.isArray(page.data.invoices)) {
    return page.data.invoices.length;
  }
  return page.total;
}

function isRow(value: unknown): value is { invoices?: unknown[] } {
  return typeof value === "object" && value !== null;
}

/** Round-trip time of a tiny request in ms; throws when the API is down. */
export async function pingApi(): Promise<number> {
  requireLaravel();
  const started = performance.now();
  const response = await fetch(`${LARAVEL_API_URL}/ping`, {
    headers: { Accept: "application/json" },
  });
  if (!response.ok) throw new ApiError(response.status, "API ping failed");
  return Math.round(performance.now() - started);
}

export const API_BASE_URL = API_BASE;
export async function laravelRequest<T>(
  method: "GET" | "POST" | "PUT" | "PATCH" | "DELETE",
  path: string,
  body?: unknown,
): Promise<T> {
  if (!LARAVEL_API_URL) {
    throw new ApiError(0, "VITE_LARAVEL_API_URL is not set in .env");
  }
  const token = localStorage.getItem(LARAVEL_TOKEN_KEY);
  const headers: Record<string, string> = { Accept: "application/json", ...visitHeaders() };
  if (body !== undefined) headers["Content-Type"] = "application/json";
  if (token) headers.Authorization = `Bearer ${token}`;

  const response = await fetch(`${LARAVEL_API_URL}${path}`, {
    method,
    headers,
    body: body === undefined ? undefined : JSON.stringify(body),
  });
  const payload = (await response.json().catch(() => null)) as
    | (T & { message?: string })
    | null;
  if (!response.ok) {
    throw new ApiError(
      response.status,
      payload?.message ?? `${method} ${path} failed (${response.status})`,
    );
  }
  return payload as T;
}

