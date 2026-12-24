import i18n from "i18next";
import { LANGUAGES, type Language } from "./languages";

type LocaleModule = { default: Record<string, unknown> };
type LocaleLoader = () => Promise<LocaleModule>;

const loaders: Record<Language, Record<string, LocaleLoader>> = {
  el: {
    layout: () => import("./locales/el/layout"),
    dashboard: () => import("./locales/el/dashboard"),
    members: () => import("./locales/el/members"),
    subscriptions: () => import("./locales/el/subscriptions"),
    payments: () => import("./locales/el/payments"),
    debts: () => import("./locales/el/debts"),
    bookings: () => import("./locales/el/bookings"),
    attendance: () => import("./locales/el/attendance"),
    checkin: () => import("./locales/el/checkin"),
    qrCodes: () => import("./locales/el/qrCodes"),
    announcements: () => import("./locales/el/announcements"),
    notifications: () => import("./locales/el/notifications"),
    settings: () => import("./locales/el/settings"),
    memberPortal: () => import("./locales/el/memberPortal"),
    auth: () => import("./locales/el/auth"),
    staff: () => import("./locales/el/staff"),
    analytics: () => import("./locales/el/analytics"),
  },
  en: {
    layout: () => import("./locales/en/layout"),
    dashboard: () => import("./locales/en/dashboard"),
    members: () => import("./locales/en/members"),
    subscriptions: () => import("./locales/en/subscriptions"),
    payments: () => import("./locales/en/payments"),
    debts: () => import("./locales/en/debts"),
    bookings: () => import("./locales/en/bookings"),
    attendance: () => import("./locales/en/attendance"),
    checkin: () => import("./locales/en/checkin"),
    qrCodes: () => import("./locales/en/qrCodes"),
    announcements: () => import("./locales/en/announcements"),
    notifications: () => import("./locales/en/notifications"),
    settings: () => import("./locales/en/settings"),
    memberPortal: () => import("./locales/en/memberPortal"),
    auth: () => import("./locales/en/auth"),
    staff: () => import("./locales/en/staff"),
    analytics: () => import("./locales/en/analytics"),
  },
};

export const STAFF_NAMESPACES = [
  "auth",
  "layout",
  "dashboard",
  "members",
  "subscriptions",
  "payments",
  "debts",
  "bookings",
  "attendance",
  "checkin",
  "qrCodes",
  "announcements",
  "notifications",
  "settings",
  "staff",
  "analytics",
] as const;

const pending = new Map<string, Promise<void>>();

async function loadBundle(lng: Language, ns: string): Promise<void> {
  if (i18n.hasResourceBundle(lng, ns)) return;
  const key = `${lng}:${ns}`;
  const existing = pending.get(key);
  if (existing) return existing;

  const loader = loaders[lng][ns];
  if (!loader) return;

  const task = loader().then((mod) => {
    i18n.addResourceBundle(lng, ns, mod.default, true, true);
  });
  pending.set(key, task);
  try {
    await task;
  } finally {
    pending.delete(key);
  }
}

/** Load namespaces for both languages so the language switcher stays instant. */
export async function ensureNamespaces(namespaces: readonly string[]): Promise<void> {
  await Promise.all(
    LANGUAGES.flatMap((lng) => namespaces.map((ns) => loadBundle(lng, ns))),
  );
}

export function ensurePortalLocales(): Promise<void> {
  return ensureNamespaces(["memberPortal"]);
}

export function ensureStaffLocales(): Promise<void> {
  return ensureNamespaces(STAFF_NAMESPACES);
}

export function ensureQrLocales(): Promise<void> {
  return ensureNamespaces(["qrCodes"]);
}
