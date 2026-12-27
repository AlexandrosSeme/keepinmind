import { useSorting } from "../components/useSorting";
import React, { useEffect, useState } from "react";
import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import {
  Search,
  X,
  Activity as Pulse,
  ChartNoAxesCombined,
  MonitorSmartphone,
  Users,
  ShieldCheck,
  Globe,
  History,
  ListFilter,
  Laptop,
  Smartphone,
  Tablet,
  CalendarDays,
  ChevronDown,
} from "lucide-react";
import { CardTitle, MetricGrid } from "../components/marks";
import { PageLoader } from "@/shared/ui";
import { formatDate, formatDateTime } from "@/shared/lib/date";
import {
  fetchAnalyticsOverview,
  fetchAnalyticsSession,
  fetchAnalyticsSessions,
} from "../api";
import { Activity, Journey } from "../components/Activity";
import { Platform } from "../components/Platform";
import { Insights, Security, Traffic } from "../components/Insights";
import { pageName, areaName } from "../labels";
import PwaInstalls from "../components/PwaInstalls";
import VisitCharts from "../components/VisitCharts";
import type {
  AnalyticsKind,
  AnalyticsOverview,
  AnalyticsPeriod,
  AnalyticsSession,
  AnalyticsSessionDetail,
} from "../types";
import "./AnalyticsPage.scss";

const PERIODS = ["today", "yesterday", "7d", "30d", "12m"] as const;
const KINDS: AnalyticsKind[] = ["", "staff", "member", "guest"];
const PROFILE_KEYS = [
  "user_id",
  "member_id",
  "code",
  "first_name",
  "last_name",
  "email",
  "phone",
  "home_phone",
  "status",
  "card_status",
  "gender",
  "birth_date",
  "joined_at",
  "address",
  "email_enabled",
  "is_active",
  "last_sign_in_at",
  "phone_verified_at",
  "role",
  "position",
  "specialty",
  "hired_at",
  "staff_active",
  "staff_email",
] as const;
const DATE_KEYS = new Set([
  "birth_date",
  "joined_at",
  "hired_at",
  "last_sign_in_at",
  "phone_verified_at",
]);
const ROLE_KEYS = [
  "admin",
  "owner",
  "manager",
  "trainer",
  "accountant",
  "receptionist",
  "member",
  "guest",
] as const;

function displayName(session: AnalyticsSession, guestLabel: string): string {
  return session.name?.trim() || session.email || guestLabel;
}

function visitPersonKey(session: AnalyticsSession): string {
  if (session.user_id) return `user:${session.user_id}`;
  if (session.member_id) return `member:${session.member_id}`;
  return [
    "guest",
    session.ip ?? "",
    session.device ?? "",
    session.os ?? "",
    session.browser ?? "",
  ].join(":");
}

function initials(name: string): string {
  const parts = name.trim().split(/\s+/).filter(Boolean);
  return `${parts[0]?.[0] ?? ""}${parts[1]?.[0] ?? ""}`.toUpperCase() || "?";
}

function profileValue(
  key: string,
  value: string | number | boolean | null,
  yes: string,
  no: string,
): string {
  if (typeof value === "boolean") return value ? yes : no;
  if (DATE_KEYS.has(key) && typeof value === "string") {
    if (key === "last_sign_in_at" || key === "phone_verified_at")
      return formatDateTime(value);
    const date = new Date(`${value}T00:00:00`);
    return Number.isNaN(date.getTime()) ? value : formatDate(date);
  }
  return String(value);
}

function deviceAlertLabel(
  alert: AnalyticsSession["device_alert"],
  t: (
    key:
      | "alerts.pendingBadge"
      | "alerts.firstPhoneBadge"
      | "alerts.extraBadge"
      | "alerts.sharedBadge",
  ) => string,
): string | null {
  if (!alert) return null;
  if ((alert.pending_extra ?? 0) > 0) return t("alerts.pendingBadge");
  if (alert.pending > 0) return t("alerts.firstPhoneBadge");
  if (alert.shared) return t("alerts.sharedBadge");
  if (alert.devices > 1) return t("alerts.extraBadge");
  return null;
}

const AnalyticsPage: React.FC = () => {
  const { t, i18n } = useTranslation("analytics");
  const gr = i18n.language.startsWith("el");
  const tabs = gr
    ? [
        "Επισκόπηση",
        "Live",
        "Επισκέψεις",
        "Συσκευές & εφαρμογή",
        "Μέλη",
        "Ασφάλεια",
        "Πηγές & Umami",
        "Δραστηριότητα",
      ]
    : [
        "Overview",
        "Live",
        "Visits",
        "Devices & app",
        "Members",
        "Security",
        "Traffic & Umami",
        "Activity",
      ];
  const [tab, go] = useState(0);
  const [page, setPage] = useState(1);
  const {
    controls: orderVisits,
    index: orderIndex,
    dir: orderDir,
  } = useSorting(5, true, () => setPage(1));
  const [meta, setMeta] = useState({
    total: 0,
    last_page: 1,
    audience: {} as Record<string, number>,
  });
  const [custom, showDates] = useState(false);
  const [dates, range] = useState(["", ""]);
  const live = tab === 1,
    feed = live || tab === 2;
  const dialog = React.useRef<HTMLDialogElement>(null);
  const detailRequest = React.useRef(0);
  const [period, setPeriod] = useState<AnalyticsPeriod>("today");
  const [kind, setKind] = useState<AnalyticsKind>("");
  const [search, setSearch] = useState("");
  const [query, setQuery] = useState("");
  const [overview, setOverview] = useState<AnalyticsOverview | null>(null);
  const [sessions, setSessions] = useState<AnalyticsSession[]>([]);
  const [selected, setSelected] = useState<AnalyticsSessionDetail | null>(null);
  const [openVisit, setOpenVisit] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    const timer = window.setTimeout(() => {
      setPage(1);
      setQuery(search.trim());
    }, 250);
    return () => window.clearTimeout(timer);
  }, [search]);

  useEffect(() => {
    detailRequest.current++;
    let cancelled = false;
    let fetching = false;
    setLoading(feed || tab === 0 || tab === 3 || tab === 5);
    setError(null);
    const load = async () => {
      if (fetching) return;
      fetching = true;
      try {
        if (feed) {
          const list = await fetchAnalyticsSessions(
            live ? "live" : period,
            kind,
            query,
            page,
            ["name", "role", "device", "path", "views", "time"][orderIndex],
            orderDir,
          );
          if (cancelled) return;
          setSessions(list.data);
          setMeta(list.meta);
          if (page > list.meta.last_page) setPage(list.meta.last_page);
        } else if (tab === 0 || tab === 3 || tab === 5) {
          const summary = await fetchAnalyticsOverview(period);
          if (cancelled) return;
          setOverview(summary.data);
        }
        setError(null);
      } catch {
        if (!cancelled) setError(t("loadError"));
      } finally {
        fetching = false;
        if (!cancelled) setLoading(false);
      }
    };
    void load();
    const timer = live
      ? window.setInterval(() => {
          if (!document.hidden) void load();
        }, 15000)
      : undefined;
    return () => {
      cancelled = true;
      window.clearInterval(timer);
    };
  }, [period, kind, query, t, page, tab, feed, live, orderIndex, orderDir]);

  useEffect(() => {
    if (selected && !dialog.current?.open) dialog.current?.showModal();
  }, [selected]);

  const openSession = async (
    session: Pick<AnalyticsSession, "session_key">,
  ) => {
    const id = ++detailRequest.current;
    const detail = await fetchAnalyticsSession(session.session_key).catch(
      () => null,
    );
    if (id !== detailRequest.current) return;
    if (detail) setSelected(detail.data);
    else window.alert(t("loadError"));
  };

  const roleLabel = (
    role: string | null,
    sessionKind: AnalyticsSession["kind"],
  ) => {
    const key = (role || sessionKind) as (typeof ROLE_KEYS)[number];
    return ROLE_KEYS.includes(key)
      ? t(`roles.${key}`)
      : role || t(`kinds.${sessionKind}`);
  };

  const openKey = (key: string) => void openSession({ session_key: key });
  const tabOrder = [0, 1, 2, 7, 3, 4, 5, 6];
  const switchTab = (i: number) => {
    go(i);
    setPage(1);
    setSearch("");
    setQuery("");
    setKind("");
    setSelected(null);
    setOpenVisit(null);
  };
  return (
    <div className="km-visits">
      <h1 className="analysis-title">{t("page.title")}</h1>
      {(feed || tab === 7 || tab === 6) && (
        <small className="text-muted">
          {gr
            ? "Η περιοχή εκτιμάται από την IP και μπορεί να διαφέρει από την πραγματική τοποθεσία."
            : "IP-based estimates may differ from the actual location."}{" "}
          <a href="https://db-ip.com/" target="_blank" rel="noreferrer">
            IP Geolocation by DB-IP
          </a>
        </small>
      )}

      <select
        className="compact-filter"
        aria-label={gr ? "Αναφορά" : "Report"}
        value={tab}
        onChange={(e) => switchTab(Number(e.target.value))}
      >
        {tabOrder.map((i) => (
          <option key={i} value={i}>
            {tabs[i]}
          </option>
        ))}
      </select>
      <div className="ins-tabs">
        {tabOrder.map((i) => (
          <button key={i} aria-pressed={tab === i} onClick={() => switchTab(i)}>
            {React.createElement(
              [
                ChartNoAxesCombined,
                Pulse,
                History,
                MonitorSmartphone,
                Users,
                ShieldCheck,
                Globe,
                ListFilter,
              ][i],
              { size: 16, "aria-hidden": true },
            )}
            {tabs[i]}
          </button>
        ))}
      </div>
      {(tab < 4 || tab === 6 || tab === 7) && (
        <div className="km-visits-toolbar">
          {!live && (
            <>
              <select
                className="compact-filter"
                aria-label={gr ? "Περίοδος" : "Period"}
                value={period}
                onChange={(e) => {
                  setPeriod(e.target.value as AnalyticsPeriod);
                  showDates(false);
                  setPage(1);
                }}
              >
                {period.includes(":") && (
                  <option value={period}>{gr ? "Επιλογή" : "Custom"}</option>
                )}
                {PERIODS.map((item) => (
                  <option key={item} value={item}>
                    {t(`periods.${item}`)}
                  </option>
                ))}
              </select>
              <div className="km-visits-pills period-options" role="tablist">
                {PERIODS.map((item) => (
                  <button
                    key={item}
                    type="button"
                    role="tab"
                    aria-selected={!custom && period === item}
                    className={period === item ? "is-active" : ""}
                    onClick={() => {
                      setPeriod(item);
                      showDates(false);
                      setPage(1);
                    }}
                  >
                    {t(`periods.${item}`)}
                  </button>
                ))}
              </div>
              <div className="ins-controls">
                <button
                  aria-pressed={custom}
                  onClick={() => showDates(!custom)}
                >
                  <CalendarDays size={14} aria-hidden="true" />
                  {gr ? "Ημερομηνίες" : "Dates"}
                </button>
                {custom && (
                  <>
                    <input
                      aria-label={gr ? "Από" : "From"}
                      type="date"
                      value={dates[0]}
                      onChange={(e) => range([e.target.value, dates[1]])}
                    />
                    <input
                      aria-label={gr ? "Έως" : "To"}
                      type="date"
                      min={dates[0]}
                      value={dates[1]}
                      onChange={(e) => range([dates[0], e.target.value])}
                    />
                    <button
                      disabled={
                        !dates[0] ||
                        dates[0] > dates[1] ||
                        Date.parse(dates[1]) - Date.parse(dates[0]) >
                          366 * 86400000 ||
                        Date.parse(dates[0]) > Date.now() + 10800000
                      }
                      onClick={() => {
                        setPeriod(`${dates[0]}:${dates[1]}`);
                        setPage(1);
                      }}
                    >
                      {gr ? "Εφαρμογή" : "Apply"}
                    </button>
                  </>
                )}
                {period.includes(":") && (
                  <small>{period.replace(":", " → ")}</small>
                )}
              </div>
            </>
          )}
          {feed && (
            <>
              <div className="km-visits-pills" role="tablist">
                {KINDS.map((item) => (
                  <button
                    key={item || "all"}
                    type="button"
                    role="tab"
                    aria-selected={kind === item}
                    className={kind === item ? "is-active" : ""}
                    onClick={() => {
                      setKind(item);
                      setPage(1);
                    }}
                  >
                    {t(`kinds.${item || "all"}`)}{" "}
                    {item
                      ? (meta.audience[item] ?? 0)
                      : Object.values(meta.audience).reduce((a, b) => a + b, 0)}
                  </button>
                ))}
              </div>
              <label className="km-visits-search">
                <Search size={16} />
                <input
                  value={search}
                  placeholder={t("search")}
                  onChange={(event) => setSearch(event.target.value)}
                />
              </label>
            </>
          )}
        </div>
      )}

      {loading ? (
        <PageLoader />
      ) : error ? (
        <div className="alert alert-danger">{error}</div>
      ) : (
        <>
          {overview && tab === 0 && (
            <>
              <VisitCharts overview={overview} />
              <Insights overview={overview} />
            </>
          )}
          {overview && tab === 3 && (
            <>
              <MetricGrid
                items={[
                  {
                    key: "mobile",
                    value: overview.mobile_sessions,
                    label: t("devices.mobile"),
                    icon: Smartphone,
                  },
                  {
                    key: "desktop",
                    value: overview.desktop_sessions,
                    label: t("devices.desktop"),
                    icon: Laptop,
                  },
                  {
                    key: "tablet",
                    value: overview.tablet_sessions,
                    label: t("devices.tablet"),
                    icon: Tablet,
                  },
                  {
                    key: "sessions",
                    value: overview.sessions,
                    label: t("stats.sessions"),
                    icon: History,
                  },
                ]}
              />
              <PwaInstalls overview={overview} />
            </>
          )}
          {tab === 4 && <Insights members />}
          {tab === 6 && <Traffic period={period} />}
          {overview && tab === 5 && <Security overview={overview} />}
          {feed && (
            <div className="ins-feed">
              {live && (
                <div className="ins-live">
                  <i />
                  {gr
                    ? "Δραστηριότητα στα τελευταία 5 λεπτά · ενημέρωση κάθε 15″"
                    : "Active in the last 5 minutes · updates every 15s"}
                </div>
              )}
              <section className="km-visits-card km-visits-feed visits-board">
                <header>
                  <CardTitle icon={History}>{t("table.name")}</CardTitle>
                  <span>{meta.total}</span>
                </header>
                {sessions.length === 0 ? (
                  <p className="km-visits-empty">{t("table.empty")}</p>
                ) : (
                  <div className="visits-scroll">
                    <table className="analysis-table visits-table">
                      <thead>
                        <tr>
                          {orderVisits(
                            gr
                              ? [
                                  "Όνομα",
                                  "Ρόλος",
                                  "Συσκευή",
                                  "Σελίδα",
                                  "Προβολές",
                                  "Τελευταία επίσκεψη",
                                ]
                              : [
                                  "Name",
                                  "Role",
                                  "Device",
                                  "Page",
                                  "Views",
                                  "Last visit",
                                ],
                          )}
                        </tr>
                      </thead>
                      <tbody>
                        {[
                          ...sessions
                            .reduce((map, session) => {
                              const key = visitPersonKey(session);
                              const list = map.get(key) ?? [];
                              list.push(session);
                              map.set(key, list);
                              return map;
                            }, new Map<string, AnalyticsSession[]>())
                            .entries(),
                        ].flatMap(([key, items]) => {
                          const ordered = [...items].sort(
                            (a, b) =>
                              Date.parse(b.last_seen_at) -
                              Date.parse(a.last_seen_at),
                          );
                          const session = ordered[0];
                          const name = displayName(session, t("detail.guest"));
                          const many = ordered.length > 1;
                          const expanded = openVisit === key;
                          const views = ordered.reduce(
                            (sum, item) => sum + item.views,
                            0,
                          );
                          const active = ordered.some(
                            (item) =>
                              selected?.session.session_key ===
                              item.session_key,
                          );
                          const alertLabel = deviceAlertLabel(
                            session.device_alert,
                            t,
                          );
                          const metaLine = [
                            session.member_code,
                            session.email && session.email !== name
                              ? session.email
                              : null,
                            session.phone,
                            session.area
                              ? "≈ " + areaName(session.area, gr)
                              : null,
                            many
                              ? `${ordered.length} ${t("visitCount")}`
                              : null,
                          ].filter(Boolean);
                          const rows = [
                            <tr
                              key={key}
                              className={
                                (active ? "is-active" : "") +
                                (expanded ? " is-open" : "")
                              }
                              tabIndex={0}
                              onClick={() => {
                                if (many) setOpenVisit(expanded ? null : key);
                                else void openSession(session);
                              }}
                              onKeyDown={(event) => {
                                if (
                                  event.key === "Enter" ||
                                  event.key === " "
                                ) {
                                  event.preventDefault();
                                  if (many)
                                    setOpenVisit(expanded ? null : key);
                                  else void openSession(session);
                                }
                              }}
                            >
                              <th scope="row" className="is-label">
                                <span className="visits-person">
                                  <span
                                    className={`km-visits-avatar is-${session.kind}`}
                                  >
                                    {initials(name)}
                                  </span>
                                  <span className="km-visits-feed__who">
                                    <strong>{name}</strong>
                                    {metaLine.length ? (
                                      <small>{metaLine.join(" · ")}</small>
                                    ) : null}
                                  </span>
                                  {many && (
                                    <ChevronDown
                                      size={15}
                                      aria-hidden="true"
                                      className="visit-expand"
                                    />
                                  )}
                                </span>
                              </th>
                              <td>
                                <span className="km-visits-feed__badges">
                                  <span
                                    className={`km-visits-badge is-${session.kind}`}
                                  >
                                    {roleLabel(session.role, session.kind)}
                                  </span>
                                  {alertLabel && (
                                    <span className="km-visits-badge is-alert">
                                      {alertLabel}
                                    </span>
                                  )}
                                  {session.standalone && (
                                    <span className="km-visits-badge is-pwa">
                                      {t("pwa.badge")}
                                    </span>
                                  )}
                                </span>
                              </td>
                              <td>
                                <span className="km-visits-feed__device">
                                  <Platform compact value={session.device} />
                                  <Platform compact value={session.os} />
                                  <Platform compact value={session.browser} />
                                  {session.ip}
                                </span>
                              </td>
                              <td>
                                <span className="km-visits-path">
                                  {pageName(session.path, gr)}
                                </span>
                              </td>
                              <td className="is-metric">
                                <b>{views}</b>
                              </td>
                              <td className="is-metric">
                                {formatDateTime(session.last_seen_at)}
                              </td>
                            </tr>,
                          ];
                          if (many && expanded) {
                            for (const visit of ordered) {
                              rows.push(
                                <tr
                                  key={visit.session_key}
                                  className={
                                    "visit-child" +
                                    (selected?.session.session_key ===
                                    visit.session_key
                                      ? " is-active"
                                      : "")
                                  }
                                  tabIndex={0}
                                  onClick={(event) => {
                                    event.stopPropagation();
                                    void openSession(visit);
                                  }}
                                  onKeyDown={(event) => {
                                    if (
                                      event.key === "Enter" ||
                                      event.key === " "
                                    ) {
                                      event.preventDefault();
                                      void openSession(visit);
                                    }
                                  }}
                                >
                                  <th scope="row" className="is-label">
                                    <span className="visit-child__label">
                                      {formatDateTime(visit.started_at)}
                                    </span>
                                  </th>
                                  <td>
                                    {visit.standalone && (
                                      <span className="km-visits-badge is-pwa">
                                        {t("pwa.badge")}
                                      </span>
                                    )}
                                  </td>
                                  <td>
                                    <span className="km-visits-feed__device">
                                      <Platform compact value={visit.device} />
                                      <Platform compact value={visit.os} />
                                      <Platform
                                        compact
                                        value={visit.browser}
                                      />
                                      {visit.ip}
                                    </span>
                                  </td>
                                  <td>
                                    <span className="km-visits-path">
                                      {pageName(visit.path, gr)}
                                    </span>
                                  </td>
                                  <td className="is-metric">
                                    <b>{visit.views}</b>
                                  </td>
                                  <td className="is-metric">
                                    {formatDateTime(visit.last_seen_at)}
                                  </td>
                                </tr>,
                              );
                            }
                          }
                          return rows;
                        })}
                      </tbody>
                    </table>
                  </div>
                )}
              </section>

              {meta.last_page > 1 && (
                <div className="ins-controls">
                  <button
                    disabled={page <= 1}
                    onClick={() => setPage(page - 1)}
                  >
                    ←
                  </button>
                  {page} / {meta.last_page}
                  <button
                    disabled={page >= meta.last_page}
                    onClick={() => setPage(page + 1)}
                  >
                    →
                  </button>
                </div>
              )}
            </div>
          )}
          {tab === 7 && (
            <Activity key={period} period={period} open={openKey} />
          )}
          {selected && (
            <dialog
              ref={dialog}
              className="ins-drawer"
              aria-label={t("detail.pages")}
              onClose={() => {
                detailRequest.current++;
                setSelected(null);
              }}
              onClick={(e) => {
                if (e.target === e.currentTarget) dialog.current?.close();
              }}
            >
              <aside className="km-visits-card km-visits-detail">
                <>
                  <header>
                    <div className="km-visits-detail__hero">
                      <span
                        className={`km-visits-avatar is-${selected.session.kind}`}
                      >
                        {initials(
                          displayName(selected.session, t("detail.guest")),
                        )}
                      </span>
                      <div>
                        <h3>
                          {displayName(selected.session, t("detail.guest"))}
                        </h3>
                        <p>
                          {roleLabel(
                            selected.session.role,
                            selected.session.kind,
                          )}
                          {selected.session.member_code
                            ? ` · ${selected.session.member_code}`
                            : ""}
                        </p>
                      </div>
                    </div>
                    <button
                      type="button"
                      className="km-visits-close"
                      onClick={() => dialog.current?.close()}
                      aria-label={t("detail.close")}
                    >
                      <X size={16} />
                    </button>
                  </header>

                  <div className="km-visits-detail__body">
                    <div
                      className="mel-properties"
                      key={selected.session.session_key}
                    >
                      <details open>
                        <summary>
                          {gr ? "Τεχνικά στοιχεία" : "Technical details"}
                        </summary>
                        <div className="km-visits-chips">
                          <span>
                            <Platform value={selected.session.device} />
                          </span>
                          {selected.session.os && (
                            <Platform value={selected.session.os} />
                          )}
                          {selected.session.browser && (
                            <Platform value={selected.session.browser} />
                          )}
                          {selected.session.ip && (
                            <span>IP · {selected.session.ip}</span>
                          )}
                          {selected.session.hostname && (
                            <span>{selected.session.hostname}</span>
                          )}
                          {selected.session.standalone && (
                            <span>{t("pwa.badge")}</span>
                          )}
                        </div>

                        <dl className="km-visits-facts">
                          <div>
                            <dt>
                              {gr
                                ? "Εκτιμώμενη περιοχή (IP)"
                                : "Estimated area (IP)"}
                            </dt>
                            <dd>{areaName(selected.session.area, gr)}</dd>
                          </div>
                          <div>
                            <dt>{t("detail.started")}</dt>
                            <dd>
                              {formatDateTime(selected.session.started_at)}
                            </dd>
                          </div>
                          <div>
                            <dt>{t("detail.contact")}</dt>
                            <dd>
                              {[selected.session.email, selected.session.phone]
                                .filter(Boolean)
                                .join(" · ") || "—"}
                            </dd>
                          </div>
                          <div>
                            <dt>
                              {gr
                                ? "Ανάλυση · Παράθυρο · DPR"
                                : "Screen · Viewport · DPR"}
                            </dt>
                            <dd>
                              {[
                                selected.session.screen,
                                selected.session.viewport,
                                selected.session.pixel_ratio
                                  ? selected.session.pixel_ratio + "×"
                                  : null,
                              ]
                                .filter(Boolean)
                                .join(" · ") || "—"}
                            </dd>
                          </div>
                          <div>
                            <dt>{gr ? "Αφή" : "Touch"}</dt>
                            <dd>
                              {selected.session.touch ? t("yes") : t("no")}
                            </dd>
                          </div>
                          <div>
                            <dt>{t("detail.language")}</dt>
                            <dd>
                              {[
                                selected.session.language,
                                selected.session.timezone,
                              ]
                                .filter(Boolean)
                                .join(" · ") || "—"}
                            </dd>
                          </div>
                          {selected.session.referrer && (
                            <div className="is-wide">
                              <dt>{t("detail.referrer")}</dt>
                              <dd>{selected.session.referrer}</dd>
                            </div>
                          )}
                        </dl>
                        {selected.session.user_agent && (
                          <p className="km-visits-ua">
                            {selected.session.user_agent}
                          </p>
                        )}
                      </details>

                      {selected.member && (
                        <div className="km-visits-profile">
                          <h4>{t("member.title")}</h4>
                          <dl>
                            <div>
                              <dt>
                                {gr ? "Τελευταία κράτηση" : "Latest booking"}
                              </dt>
                              <dd>
                                {selected.member.last_booking?.title || "—"}{" "}
                                {selected.member.last_booking?.at &&
                                  formatDateTime(
                                    selected.member.last_booking.at,
                                  )}
                              </dd>
                            </div>
                            <div>
                              <dt>{t("member.package")}</dt>
                              <dd>
                                {selected.member.package_name ||
                                  t("member.noPackage")}
                              </dd>
                            </div>
                            <div>
                              <dt>{t("member.membership")}</dt>
                              <dd>
                                {selected.member.membership_status ===
                                  "pending" ||
                                selected.member.membership_status ===
                                  "active" ||
                                selected.member.membership_status ===
                                  "frozen" ||
                                selected.member.membership_status ===
                                  "expired" ||
                                selected.member.membership_status ===
                                  "cancelled"
                                  ? t(
                                      `membershipStatus.${selected.member.membership_status}`,
                                    )
                                  : selected.member.membership_status || "—"}
                              </dd>
                            </div>
                            <div>
                              <dt>{t("member.ends")}</dt>
                              <dd>
                                {selected.member.membership_ends_at
                                  ? formatDate(
                                      new Date(
                                        `${selected.member.membership_ends_at}T00:00:00`,
                                      ),
                                    )
                                  : "—"}
                              </dd>
                            </div>
                            <div>
                              <dt>{t("member.lastCheckIn")}</dt>
                              <dd>
                                {selected.member.last_check_in_at
                                  ? formatDateTime(
                                      selected.member.last_check_in_at,
                                    )
                                  : t("member.noCheckIn")}
                              </dd>
                            </div>
                            <div>
                              <dt>{t("member.checkIns")}</dt>
                              <dd>{selected.member.check_ins_30d}</dd>
                            </div>
                          </dl>
                          <div className="km-visits-devices">
                            <h4>{t("member.devices")}</h4>
                            {selected.member.devices.length === 0 ? (
                              <p>—</p>
                            ) : (
                              <ul>
                                {selected.member.devices.map((device) => (
                                  <li
                                    key={device.id}
                                    className={
                                      device.status === "pending"
                                        ? "is-pending"
                                        : ""
                                    }
                                  >
                                    <strong>{device.label}</strong>
                                    <span>
                                      {device.status === "pending"
                                        ? t(
                                            device.kind === "extra"
                                              ? "deviceStatus.pendingExtra"
                                              : "deviceStatus.pendingFirst",
                                          )
                                        : device.status === "approved" ||
                                            device.status === "rejected"
                                          ? t(`deviceStatus.${device.status}`)
                                          : device.status}
                                      {device.last_used_at
                                        ? ` · ${formatDateTime(device.last_used_at)}`
                                        : ""}
                                    </span>
                                    {device.used_by_others &&
                                      device.other_members.length > 0 && (
                                        <span>
                                          {t("member.sharedWith")}{" "}
                                          {device.other_members.join(", ")}
                                        </span>
                                      )}
                                  </li>
                                ))}
                              </ul>
                            )}
                          </div>
                          <Link
                            className="km-visits-member-link"
                            to={`/members/${selected.member.id}`}
                          >
                            {t("alerts.openMember")}
                          </Link>
                        </div>
                      )}

                      {selected.session.profile && (
                        <div className="km-visits-profile">
                          <h4>{t("detail.identity")}</h4>
                          <dl>
                            {PROFILE_KEYS.map((key) => {
                              const value = selected.session.profile?.[key];
                              if (
                                value === null ||
                                value === undefined ||
                                value === ""
                              )
                                return null;
                              return (
                                <div key={key}>
                                  <dt>{t(`profile.${key}`)}</dt>
                                  <dd>
                                    {profileValue(
                                      key,
                                      value,
                                      t("yes"),
                                      t("no"),
                                    )}
                                  </dd>
                                </div>
                              );
                            })}
                          </dl>
                        </div>
                      )}
                      <p className="mel-key">
                        {gr ? "Κωδικός επίσκεψης" : "Visit ID"} ·{" "}
                        {selected.session.session_key}
                      </p>
                    </div>
                    <Journey
                      key={"visit" + selected.session.session_key}
                      detail={selected}
                      open={openKey}
                    />
                  </div>
                </>
              </aside>
            </dialog>
          )}
        </>
      )}
    </div>
  );
};

export default AnalyticsPage;
