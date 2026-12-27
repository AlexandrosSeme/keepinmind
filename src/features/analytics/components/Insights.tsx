import { useSorting } from "./useSorting";
import { TrafficTable, type TrafficRow } from "./TrafficTable";
import { CardTitle, MetricGrid, MetricIcon } from "./marks";
import { label } from "../labels";
import { useState, useEffect } from "react";
import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import {
  Activity,
  CalendarDays,
  CalendarRange,
  ChevronDown,
  ChevronRight,
  Clock3,
  DoorOpen,
  Globe,
  LogIn,
  LogOut,
  RefreshCw,
  Search,
  ShieldCheck,
  Smartphone,
  UserX,
  Users,
} from "lucide-react";
import { laravelRequest } from "@/shared/api/httpClient";
import { formatDateTime } from "@/shared/lib/date";
import type { AnalyticsOverview } from "../types";

function initials(name: string) {
  const parts = name.trim().split(/\s+/).filter(Boolean);
  return `${parts[0]?.[0] ?? ""}${parts[1]?.[0] ?? ""}`.toUpperCase() || "?";
}

const memberGroupIcons = {
  day: CalendarDays,
  week: CalendarRange,
  away15: Clock3,
  away30: Clock3,
  never: UserX,
  noVisits: DoorOpen,
  installed: Smartphone,
  browser: Globe,
  noLogin: LogIn,
} as const;

type Counts = Record<string, number>;
type Report = {
  current: Counts;
  previous: Counts;
  events: Counts;
  zone: string;
  heat: Record<string, number[][]>;
  members: Record<string, { id: number; name: string }[]>;
};
type Access = {
  operator: boolean;
  counts: Counts;
  tokens: {
    id: number;
    name: string;
    device: string;
    last: string;
    self: boolean;
  }[];
  system: {
    requests: number;
    errors: number;
    ms: number;
    mail: string;
    failed: number;
    api: string;
    database: string;
  } | null;
};

const duration = (value: number) =>
  Math.floor(value / 60) + ":" + String(value % 60).padStart(2, "0");

function useReport<T>(url: string, refresh = 0) {
  const [result, set] = useState<{ url: string; data?: T; failed?: boolean }>();
  useEffect(() => {
    let valid = true;
    laravelRequest<T>("GET", url)
      .then((data) => {
        if (valid) set({ url, data });
      })
      .catch(() => {
        if (valid) set({ url, failed: true });
      });
    return () => {
      valid = false;
    };
  }, [url, refresh]);
  return result?.url === url ? result : undefined;
}

export function Insights({
  overview,
  members = false,
}: {
  overview?: AnalyticsOverview;
  members?: boolean;
}) {
  const { i18n, t } = useTranslation("analytics"),
    gr = i18n.language.startsWith("el");
  const comparison = useSorting(),
    people = useSorting(1, true),
    hours = useSorting(0),
    actions = useSorting(),
    membersSort = useSorting();
  const [source, choose] = useState("app_page_views");
  const [group, select] = useState("week");
  const [filter, search] = useState("");
  const report = useReport<Report>(
    members
      ? "/analytics/members"
      : "/analytics/insights?period=" +
          encodeURIComponent(overview?.period ?? "today"),
  );
  const data = report?.data;
  if (!data)
    return <p role="status">{report?.failed ? t("loadError") : "…"}</p>;
  if (members) {
    const list = data.members[group].filter((m) =>
      m.name.toLowerCase().includes(filter.toLowerCase()),
    );
    const total = ["installed", "browser", "never"].reduce(
      (n, k) => n + data.members[k].length,
      0,
    );
    const sections = [
      {
        title: gr ? "Χρήση εφαρμογής" : "App usage",
        keys: ["day", "week", "away15", "away30", "never"],
      },
      {
        title: gr ? "Τρόπος εισόδου" : "How they open it",
        keys: ["installed", "browser", "noLogin"],
      },
      {
        title: gr ? "Παρουσία στο γυμναστήριο" : "Gym attendance",
        keys: ["noVisits"],
      },
    ];
    return (
      <section className="ins-panel member-board">
        <header className="ins-board__head">
          <CardTitle icon={Users}>
            {gr ? "Χρήση εφαρμογής από μέλη" : "Member usage"} · {total}
          </CardTitle>
          <p>
            {gr
              ? "Όλο το διαθέσιμο ιστορικό. Οι ομάδες επικαλύπτονται, γι’ αυτό τα ποσοστά δεν αθροίζουν 100%."
              : "All available history. Groups overlap, so shares do not add up to 100%."}
          </p>
        </header>
        <div className="member-workspace">
          <div className="ins-card member-groups">
            {sections.map((section) => (
              <div className="member-groups__section" key={section.title}>
                <small>{section.title}</small>
                {section.keys.map((k) => {
                  const rows = data.members[k] ?? [];
                  const Icon =
                    memberGroupIcons[k as keyof typeof memberGroupIcons] ??
                    Users;
                  return (
                    <button
                      key={k}
                      aria-pressed={group === k}
                      onClick={() => {
                        select(k);
                        search("");
                      }}
                    >
                      <Icon size={14} aria-hidden="true" />
                      <span>{label(k, gr)}</span>
                      <b>{rows.length}</b>
                      <small>
                        {total ? Math.round((rows.length * 100) / total) : 0}%
                      </small>
                    </button>
                  );
                })}
              </div>
            ))}
          </div>
          <div className="ins-card member-people">
            <div className="ins-line">
              <h4>
                {label(group, gr)} · {list.length}
              </h4>
              <label className="member-search">
                <Search size={14} aria-hidden="true" />
                <input
                  type="search"
                  placeholder={t("memberSearch")}
                  value={filter}
                  onChange={(e) => search(e.target.value)}
                />
              </label>
            </div>
            <div className="member-people__list">
              <table className="analysis-table people-table">
                <thead>
                  <tr>{membersSort.controls([gr ? "Όνομα" : "Name"])}</tr>
                </thead>
                <tbody>
                  {membersSort
                    .ordered(list, (m) => m.name)
                    .map((m) => (
                      <tr key={m.id}>
                        <th scope="row" className="is-label">
                          <Link className="member-row" to={"/members/" + m.id}>
                            <span className="km-visits-avatar is-member">
                              {initials(m.name)}
                            </span>
                            <span>{m.name}</span>
                            <ChevronRight size={15} aria-hidden="true" />
                          </Link>
                        </th>
                      </tr>
                    ))}
                </tbody>
              </table>
              {!list.length && <p className="ins-empty">{t("emptyGroup")}</p>}
            </div>
          </div>
        </div>
      </section>
    );
  }
  if (!overview) return null;
  const heat = data.heat[source],
    max = Math.max(1, ...heat.flat());
  const rows = comparison.ordered(Object.entries(data.current), ([k, v], i) => {
    const prev = data.previous[k];
    return [label(k, gr), v, prev, prev ? (v - prev) / prev : null][i];
  });
  const days = hours.ordered(
    heat.map((row, i) => ({ row, i })),
    ({ row, i }, col) => (col === 0 ? i : row[col - 1]),
  );
  return (
    <>
      <div className="ins-columns">
        <section className="ins-panel ins-card">
          <div className="ins-line">
            <CardTitle icon={Activity}>
              {gr
                ? "Σύγκριση με την προηγούμενη περίοδο"
                : "Previous period comparison"}
            </CardTitle>
          </div>
          <small className="ins-card__hint">
            {formatDateTime(overview.from)} – {formatDateTime(overview.to)}
          </small>
          <table className="analysis-table comparison">
            <thead>
              <tr>
                {comparison.controls(
                  gr
                    ? ["Δείκτης", "Τώρα", "Πριν", "Μεταβολή"]
                    : ["Metric", "Now", "Previous", "Change"],
                )}
              </tr>
            </thead>
            <tbody>
              {rows.map(([k, v]) => {
                const prev = data.previous[k],
                  time = k === "duration" || k === "active",
                  change = prev ? Math.round(((v - prev) * 100) / prev) : null;
                return (
                  <tr key={k}>
                    <th scope="row" className="is-label">
                      <span className="ins-row__label">
                        <MetricIcon name={k} />
                        {label(k, gr)}
                      </span>
                    </th>
                    <td className="is-metric">
                      <b>{time ? duration(v) : v}</b>
                    </td>
                    <td className="is-metric">{time ? duration(prev) : prev}</td>
                    <td
                      className={
                        "is-metric " +
                        (v > prev ? "increase" : v < prev ? "decrease" : "")
                      }
                    >
                      {change === null
                        ? v
                          ? gr
                            ? "Νέο"
                            : "New"
                          : "—"
                        : (change > 0 ? "+" : "") + change + "%"}
                    </td>
                  </tr>
                );
              })}
            </tbody>
          </table>
          <p>
            {gr
              ? "Σύγκριση με το αμέσως προηγούμενο διάστημα ίδιας διάρκειας. Χρόνοι σε λεπτά και δευτερόλεπτα."
              : "Compared with the preceding interval of equal length. Times in minutes and seconds."}
          </p>
        </section>
        <section className="ins-panel ins-card">
          <div className="ins-line">
            <CardTitle icon={Users}>
              {gr
                ? "Λογαριασμοί με τις περισσότερες προβολές"
                : "Most views by account"}
            </CardTitle>
          </div>
          <small className="ins-card__hint">
            {gr
              ? "Κατάταξη συνδεδεμένων λογαριασμών στην ίδια περίοδο"
              : "Signed-in accounts ranked for the same period"}
          </small>
          <table className="analysis-table comparison people-table">
            <thead>
              <tr>
                {people.controls(
                  gr
                    ? ["Όνομα", "Προβολές", "Μερίδιο"]
                    : ["Name", "Views", "Share"],
                )}
              </tr>
            </thead>
            <tbody>
              {people
                .ordered(overview.top_people, (r, i) =>
                  i === 0 ? r.name : r.views,
                )
                .map((r, i) => (
                  <tr key={i}>
                    <th scope="row" className="is-label">
                      <span className="visits-person">
                        <span className={`km-visits-avatar is-${r.kind}`}>
                          {initials(r.name)}
                        </span>
                        <span>{r.name}</span>
                      </span>
                    </th>
                    <td className="is-metric">
                      <b>{r.views}</b>
                    </td>
                    <td className="is-metric">
                      {overview.views
                        ? (r.views / overview.views).toLocaleString(
                            i18n.language,
                            { style: "percent", maximumFractionDigits: 1 },
                          )
                        : "—"}
                    </td>
                  </tr>
                ))}
            </tbody>
          </table>
          {!overview.top_people.length && <p>{t("charts.empty")}</p>}
        </section>
      </div>
      <div className="ins-columns">
        <section className="ins-panel ins-card">
          <div className="ins-line">
            <CardTitle icon={Clock3}>
              {gr ? "Ώρες αιχμής" : "Peak hours"} · {data.zone}
            </CardTitle>
            <select
              value={source}
              aria-label={gr ? "Μέτρηση" : "Metric"}
              onChange={(e) => choose(e.target.value)}
            >
              <option value="app_page_views">
                {gr ? "Προβολές εφαρμογής" : "Page views"}
              </option>
              <option value="visits">
                {gr ? "Είσοδοι γυμναστηρίου" : "Gym check-ins"}
              </option>
            </select>
          </div>
          <div className="ins-scroll">
            <table>
              <thead>
                <tr>
                  {hours.controls([
                    gr ? "Ημέρα" : "Day",
                    ...heat[0].map(
                      (_, i) =>
                        String(i * 3).padStart(2, "0") +
                        "–" +
                        String(i * 3 + 3).padStart(2, "0"),
                    ),
                  ])}
                </tr>
              </thead>
              <tbody>
                {days.map(({ row, i }) => (
                  <tr key={i}>
                    <th>
                      {
                        (gr
                          ? "Δευ Τρι Τετ Πεμ Παρ Σαβ Κυρ"
                          : "Mon Tue Wed Thu Fri Sat Sun"
                        ).split(" ")[i]
                      }
                    </th>
                    {row.map((v, j) => (
                      <td
                        key={j}
                        style={{
                          background: v
                            ? "rgba(245,196,0," +
                              (0.18 + (0.82 * v) / max) +
                              ")"
                            : "#f4f4f3",
                        }}
                      >
                        {v || "–"}
                      </td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
        <section className="ins-panel ins-card">
          <CardTitle icon={Activity}>
            {gr
              ? "Ενέργειες · επιτυχή αιτήματα"
              : "Actions · successful requests"}
          </CardTitle>
          {!Object.keys(data.events).length && (
            <p>
              {gr ? "Δεν έχουν καταγραφεί ενέργειες." : "No actions recorded."}
            </p>
          )}
          {!!Object.keys(data.events).length && (
            <div className="sort-strip">
              {actions.controls(
                gr ? ["Ενέργεια", "Πλήθος"] : ["Action", "Count"],
                false,
              )}
            </div>
          )}
          {actions
            .ordered(Object.entries(data.events), ([k, v], i) =>
              i ? v : label(k, gr),
            )
            .map(([k, v]) => (
              <div className="ins-row" key={k}>
                <span className="ins-row__label">
                  <Activity size={14} aria-hidden="true" />
                  {label(k, gr)}
                </span>
                <strong>{v}</strong>
              </div>
            ))}
        </section>
      </div>
    </>
  );
}

export function Security({ overview }: { overview: AnalyticsOverview }) {
  const { i18n, t } = useTranslation("analytics"),
    gr = i18n.language.startsWith("el");
  const [version, refresh] = useState(0),
    [busy, set] = useState(false),
    [error, fail] = useState(false);
  const connections = useSorting();
  const [openGroup, setOpenGroup] = useState<string | null>(null);
  const report = useReport<Access>("/analytics/security", version),
    data = report?.data;
  if (!data)
    return <p role="status">{report?.failed ? t("loadError") : "…"}</p>;
  async function revoke(id: number, name: string) {
    if (
      !window.confirm(
        (gr
          ? "Αποσύνδεση από τη συγκεκριμένη συσκευή; "
          : "Sign out this session? ") + name,
      )
    )
      return;
    set(true);
    fail(false);
    try {
      await laravelRequest("DELETE", "/analytics/access/" + id);
      refresh((n) => n + 1);
    } catch {
      fail(true);
    } finally {
      set(false);
    }
  }
  const pendingGroups = [
    ...overview.pending_devices
      .reduce((map, device) => {
        const list = map.get(device.member_id) ?? [];
        list.push(device);
        map.set(device.member_id, list);
        return map;
      }, new Map<number, typeof overview.pending_devices>())
      .values(),
  ];
  const sessionGroups = [
    ...data.tokens
      .reduce((map, token) => {
        const list = map.get(token.name) ?? [];
        list.push(token);
        map.set(token.name, list);
        return map;
      }, new Map<string, typeof data.tokens>())
      .entries(),
  ].map(([name, items]) => {
    const ordered = [...items].sort(
      (a, b) => Date.parse(b.last) - Date.parse(a.last),
    );
    return {
      name,
      items: ordered,
      last: ordered[0]?.last ?? "",
      devices: [...new Set(ordered.map((item) => item.device))],
    };
  });
  return (
    <section className="ins-panel security-board">
      <MetricGrid
        items={Object.entries(data.counts).map(([k, v]) => ({
          key: k,
          value: v,
          label: label(k, gr),
        }))}
      />
      {pendingGroups.length > 0 && (
        <section className="ins-card">
          <div className="ins-line">
            <CardTitle icon={Smartphone}>
              {gr ? "Συσκευές προς έγκριση" : "Devices waiting for approval"}
            </CardTitle>
          </div>
          <table className="analysis-table people-table">
            <thead>
              <tr>
                <th className="is-label">{gr ? "Μέλος" : "Member"}</th>
                <th className="is-metric">{gr ? "Συσκευή" : "Device"}</th>
              </tr>
            </thead>
            <tbody>
              {pendingGroups.map((devices) => {
                const first = devices[0];
                const labels = [...new Set(devices.map((d) => d.label))];
                return (
                  <tr key={first.member_id}>
                    <th scope="row" className="is-label">
                      <Link
                        className="member-row"
                        to={"/members/" + first.member_id}
                      >
                        <span className="km-visits-avatar is-member">
                          {initials(first.member_name)}
                        </span>
                        <span>{first.member_name}</span>
                      </Link>
                    </th>
                    <td className="is-metric">
                      {labels.join(" · ")}
                      {devices.length > 1
                        ? ` · ${devices.length} ${t("deviceCount")}`
                        : ""}
                    </td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </section>
      )}
      {data.system && (
        <section className="ins-card system-card">
          <CardTitle icon={ShieldCheck}>API · 24h</CardTitle>
          <MetricGrid
            items={[
              {
                key: "requests",
                value: data.system.requests,
                label: gr ? "Αιτήματα" : "Requests",
              },
              {
                key: "ms",
                value: data.system.ms + " ms",
                label: gr ? "Απόκριση" : "Response",
              },
              {
                key: "errors",
                value: data.system.errors,
                label: "HTTP 5xx",
              },
              {
                key: "failed",
                value:
                  (data.system.requests
                    ? (
                        (data.system.failed / data.system.requests) *
                        100
                      ).toFixed(1)
                    : "0") + "%",
                label: "HTTP 4xx/5xx",
              },
            ]}
          />
          <small>
            Laravel {data.system.api} · {data.system.database} · Mail:{" "}
            {data.system.mail}
          </small>
        </section>
      )}
      <section className="ins-card">
        <div className="ins-line">
          <CardTitle icon={Users}>
            {data.operator
              ? gr
                ? "Συνδέσεις μελών και προσωπικού"
                : "Member and staff sessions"
              : gr
                ? "Συνδέσεις μελών"
                : "Member sessions"}{" "}
            · {sessionGroups.length}
          </CardTitle>
          <button onClick={() => refresh((n) => n + 1)}>
            <RefreshCw size={14} aria-hidden="true" />
            {gr ? "Ανανέωση" : "Refresh"}
          </button>
        </div>
        <p>
          {gr
            ? "Κάθε άτομο εμφανίζεται μία φορά. Άνοιξε τη γραμμή για τις συσκευές και την αποσύνδεση."
            : "Each person appears once. Open a row to see devices and sign out."}
        </p>
        {error && <p role="alert">{t("loadError")}</p>}
        <div className="session-scroll">
          <table className="analysis-table session-table">
            <thead>
              <tr>
                {connections.controls(
                  gr
                    ? ["Όνομα", "Συσκευή", "Τελευταία χρήση"]
                    : ["Name", "Device", "Last used"],
                )}
                <th className="is-metric">{gr ? "Ενέργεια" : "Action"}</th>
              </tr>
            </thead>
            <tbody>
              {connections
                .ordered(
                  sessionGroups,
                  (group, i) =>
                    [group.name, group.devices[0], Date.parse(group.last)][i],
                )
                .flatMap((group) => {
                  const many = group.items.length > 1;
                  const expanded = openGroup === group.name;
                  const only = group.items[0];
                  const rows = [
                    <tr key={group.name} className={expanded ? "is-open" : ""}>
                      <th scope="row" className="is-label">
                        <span className="member-row">
                          <span className="km-visits-avatar is-member">
                            {initials(group.name)}
                          </span>
                          <span>
                            {group.name}
                            {many && (
                              <small>
                                {group.items.length} {t("sessionCount")}
                              </small>
                            )}
                          </span>
                        </span>
                      </th>
                      <td>{group.devices.join(" · ")}</td>
                      <td className="is-metric">{formatDateTime(group.last)}</td>
                      <td className="is-metric">
                        {many ? (
                          <button
                            type="button"
                            className="session-toggle"
                            aria-expanded={expanded}
                            onClick={() =>
                              setOpenGroup(expanded ? null : group.name)
                            }
                          >
                            <ChevronDown size={14} aria-hidden="true" />
                            {expanded
                              ? gr
                                ? "Κλείσιμο"
                                : "Close"
                              : gr
                                ? "Συσκευές"
                                : "Devices"}
                          </button>
                        ) : only.self ? (
                          <small>{gr ? "Τρέχουσα" : "Current"}</small>
                        ) : (
                          <button
                            disabled={busy}
                            onClick={() => revoke(only.id, only.name)}
                          >
                            <LogOut size={13} aria-hidden="true" />
                            {gr ? "Αποσύνδεση" : "Sign out"}
                          </button>
                        )}
                      </td>
                    </tr>,
                  ];
                  if (many && expanded) {
                    for (const token of group.items) {
                      rows.push(
                        <tr className="session-child" key={token.id}>
                          <th scope="row" className="is-label">
                            <span className="session-child__label"> </span>
                          </th>
                          <td>{token.device}</td>
                          <td className="is-metric">
                            {formatDateTime(token.last)}
                          </td>
                          <td className="is-metric">
                            {token.self ? (
                              <small>{gr ? "Τρέχουσα" : "Current"}</small>
                            ) : (
                              <button
                                disabled={busy}
                                onClick={() => revoke(token.id, token.name)}
                              >
                                <LogOut size={13} aria-hidden="true" />
                                {gr ? "Αποσύνδεση" : "Sign out"}
                              </button>
                            )}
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
      </section>
    </section>
  );
}

const dimensions: Record<string, [string, string]> = {
  path: ["Σελίδες", "Pages"],
  entry: ["Πρώτη σελίδα", "Entry page"],
  exit: ["Τελευταία σελίδα", "Exit page"],
  hostname: ["Ιστότοπος", "Hostname"],
  referrer: ["Πηγή επίσκεψης", "Referrer"],
  browser: ["Browser", "Browser"],
  os: ["Λειτουργικό", "Operating system"],
  device: ["Συσκευή", "Device"],
  screen: ["Ανάλυση οθόνης", "Screen"],
  language: ["Γλώσσα", "Language"],
  timezone: ["Ζώνη ώρας", "Timezone"],
  viewport: ["Παράθυρο", "Viewport"],
  actor_kind: ["Ρόλος", "Role"],
  standalone: ["Από αρχική οθόνη", "Standalone"],
  touch: ["Οθόνη αφής", "Touch"],
  pixel_ratio: ["Πυκνότητα pixel", "Pixel ratio"],
  ip: ["Διεύθυνση IP", "IP address"],
  domain: ["Domain παραπομπής", "Referring domain"],
  channel: ["Κανάλι", "Channel"],
  event: ["Συμβάν", "Event"],
  country: ["Χώρα", "Country"],
  region: ["Περιφέρεια", "Region"],
  city: ["Πόλη", "City"],
  utmSource: ["Πηγή UTM", "UTM source"],
  utmMedium: ["Μέσο UTM", "UTM medium"],
  utmCampaign: ["Καμπάνια UTM", "UTM campaign"],
  utmContent: ["Περιεχόμενο UTM", "UTM content"],
  utmTerm: ["Όρος UTM", "UTM term"],
  pageviews: ["Προβολές", "Page views"],
  visitors: ["Επισκέπτες", "Visitors"],
  visits: ["Συνεδρίες", "Sessions"],
  bounces: ["Μία προβολή", "Bounces"],
  totaltime: ["Συνολικός χρόνος", "Total time"],
  accounts: ["Λογαριασμοί", "Accounts"],
  ips: ["Διαφορετικές IP", "Distinct IPs"],
  paths: ["Διαφορετικές διαδρομές", "Distinct paths"],
  hosts: ["Ιστότοποι", "Hosts"],
};
type TrafficData =
  | {
      state: "ready";
      stats: Counts;
      rows: (Omit<TrafficRow, "text"> & { label: string })[];
    }
  | { state: "missing" | "unavailable" | "denied" };
export function Traffic({ period }: { period: string }) {
  const { i18n, t } = useTranslation("analytics"),
    gr = i18n.language.startsWith("el");
  const [host, setHost] = useState("local"),
    [type, setType] = useState("path");
  const [version, refresh] = useState(0);
  const local = host === "local";
  const keys = (
    "path entry exit hostname referrer browser os device screen language " +
    (local
      ? "ip timezone viewport actor_kind standalone touch pixel_ratio"
      : "domain channel event country region city utmSource utmMedium utmCampaign utmContent utmTerm")
  ).split(" ");
  const name = (key: string) => dimensions[key]?.[gr ? 0 : 1] ?? key;
  const request = useReport<TrafficData>(
    "/analytics/traffic?" + new URLSearchParams({ host, type, period }),
    version,
  );
  const report = request?.data;
  const caption = local
    ? gr
      ? "Melos · Καταγραφές CRM"
      : "Melos · CRM data"
    : "Umami · " + host;
  const rows =
    report?.state === "ready"
      ? report.rows.map((r) => {
          let text = String(r.label || "");
          if (type === "standalone" || type === "touch")
            text = text === "1" ? t("yes") : t("no");
          if (
            type === "actor_kind" &&
            ["member", "guest", "staff"].includes(text)
          )
            text = t(("kinds." + text) as "kinds.member");
          return { ...r, text: text || "—" };
        })
      : [];
  return (
    <section className="ins-panel ins-card traffic-board">
      <div className="ins-line">
        <CardTitle icon={Globe}>{caption}</CardTitle>
        <div className="ins-controls">
          <select
            aria-label={gr ? "Πηγή" : "Source"}
            value={host}
            onChange={(e) => {
              setHost(e.target.value);
              setType("path");
            }}
          >
            <option value="local">Melos CRM</option>
            {["colosseum.melos.gr", "melos.gr", "www.melos.gr"].map((h) => (
              <option key={h} value={h}>
                Umami · {h}
              </option>
            ))}
          </select>
          <select
            aria-label={gr ? "Ανάλυση" : "Dimension"}
            value={type}
            onChange={(e) => setType(e.target.value)}
          >
            {keys.map((k) => (
              <option key={k} value={k}>
                {name(k)}
              </option>
            ))}
          </select>
        </div>
      </div>
      {!report ? (
        <p role="status">{request?.failed ? t("loadError") : "…"}</p>
      ) : report.state !== "ready" ? (
        <p role="status">
          {report.state === "missing"
            ? gr
              ? "Η σύνδεση με το Umami Cloud χρειάζεται το UMAMI_API_KEY στον server. Οι αναφορές Melos CRM λειτουργούν ανεξάρτητα."
              : "Configure UMAMI_API_KEY on the server to access Umami Cloud. CRM reports remain available."
            : report.state === "denied"
              ? gr
                ? "Έλεγξε το κλειδί και τα δικαιώματα πρόσβασης του Umami."
                : "Check the Umami key and permissions."
              : t("loadError")}{" "}
          <button onClick={() => refresh((v) => v + 1)}>
            {gr ? "Επανάληψη" : "Retry"}
          </button>
        </p>
      ) : (
        <>
          <MetricGrid
            items={Object.entries(report.stats).map(([k, v]) => ({
              key: k,
              value:
                k === "totaltime" ? duration(v) : v.toLocaleString(i18n.language),
              label: name(k),
            }))}
          />
          <TrafficTable
            rows={rows}
            type={type}
            name={name(type)}
            local={local}
            total={
              report.stats[
                ["entry", "exit"].includes(type) ? "visits" : "pageviews"
              ]
            }
          />
        </>
      )}
    </section>
  );
}
