import React, { useEffect, useMemo, useState } from "react";
import { useTranslation } from "react-i18next";
import {
  Laptop,
  MonitorSmartphone,
  Search,
  Smartphone,
  Tablet,
  X,
} from "lucide-react";
import { PageHeader, PageLoader } from "@/shared/ui";
import { formatDate, formatDateTime } from "@/shared/lib/date";
import {
  fetchAnalyticsOverview,
  fetchAnalyticsSession,
  fetchAnalyticsSessions,
} from "../api";
import type {
  AnalyticsKind,
  AnalyticsOverview,
  AnalyticsPeriod,
  AnalyticsSession,
  AnalyticsSessionDetail,
} from "../types";
import "./AnalyticsPage.scss";

const PERIODS: AnalyticsPeriod[] = ["today", "7d", "30d"];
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
const DATE_KEYS = new Set(["birth_date", "joined_at", "hired_at", "last_sign_in_at", "phone_verified_at"]);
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
    if (key === "last_sign_in_at" || key === "phone_verified_at") return formatDateTime(value);
    const date = new Date(`${value}T00:00:00`);
    return Number.isNaN(date.getTime()) ? value : formatDate(date);
  }
  return String(value);
}

function DeviceIcon({ device }: { device: string | null }) {
  if (device === "mobile") return <Smartphone size={14} />;
  if (device === "tablet") return <Tablet size={14} />;
  return <Laptop size={14} />;
}

const AnalyticsPage: React.FC = () => {
  const { t } = useTranslation("analytics");
  const [period, setPeriod] = useState<AnalyticsPeriod>("today");
  const [kind, setKind] = useState<AnalyticsKind>("");
  const [search, setSearch] = useState("");
  const [query, setQuery] = useState("");
  const [overview, setOverview] = useState<AnalyticsOverview | null>(null);
  const [sessions, setSessions] = useState<AnalyticsSession[]>([]);
  const [selected, setSelected] = useState<AnalyticsSessionDetail | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    const timer = window.setTimeout(() => setQuery(search.trim()), 250);
    return () => window.clearTimeout(timer);
  }, [search]);

  useEffect(() => {
    let cancelled = false;
    setLoading(true);
    setError(null);
    Promise.all([
      fetchAnalyticsOverview(period),
      fetchAnalyticsSessions(period, kind, query),
    ])
      .then(async ([summary, list]) => {
        if (cancelled) return;
        setOverview(summary.data);
        setSessions(list.data);
        const first = list.data[0];
        if (!first) {
          setSelected(null);
          return;
        }
        const detail = await fetchAnalyticsSession(first.session_key).catch(() => null);
        if (!cancelled) setSelected(detail?.data ?? null);
      })
      .catch(() => {
        if (!cancelled) setError(t("loadError"));
      })
      .finally(() => {
        if (!cancelled) setLoading(false);
      });
    return () => {
      cancelled = true;
    };
  }, [period, kind, query, t]);

  const openSession = async (session: AnalyticsSession) => {
    const detail = await fetchAnalyticsSession(session.session_key).catch(() => null);
    if (detail) setSelected(detail.data);
  };

  const maxPageViews = useMemo(
    () => Math.max(1, ...(overview?.top_pages.map((page) => page.views) ?? [1])),
    [overview],
  );
  const maxPeopleViews = useMemo(
    () => Math.max(1, ...(overview?.top_people.map((person) => person.views) ?? [1])),
    [overview],
  );

  const roleLabel = (role: string | null, sessionKind: AnalyticsSession["kind"]) => {
    const key = (role || sessionKind) as (typeof ROLE_KEYS)[number];
    return ROLE_KEYS.includes(key) ? t(`roles.${key}`) : role || t(`kinds.${sessionKind}`);
  };

  const deviceLabel = (device: string | null) => {
    if (device === "mobile" || device === "desktop" || device === "tablet") {
      return t(`devices.${device}`);
    }
    return t("devices.unknown");
  };

  return (
    <div className="km-visits">
      <PageHeader title={t("page.title")} subtitle={t("page.subtitle")} />

      <div className="km-visits-toolbar">
        <div className="km-visits-pills" role="tablist">
          {PERIODS.map((item) => (
            <button
              key={item}
              type="button"
              role="tab"
              aria-selected={period === item}
              className={period === item ? "is-active" : ""}
              onClick={() => setPeriod(item)}
            >
              {t(`periods.${item}`)}
            </button>
          ))}
        </div>
        <div className="km-visits-pills" role="tablist">
          {KINDS.map((item) => (
            <button
              key={item || "all"}
              type="button"
              role="tab"
              aria-selected={kind === item}
              className={kind === item ? "is-active" : ""}
              onClick={() => setKind(item)}
            >
              {t(`kinds.${item || "all"}`)}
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
      </div>

      {loading ? (
        <PageLoader />
      ) : error ? (
        <div className="alert alert-danger">{error}</div>
      ) : (
        <>
          {overview && (
            <div className="km-visits-metrics">
              <article>
                <span>{t("stats.sessions")}</span>
                <strong>{overview.sessions}</strong>
              </article>
              <article>
                <span>{t("stats.people")}</span>
                <strong>{overview.people}</strong>
              </article>
              <article>
                <span>{t("stats.views")}</span>
                <strong>{overview.views}</strong>
              </article>
              <article>
                <span>{t("stats.staff")}</span>
                <strong>{overview.staff_sessions}</strong>
              </article>
              <article>
                <span>{t("stats.members")}</span>
                <strong>{overview.member_sessions}</strong>
              </article>
              <article>
                <span>{t("stats.mobile")}</span>
                <strong>{overview.mobile_sessions}</strong>
              </article>
            </div>
          )}

          {overview && (overview.top_pages.length > 0 || overview.top_people.length > 0) && (
            <div className="km-visits-ranks">
              <section className="km-visits-card">
                <h3>{t("lists.pages")}</h3>
                <ul>
                  {overview.top_pages.map((page) => (
                    <li key={page.path}>
                      <div className="km-visits-rank__row">
                        <span className="km-visits-path">{page.path}</span>
                        <strong>{page.views}</strong>
                      </div>
                      <div className="km-visits-bar">
                        <span style={{ width: `${(page.views / maxPageViews) * 100}%` }} />
                      </div>
                    </li>
                  ))}
                </ul>
              </section>
              <section className="km-visits-card">
                <h3>{t("lists.people")}</h3>
                <ul>
                  {overview.top_people.map((person) => (
                    <li key={`${person.kind}-${person.name}-${person.role}`}>
                      <div className="km-visits-rank__row">
                        <span>
                          {person.name}
                          <em>{roleLabel(person.role, person.kind as AnalyticsSession["kind"])}</em>
                        </span>
                        <strong>{person.views}</strong>
                      </div>
                      <div className="km-visits-bar">
                        <span style={{ width: `${(person.views / maxPeopleViews) * 100}%` }} />
                      </div>
                    </li>
                  ))}
                </ul>
              </section>
            </div>
          )}

          <div className="km-visits-workspace">
            <section className="km-visits-card km-visits-feed">
              <header>
                <h3>{t("table.name")}</h3>
                <span>{sessions.length}</span>
              </header>
              {sessions.length === 0 ? (
                <p className="km-visits-empty">{t("table.empty")}</p>
              ) : (
                <ul>
                  {sessions.map((session) => {
                    const name = displayName(session, t("detail.guest"));
                    const active = selected?.session.session_key === session.session_key;
                    return (
                      <li key={session.session_key}>
                        <button
                          type="button"
                          className={active ? "is-active" : ""}
                          onClick={() => void openSession(session)}
                        >
                          <span className={`km-visits-avatar is-${session.kind}`}>{initials(name)}</span>
                          <span className="km-visits-feed__who">
                            <strong>{name}</strong>
                            {[session.member_code, session.email, session.phone].filter(Boolean).length > 0 && (
                              <small>
                                {[session.member_code, session.email, session.phone].filter(Boolean).join(" · ")}
                              </small>
                            )}
                          </span>
                          <span className={`km-visits-badge is-${session.kind}`}>
                            {roleLabel(session.role, session.kind)}
                          </span>
                          <span className="km-visits-feed__device">
                            <DeviceIcon device={session.device} />
                            {deviceLabel(session.device)}
                            {session.os ? ` · ${session.os}` : ""}
                          </span>
                          <span className="km-visits-path">{session.path}</span>
                          <span className="km-visits-feed__meta">
                            <b>{session.views}</b>
                            <small>{formatDateTime(session.last_seen_at)}</small>
                          </span>
                        </button>
                      </li>
                    );
                  })}
                </ul>
              )}
            </section>

            <aside className="km-visits-card km-visits-detail">
              {selected ? (
                <>
                  <header>
                    <div className="km-visits-detail__hero">
                      <span className={`km-visits-avatar is-${selected.session.kind}`}>
                        {initials(displayName(selected.session, t("detail.guest")))}
                      </span>
                      <div>
                        <h3>{displayName(selected.session, t("detail.guest"))}</h3>
                        <p>
                          {roleLabel(selected.session.role, selected.session.kind)}
                          {selected.session.member_code ? ` · ${selected.session.member_code}` : ""}
                        </p>
                      </div>
                    </div>
                    <button
                      type="button"
                      className="km-visits-close"
                      onClick={() => setSelected(null)}
                      aria-label={t("detail.close")}
                    >
                      <X size={16} />
                    </button>
                  </header>

                  <div className="km-visits-chips">
                    <span>
                      <DeviceIcon device={selected.session.device} />
                      {deviceLabel(selected.session.device)}
                    </span>
                    {selected.session.os && <span>{selected.session.os}</span>}
                    {selected.session.browser && <span>{selected.session.browser}</span>}
                    {selected.session.ip && <span>{selected.session.ip}</span>}
                    {selected.session.hostname && <span>{selected.session.hostname}</span>}
                  </div>

                  <dl className="km-visits-facts">
                    <div>
                      <dt>{t("detail.started")}</dt>
                      <dd>{formatDateTime(selected.session.started_at)}</dd>
                    </div>
                    <div>
                      <dt>{t("detail.contact")}</dt>
                      <dd>
                        {[selected.session.email, selected.session.phone].filter(Boolean).join(" · ") || "—"}
                      </dd>
                    </div>
                    <div>
                      <dt>{t("detail.screen")}</dt>
                      <dd>
                        {[selected.session.screen, selected.session.viewport].filter(Boolean).join(" · ") || "—"}
                      </dd>
                    </div>
                    <div>
                      <dt>{t("detail.language")}</dt>
                      <dd>
                        {[selected.session.language, selected.session.timezone].filter(Boolean).join(" · ") || "—"}
                      </dd>
                    </div>
                    {selected.session.referrer && (
                      <div className="is-wide">
                        <dt>{t("detail.referrer")}</dt>
                        <dd>{selected.session.referrer}</dd>
                      </div>
                    )}
                  </dl>

                  {selected.session.profile && (
                    <div className="km-visits-profile">
                      <h4>{t("detail.identity")}</h4>
                      <dl>
                        {PROFILE_KEYS.map((key) => {
                          const value = selected.session.profile?.[key];
                          if (value === null || value === undefined || value === "") return null;
                          return (
                            <div key={key}>
                              <dt>{t(`profile.${key}`)}</dt>
                              <dd>{profileValue(key, value, t("yes"), t("no"))}</dd>
                            </div>
                          );
                        })}
                      </dl>
                    </div>
                  )}

                  <div className="km-visits-journey">
                    <h4>{t("detail.pages")}</h4>
                    <ol>
                      {selected.pages.map((page) => (
                        <li key={page.id}>
                          <time>{formatDateTime(page.created_at).slice(-5)}</time>
                          <span className="km-visits-path">
                            {page.path}
                            {page.query ? `?${page.query}` : ""}
                          </span>
                        </li>
                      ))}
                    </ol>
                  </div>

                  {selected.session.user_agent && (
                    <p className="km-visits-ua">{selected.session.user_agent}</p>
                  )}
                </>
              ) : (
                <div className="km-visits-placeholder">
                  <MonitorSmartphone size={28} />
                  <p>{t("table.pick")}</p>
                </div>
              )}
            </aside>
          </div>
        </>
      )}
    </div>
  );
};

export default AnalyticsPage;
