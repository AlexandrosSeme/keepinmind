import { useSorting } from "./useSorting";
import { TrafficTable, type TrafficRow } from "./TrafficTable";
import { label } from "../labels";
import { useState, useEffect } from "react";
import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { laravelRequest } from "@/shared/api/httpClient";
import { formatDateTime } from "@/shared/lib/date";
import type { AnalyticsOverview } from "../types";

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
    return (
      <section className="ins-panel">
        <h3>
          {gr ? "Χρήση εφαρμογής από μέλη · τώρα" : "Member usage · current"} (
          {total})
        </h3>
        <p>
          {gr
            ? "Τα στοιχεία αφορούν όλο το διαθέσιμο ιστορικό. Επίλεξε ομάδα για να δεις τα μέλη της."
            : "All available history. Select a group to view members."}
        </p>
        <div className="member-workspace">
          <div className="member-groups">
            {Object.entries(data.members).map(([k, rows]) => (
              <button
                key={k}
                aria-pressed={group === k}
                onClick={() => {
                  select(k);
                  search("");
                }}
              >
                {label(k, gr)}
                <b>{rows.length}</b>
                <small>
                  {total ? Math.round((rows.length * 100) / total) : 0}%
                </small>
              </button>
            ))}
          </div>
          <div>
            <div className="ins-line">
              <h4>
                {label(group, gr)} · {list.length}
              </h4>
              <input
                type="search"
                placeholder={t("search")}
                value={filter}
                onChange={(e) => search(e.target.value)}
              />
            </div>
            <div className="ins-list">
              <div className="sort-strip">
                {membersSort.controls([gr ? "Όνομα" : "Name"], false)}
              </div>
              {membersSort
                .ordered(list, (m) => m.name)
                .map((m) => (
                  <Link key={m.id} to={"/members/" + m.id}>
                    {m.name} ↗
                  </Link>
                ))}
              {!list.length && "—"}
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
        <section className="ins-panel">
          <div className="ins-line">
            <h3>
              {gr
                ? "Σύγκριση με την προηγούμενη περίοδο"
                : "Previous period comparison"}
            </h3>
          </div>
          <small>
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
                    <th scope="row">{label(k, gr)}</th>
                    <td>
                      <b>{time ? duration(v) : v}</b>
                    </td>
                    <td>{time ? duration(prev) : prev}</td>
                    <td
                      className={
                        v > prev ? "increase" : v < prev ? "decrease" : ""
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
        <section className="ins-panel">
          <h3>
            {gr
              ? "Λογαριασμοί με τις περισσότερες προβολές"
              : "Most views by account"}
          </h3>
          <table className="analysis-table comparison">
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
                    <th scope="row">{r.name}</th>
                    <td>
                      <b>{r.views}</b>
                    </td>
                    <td>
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
        <section className="ins-panel">
          <div className="ins-line">
            <h3>
              {gr ? "Ώρες αιχμής" : "Peak hours"} · {data.zone}
            </h3>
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
        <section className="ins-panel">
          <h3>
            {gr
              ? "Ενέργειες · επιτυχή αιτήματα"
              : "Actions · successful requests"}
          </h3>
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
                {label(k, gr)}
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
  return (
    <section className="ins-panel">
      <div className="report-totals">
        {Object.entries(data.counts).map(([k, v]) => (
          <span key={k}>
            <b>{v}</b> {label(k, gr)}
          </span>
        ))}
      </div>
      {overview.pending_devices.map((d) => (
        <Link className="ins-row" key={d.id} to={"/members/" + d.member_id}>
          {d.member_name} ↗ <span>{d.label}</span>
        </Link>
      ))}
      {data.system && (
        <div className="ins-row">
          <strong>API · 24h</strong> {data.system.requests}{" "}
          {gr ? "αιτήματα" : "requests"} · {data.system.ms} ms ·{" "}
          {data.system.errors} HTTP 5xx ·{" "}
          {data.system.requests
            ? ((data.system.failed / data.system.requests) * 100).toFixed(1)
            : 0}
          % HTTP 4xx/5xx{" "}
          <span>
            Laravel {data.system.api} · {data.system.database} · Mail:{" "}
            {data.system.mail}
          </span>
        </div>
      )}
      <div className="ins-line">
        <h3>
          {data.operator
            ? gr
              ? "Συνδέσεις μελών και προσωπικού"
              : "Member and staff sessions"
            : gr
              ? "Συνδέσεις μελών"
              : "Member sessions"}{" "}
          ({data.tokens.length})
        </h3>
        <button onClick={() => refresh((n) => n + 1)}>
          {gr ? "Ανανέωση" : "Refresh"}
        </button>
      </div>
      <p>
        {gr
          ? "Οι συνδέσεις παραμένουν έγκυρες μέχρι τη λήξη ή την αποσύνδεση. Η ημερομηνία δείχνει την τελευταία χρήση ή την έκδοση."
          : "Valid access sessions. Dates indicate last use or issue time."}
      </p>
      {error && <p role="alert">{t("loadError")}</p>}
      <div className="ins-list">
        <div className="sort-strip">
          {connections.controls(
            gr
              ? ["Όνομα", "Συσκευή", "Τελευταία χρήση"]
              : ["Name", "Device", "Last used"],
            false,
          )}
        </div>
        {connections
          .ordered(
            data.tokens,
            (token, i) => [token.name, token.device, Date.parse(token.last)][i],
          )
          .map((token) => (
            <div className="ins-row" key={token.id}>
              <strong>{token.name}</strong>
              <span>
                {token.device} · {formatDateTime(token.last)}
              </span>
              {token.self ? (
                <small>{gr ? "Τρέχουσα" : "Current"}</small>
              ) : (
                <button
                  disabled={busy}
                  onClick={() => revoke(token.id, token.name)}
                >
                  {gr ? "Αποσύνδεση" : "Sign out"}
                </button>
              )}
            </div>
          ))}
      </div>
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
    <section className="ins-panel">
      <div className="ins-line">
        <h3>{caption}</h3>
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
          <div className="report-totals">
            {Object.entries(report.stats).map(([k, v]) => (
              <span key={k}>
                <b>
                  {k === "totaltime"
                    ? duration(v)
                    : v.toLocaleString(i18n.language)}
                </b>{" "}
                {name(k)}
              </span>
            ))}
          </div>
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
