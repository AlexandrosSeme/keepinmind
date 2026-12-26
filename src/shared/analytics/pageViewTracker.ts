import { visitKey, touchVisit } from "./session";
import { LARAVEL_API_URL, LARAVEL_TOKEN_KEY } from "@/shared/api/httpClient";

const PORTAL_TOKEN_KEY = "melos_portal_token";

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
let current: { key: string; id: Promise<number | undefined> } | undefined;

/** Records a page view in the Melos database. Failures stay silent. */
export function trackPageView(path: string): void {
  if (!LARAVEL_API_URL) return;

  const now = Date.now();
  if (path === lastPath && now - lastAt < 1500) return;
  lastPath = path;
  lastAt = now;

  const token = tokenForPath(path);
  const body = {
    session_key: visitKey(),
    path,
    title: document.title || null,
    referrer: document.referrer ? new URL(document.referrer).origin : null,
    hostname: window.location.hostname,
    language: navigator.language || null,
    timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || null,
    screen: `${window.screen.width}x${window.screen.height}`,
    viewport: `${window.innerWidth}x${window.innerHeight}`,
    pixel_ratio: window.devicePixelRatio || 1,
    touch: navigator.maxTouchPoints > 0,
    standalone: standaloneApp(),
  };

  const id = fetch(`${LARAVEL_API_URL}/analytics/page-views`, {
    method: "POST",
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
    body: JSON.stringify(body),
    keepalive: true,
  })
    .then(async (response) =>
      response.ok ? (await response.json()).data?.view_id : undefined,
    )
    .catch(() => undefined);
  current = { key: body.session_key, id };
}

// Count focused, recently active time, never background tab time.
export function monitorActivity(path: string) {
  if (!LARAVEL_API_URL) return;
  let view = current;
  let lastInput = Date.now();
  let since = lastInput;
  let focused = document.hasFocus() && !document.hidden;
  const input = () => {
    const now = Date.now();
    if (now - lastInput > 1800000) {
      trackPageView(path);
      view = current;
    }
    if (!focused || now - lastInput > 60000) since = now;
    lastInput = now;
    focused = document.hasFocus() && !document.hidden;
  };
  const events = ["pointerdown", "keydown", "scroll", "focus"];
  events.forEach((name) => window.addEventListener(name, input, true));
  const send = (leaving = false) => {
    const now = Date.now();
    const seconds = Math.min(
      30,
      Math.floor((Math.min(now, lastInput + 60000) - since) / 1000),
    );
    since = now;
    if (
      seconds < 1 ||
      !focused ||
      (!leaving && (!document.hasFocus() || document.hidden))
    )
      return;
    const token = tokenForPath(path);
    const target = view;
    if (!target) return;
    touchVisit(target.key);
    void target.id
      .then((view_id) => {
        if (!view_id) return;
        return fetch(LARAVEL_API_URL + "/analytics/pulse", {
          method: "POST",
          keepalive: true,
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            ...(token ? { Authorization: "Bearer " + token } : {}),
          },
          body: JSON.stringify({ session_key: target.key, view_id, seconds }),
        });
      })
      .catch(() => {});
  };
  const blur = () => {
    send(true);
    focused = false;
  };
  window.addEventListener("blur", blur);
  window.addEventListener("pagehide", blur);
  const timer = window.setInterval(send, 30000);
  return () => {
    window.clearInterval(timer);
    window.removeEventListener("blur", blur);
    window.removeEventListener("pagehide", blur);
    events.forEach((name) => window.removeEventListener(name, input, true));
    send();
  };
}
