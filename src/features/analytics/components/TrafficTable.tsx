import { useState } from "react";
import { useTranslation } from "react-i18next";
import { ArrowDown, ArrowUp, ArrowUpDown, Search } from "lucide-react";
import { formatDateTime } from "@/shared/lib/date";
import { pageName, areaName } from "../labels";
import { Platform } from "./Platform";

export type TrafficRow = {
  text: string;
  area?: string | null;
  count: number;
  visits?: number;
  accounts?: number;
  active?: number | null;
  measured?: number;
  latest?: string;
};
type Metric = "text" | "count" | "visits" | "accounts" | "active" | "latest";
type Props = {
  rows: TrafficRow[];
  local: boolean;
  type: string;
  name: string;
  total: number;
};
function elapsed(value: number | null | undefined) {
  if (value == null) return "—";
  return [Math.floor(value / 3600), Math.floor(value / 60) % 60, value % 60]
    .slice(value >= 3600 ? 0 : 1)
    .map((n) => String(n).padStart(2, "0"))
    .join(":");
}
export function TrafficTable({ rows, local, type, name, total }: Props) {
  const { i18n, t } = useTranslation("analytics"),
    gr = i18n.language.startsWith("el");
  const [filter, setFilter] = useState(""),
    [sort, setSort] = useState<Metric>("count"),
    [desc, setDesc] = useState(true);
  const pages = ["path", "entry", "exit"].includes(type),
    endpoints = pages && type !== "path",
    rich = local && type !== "referrer",
    platform = ["device", "os", "browser"].includes(type);
  const title = (r: TrafficRow) => (pages ? pageName(r.text, gr) : r.text);
  const normalize = (s: string) =>
    s
      .toLocaleLowerCase()
      .normalize("NFD")
      .replace(/\p{M}/gu, "")
      .replaceAll("ς", "σ");
  const visible = rows
    .filter((r) =>
      normalize(title(r) + " " + r.text + " " + areaName(r.area, gr)).includes(
        normalize(filter.trim()),
      ),
    )
    .sort((a, b) => {
      const x = sort === "text" ? title(a) : a[sort],
        y = sort === "text" ? title(b) : b[sort];
      if (x == null || y == null) return Number(x == null) - Number(y == null);
      return (
        (desc ? -1 : 1) *
        (typeof x === "number"
          ? x - Number(y)
          : String(x).localeCompare(String(y), i18n.language, {
              numeric: true,
            }))
      );
    });
  const cols: [Metric, string][] = [
    ["text", name],
    [
      "count",
      local
        ? endpoints
          ? gr
            ? "Επισκέψεις"
            : "Visits"
          : gr
            ? "Προβολές"
            : "Views"
        : gr
          ? "Πλήθος"
          : "Count",
    ],
  ];
  if (rich) {
    if (!endpoints) cols.push(["visits", gr ? "Επισκέψεις" : "Visits"]);
    cols.push(
      ["accounts", gr ? "Λογαριασμοί" : "Accounts"],
      ["active", gr ? "Ενεργός χρόνος" : "Active time"],
      ["latest", gr ? "Τελευταία προβολή" : "Last view"],
    );
  }
  const share = (n: number) => (total ? (100 * n) / total : 0);
  const pct = (n: number) =>
    share(n).toLocaleString(i18n.language, { maximumFractionDigits: 1 }) + "%";
  const peak = Math.max(1, ...rows.map((r) => r.count));
  const cap = rich ? 100 : 25;
  return (
    <div className="traffic-report">
      <div className="ins-line">
        <label className="traffic-search">
          <Search size={16} />
          <input
            aria-label={t("search")}
            type="search"
            value={filter}
            placeholder={gr ? "Αναζήτηση στον πίνακα" : "Search table"}
            onChange={(e) => setFilter(e.target.value)}
          />
        </label>
        <div className="ins-controls">
          <small>
            {visible.length} / {rows.length}{" "}
            {rows.length === cap ? "· Top " + cap : ""}
          </small>
        </div>
      </div>
      <div className="traffic-scroll">
        <table className="analysis-table">
          <thead>
            <tr>
              {cols.map(([key, text]) => (
                <th
                  key={key}
                  scope="col"
                  className={key === "text" ? "is-label" : "is-metric"}
                  aria-sort={
                    sort !== key ? "none" : desc ? "descending" : "ascending"
                  }
                >
                  <button
                    onClick={() => {
                      setSort(key);
                      setDesc(sort === key ? !desc : key !== "text");
                    }}
                  >
                    {text}{" "}
                    {sort !== key ? (
                      <ArrowUpDown size={12} />
                    ) : desc ? (
                      <ArrowDown size={13} />
                    ) : (
                      <ArrowUp size={13} />
                    )}
                  </button>
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {visible.map((r, i) => (
              <tr key={i}>
                <th scope="row" className="is-label">
                  {platform ? (
                    <Platform value={r.text} />
                  ) : (
                    title(r)
                  )}
                  {pages && title(r) !== r.text && <small>{r.text}</small>}
                  {type === "ip" && (
                    <small>
                      {gr ? "Εκτίμηση" : "Estimate"} · {areaName(r.area, gr)}
                    </small>
                  )}
                </th>
                <td className="is-metric">
                  <div className="traffic-volume">
                    <span aria-hidden="true">
                      <i style={{ width: (100 * r.count) / peak + "%" }} />
                    </span>
                    <b>{r.count}</b>
                    {local && <small>{pct(r.count)}</small>}
                  </div>
                </td>
                {rich && (
                  <>
                    {!endpoints && <td className="is-metric">{r.visits}</td>}
                    <td className="is-metric">{r.accounts}</td>
                    <td className="is-metric">
                      {elapsed(r.active)}
                      {r.measured && r.measured !== r.count ? (
                        <small>
                          {r.measured} / {r.count}{" "}
                          {gr ? "μετρήσεις" : "measured"}
                        </small>
                      ) : null}
                    </td>
                    <td className="is-metric">
                      {r.latest && formatDateTime(r.latest)}
                    </td>
                  </>
                )}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      {!visible.length && <p role="status">{t("charts.empty")}</p>}
      <p>
        {local
          ? endpoints
            ? gr
              ? "Ποσοστό επί των επισκέψεων της περιόδου."
              : "Share of visits in the period."
            : gr
              ? "Ποσοστό επί όλων των προβολών της περιόδου."
              : "Share of all views in the period."
          : gr
            ? "Συγκεντρωτικά στοιχεία από το Umami για τον επιλεγμένο ιστότοπο."
            : "Umami totals for this website."}{" "}
        {rich &&
          (gr
            ? "Ο ενεργός χρόνος είναι το άθροισμα των διαθέσιμων μετρήσεων. Η παύλα σημαίνει ότι δεν υπάρχουν μετρήσεις."
            : "Active time sums available samples. A dash means no samples.")}{" "}
        {type === "ip" &&
          (gr
            ? "Μια IP μπορεί να χρησιμοποιείται από πολλά άτομα."
            : "People can share an IP.")}
      </p>
    </div>
  );
}
