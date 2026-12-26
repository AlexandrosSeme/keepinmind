const key = "melos.analytics.session";

export function visitKey() {
  const now = Date.now();
  let id = sessionStorage.getItem(key);
  if (!id || now - Number(sessionStorage.getItem(key + ".last")) > 1800000) {
    id = crypto.randomUUID();
    sessionStorage.setItem(key, id);
  }
  sessionStorage.setItem(key + ".last", String(now));
  return id;
}

export function visitHeaders(): Record<string, string> {
  try {
    return { "X-Melos-Visit": visitKey() };
  } catch {
    return {};
  }
}

export function touchVisit(id: string) {
  if (sessionStorage.getItem(key) === id)
    sessionStorage.setItem(key + ".last", String(Date.now()));
}
