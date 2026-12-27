import { useSorting } from "./useSorting";
import { useEffect, useState } from "react";
import { useTranslation } from "react-i18next";
import {
  Eye,
  Zap,
  ChevronLeft,
  ChevronRight,
  RefreshCw,
  Search,
  ListFilter,
  Timer,
  Clock3,
} from "lucide-react";
import { laravelRequest, query } from "@/shared/api/httpClient";
import { pageName, label, areaName } from "../labels";
import type { AnalyticsSessionDetail } from "../types";
import { Platform } from "./Platform";

function initials(name: string) {
  const parts = name.trim().split(/\s+/).filter(Boolean);
  return `${parts[0]?.[0] ?? ""}${parts[1]?.[0] ?? ""}`.toUpperCase() || "?";
}

type Row = {
  id: number;
  created_at: string;
  session_key: string | null;
  actor_name: string | null;
  device: string | null;
  os: string | null;
  browser: string | null;
  ip: string | null;
  area: string | null;
  timezone: string | null;
  hostname: string | null;
  path: string | null;
  action: string | null;
  status: number | null;
};
type Feed = { rows: Row[]; total: number; last: number };
type Open = { open: (key: string) => void };
const kinds = ["all", "views", "events"] as const;
type Kind = (typeof kinds)[number];
function Filters({
  kind,
  change,
  gr,
}: {
  kind: Kind;
  change: (k: Kind) => void;
  gr: boolean;
}) {
  const icons = [ListFilter, Eye, Zap];
  return (
    <div className="mel-filters">
      {kinds.map((k, i) => {
        const Icon = icons[i];
        return (
          <button
            type="button"
            key={k}
            aria-pressed={kind === k}
            onClick={() => change(k)}
          >
            <Icon size={13} aria-hidden="true" />
            {
              (gr
                ? ["Όλα", "Προβολές", "Ενέργειες"]
                : ["All", "Views", "Actions"])[i]
            }
          </button>
        );
      })}
    </div>
  );
}
function relative(at: string, locale: string) {
  const seconds = Math.max(0, Math.floor((Date.now() - Date.parse(at)) / 1000));
  const [n, unit] =
    seconds < 60
      ? ([1, "second"] as const)
      : seconds < 3600
        ? ([60, "minute"] as const)
        : seconds < 86400
          ? ([3600, "hour"] as const)
          : ([86400, "day"] as const);
  return new Intl.RelativeTimeFormat(locale, { numeric: "auto" }).format(
    -Math.floor(seconds / n),
    unit,
  );
}
export function Activity({ period, open }: Open & { period: string }) {
  const { t, i18n } = useTranslation("analytics"),
    gr = i18n.language.startsWith("el");
  const [kind, setKind] = useState<Kind>("all"),
    [page, setPage] = useState(1),
    [search, setSearch] = useState(""),
    [version, refresh] = useState(0);
  const [result, setResult] = useState<{
    url: string;
    version: number;
    data: Feed | null;
  }>();
  const sort = useSorting(4, true, () => setPage(1));
  const url =
    "/analytics/activity" +
    query({
      sort: ["activity", "visit", "area", "device", "time"][sort.index],
      dir: sort.dir,
      period,
      kind,
      page,
      search: search.trim() || undefined,
    });
  useEffect(() => {
    let alive = true;
    const timer = setTimeout(() => {
      void laravelRequest<Feed>("GET", url)
        .catch(() => null)
        .then((data) => {
          if (alive) setResult({ data, url, version });
        });
    }, 250);
    return () => {
      alive = false;
      clearTimeout(timer);
    };
  }, [url, version]);
  const data =
    result?.url === url && result.version === version ? result.data : undefined;
  const hosts = new Set(
    (data?.rows ?? []).map((row) => row.hostname).filter(Boolean),
  );
  return (
    <section className="mel-feed">
      <header>
        <label className="mel-search">
          <Search size={15} aria-hidden="true" />
          <input
            type="search"
            maxLength={120}
            value={search}
            aria-label={gr ? "Αναζήτηση" : "Search"}
            placeholder={
              gr ? "Όνομα, διαδρομή, IP, συσκευή…" : "Name, path, IP, device…"
            }
            onChange={(e) => {
              setSearch(e.target.value);
              setPage(1);
            }}
          />
        </label>
        <Filters
          gr={gr}
          kind={kind}
          change={(k) => {
            setKind(k);
            setPage(1);
          }}
        />
        <button
          aria-label={gr ? "Ανανέωση" : "Refresh"}
          onClick={() => refresh((v) => v + 1)}
        >
          <RefreshCw size={17} />
        </button>
      </header>
      {!data ? (
        <p role="status">
          {data === null ? t("loadError") : gr ? "Φόρτωση…" : "Loading…"}
        </p>
      ) : (
        <>
          <div className="mel-scroll">
            <table>
              <thead>
                <tr>
                  {sort.controls(
                    gr
                      ? [
                          "Δραστηριότητα",
                          "Επίσκεψη",
                          "Τοποθεσία",
                          "Συσκευή",
                          "Ώρα",
                        ]
                      : ["Activity", "Visit", "Location", "Device", "Time"],
                  )}
                </tr>
              </thead>
              <tbody>
                {data.rows.map((r) => {
                  const key = r.session_key;
                  const title = r.action
                    ? label(r.action, gr)
                    : pageName(r.path || "/", gr);
                  const path = r.path || "";
                  const showPath =
                    Boolean(path) &&
                    title !== path &&
                    pageName(path, gr) !== path;
                  const host =
                    hosts.size > 1 && r.hostname ? r.hostname : null;
                  const place = r.area
                    ? areaName(r.area, gr)
                    : r.ip || "—";
                  const placeMeta = [
                    r.area ? r.ip : null,
                    r.timezone,
                  ]
                    .filter(Boolean)
                    .join(" · ");
                  const actor = r.actor_name || (gr ? "Επισκέπτης" : "Guest");
                  const content = (
                    <>
                      {r.action ? <Zap size={16} /> : <Eye size={16} />}
                      {title}
                      {r.status && r.status >= 400 ? " · " + r.status : ""}
                    </>
                  );
                  return (
                    <tr key={(r.action ? "e" : "p") + r.id}>
                      <td>
                        {key ? (
                          <button
                            className="mel-open"
                            onClick={() => open(key)}
                          >
                            {content}
                          </button>
                        ) : (
                          content
                        )}
                        {(showPath || host) && (
                          <small>
                            {[host, showPath ? path : null]
                              .filter(Boolean)
                              .join("")}
                          </small>
                        )}
                      </td>
                      <td>
                        <span className="visits-person">
                          <span className="km-visits-avatar is-member">
                            {initials(actor)}
                          </span>
                          <span className="km-visits-feed__who">
                            <strong>{actor}</strong>
                            {key && <small>{key.slice(0, 8)}</small>}
                          </span>
                        </span>
                      </td>
                      <td>
                        {place}
                        {placeMeta ? <small>{placeMeta}</small> : null}
                      </td>
                      <td>
                        <span className="km-visits-feed__device">
                          <Platform compact value={r.device} />
                          <Platform compact value={r.os} />
                          <Platform compact value={r.browser} />
                        </span>
                      </td>
                      <td title={relative(r.created_at, i18n.language)}>
                        {new Date(r.created_at).toLocaleString(i18n.language)}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
          {!data.rows.length && (
            <p>{gr ? "Δεν βρέθηκε δραστηριότητα." : "No activity found."}</p>
          )}
          <footer>
            {data.total} {gr ? "καταγραφές" : "records"}
            <button
              disabled={page <= 1}
              aria-label={gr ? "Προηγούμενη" : "Previous"}
              onClick={() => setPage(page - 1)}
            >
              <ChevronLeft size={17} />
            </button>
            {page} / {data.last}
            <button
              disabled={page >= data.last}
              aria-label={gr ? "Επόμενη" : "Next"}
              onClick={() => setPage(page + 1)}
            >
              <ChevronRight size={17} />
            </button>
          </footer>
        </>
      )}
    </section>
  );
}

const gap = (a: string, b: string) =>
  Math.max(0, Math.floor((Date.parse(b) - Date.parse(a)) / 1000));
function clock(n: number | null) {
  if (n === null) return "—";
  return [Math.floor(n / 3600), Math.floor(n / 60) % 60, n % 60]
    .slice(n >= 3600 ? 0 : 1)
    .map((v) => String(v).padStart(2, "0"))
    .join(":");
}
export function Journey({
  detail,
  open,
}: Open & { detail: AnalyticsSessionDetail }) {
  const { i18n } = useTranslation(),
    locale = i18n.language,
    gr = locale.startsWith("el");
  const [kind, change] = useState<Kind>("all");
  const { pages, events, session, history, related } = detail;
  const date = (at: string) => new Date(at).toLocaleString(locale);
  const day = (at: string) =>
    new Date(at).toLocaleDateString(locale, { dateStyle: "full" });
  const all = [
    ...pages.map((p, i) => {
      const next = pages[i + 1],
        elapsed = next ? gap(p.created_at, next.created_at) : null;
      const estimate =
        elapsed !== null && elapsed <= 1800
          ? elapsed
          : p.seen_at
            ? gap(p.created_at, p.seen_at)
            : null;
      return {
        at: p.created_at,
        title: pageName(p.path, gr),
        page: p,
        estimate,
      };
    }),
    ...events.map((e) => ({
      at: e.created_at,
      title: label(e.action, gr) + " · " + e.status,
      page: null,
      estimate: null,
    })),
  ]
    .reverse()
    .filter((e) => kind === "all" || (kind === "views") === !!e.page)
    .sort((a, b) => Date.parse(b.at) - Date.parse(a.at));
  const measured = pages.some((p) => p.seen_at || p.active_seconds);
  return (
    <section className="mel-journey">
      <div className="mel-stats">
        {(
          [
            [Eye, gr ? "Προβολές" : "Views", pages.length],
            [Zap, gr ? "Ενέργειες" : "Actions", events.length],
            [
              Clock3,
              gr ? "Διάρκεια" : "Duration",
              clock(gap(session.started_at, session.last_seen_at)),
            ],
            [
              Timer,
              gr ? "Ενεργός χρόνος" : "Active time",
              clock(measured ? detail.active_seconds : null),
            ],
          ] as const
        ).map(([Icon, labelText, value]) => (
          <div key={labelText}>
            <span className="mel-stats__label">
              <Icon size={13} aria-hidden="true" />
              {labelText}
            </span>
            <strong>{value}</strong>
          </div>
        ))}
      </div>
      <p>
        {gr ? "Έναρξη" : "Start"} · {date(session.started_at)}
        <br />
        {gr ? "Τελευταία δραστηριότητα" : "Last activity"} ·{" "}
        {date(session.last_seen_at)}
      </p>
      {history && (
        <p>
          {gr ? "Πρώτη προβολή" : "First view"} · {date(history.first_at)} ·{" "}
          {history.sessions} {gr ? "επισκέψεις" : "visits"}
        </p>
      )}
      {!!related?.length && (
        <select
          aria-label={gr ? "Άλλες επισκέψεις" : "Other visits"}
          value=""
          onChange={(e) => open(e.target.value)}
        >
          <option value="" disabled>
            {gr
              ? "Άλλες επισκέψεις του ίδιου λογαριασμού"
              : "Other visits by this account"}
          </option>
          {related.map((r) => (
            <option key={r.key} value={r.key}>
              {date(r.start)} · {r.views} {gr ? "προβολές" : "views"}
            </option>
          ))}
        </select>
      )}
      <header>
        <strong>{gr ? "Χρονολόγιο" : "Timeline"}</strong>
        <Filters gr={gr} kind={kind} change={change} />
      </header>
      <p>
        {gr
          ? "Η διάρκεια υπολογίζεται μέχρι την επόμενη σελίδα ή την τελευταία μέτρηση. Ο ενεργός χρόνος μετρά μόνο όταν η καρτέλα έχει εστίαση και υπάρχει πρόσφατη δραστηριότητα. Η παύλα σημαίνει ότι δεν υπάρχει μέτρηση."
          : "Duration runs to the next page or last sample. Active time counts recent activity in a focused tab. A dash indicates missing data."}
      </p>
      {!all.length && <p>{gr ? "Δεν υπάρχουν καταγραφές." : "No records."}</p>}
      {all.map(({ at, title, page, estimate }, i) => (
        <div key={i}>
          {(!i || day(all[i - 1].at) !== day(at)) && (
            <div className="mel-day">{day(at)}</div>
          )}
          <div className="mel-step">
            <time dateTime={at}>
              {new Date(at).toLocaleTimeString(locale, { hour12: false })}
            </time>
            {page ? <Eye size={16} /> : <Zap size={16} />}
            <div>
              <b>{title}</b>
              {page && title !== page.path && (
                <small>{page.path}</small>
              )}
            </div>
            {page && (
              <div className="mel-times">
                {gr ? "Διάρκεια" : "Duration"} <b>{clock(estimate)}</b>
                <small>
                  {gr ? "Ενεργός χρόνος" : "Active"}{" "}
                  {clock(page.active_seconds || null)}
                </small>
              </div>
            )}
          </div>
        </div>
      ))}
    </section>
  );
}
