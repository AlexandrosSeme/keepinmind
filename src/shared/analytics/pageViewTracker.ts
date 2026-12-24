import { LARAVEL_API_URL, LARAVEL_TOKEN_KEY } from "@/shared/api/httpClient";

const PORTAL_TOKEN_KEY = "melos_portal_token";

const SESSION_KEY = "melos.analytics.session";

function sessionKey(): string {
  const existing = sessionStorage.getItem(SESSION_KEY);
  if (existing) return existing;
  const created = crypto.randomUUID();
  sessionStorage.setItem(SESSION_KEY, created);
  return created;
}

function tokenForPath(path: string): string | null {
  if (path === "/member" || path.startsWith("/member/")) {
    return localStorage.getItem(PORTAL_TOKEN_KEY);
  }
  return localStorage.getItem(LARAVEL_TOKEN_KEY);
}

function standaloneApp(): boolean {
  return (
    window.matchMedia("(display-mode: standalone)").matches ||
    window.matchMedia("(display-mode: fullscreen)").matches ||
    Boolean((navigator as Navigator & { standalone?: boolean }).standalone)
  );
}

let lastPath = "";
let lastAt = 0;

/** Records a page view in the Melos database. Failures stay silent. */
export function trackPageView(path: string, search: string): void {
  if (!LARAVEL_API_URL) return;

  const now = Date.now();
  if (path === lastPath && now - lastAt < 1500) return;
  lastPath = path;
  lastAt = now;

  const token = tokenForPath(path);
  const body = {
    session_key: sessionKey(),
    path,
    query: search.replace(/^\?/, "") || null,
    title: document.title || null,
    referrer: document.referrer || null,
    hostname: window.location.hostname,
    language: navigator.language || null,
    timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || null,
    screen: `${window.screen.width}x${window.screen.height}`,
    viewport: `${window.innerWidth}x${window.innerHeight}`,
    pixel_ratio: window.devicePixelRatio || 1,
    touch: navigator.maxTouchPoints > 0,
    standalone: standaloneApp(),
  };

  void fetch(`${LARAVEL_API_URL}/analytics/page-views`, {
    method: "POST",
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
    body: JSON.stringify(body),
    keepalive: true,
  }).catch(() => {
    // Analytics must never interrupt the app.
  });
}
