import { useSorting } from "./useSorting";
import { Platform } from "./Platform";
import React, { useMemo } from "react";
import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { Bar } from "react-chartjs-2";
import type { ChartData } from "chart.js";
import "@/shared/lib/chartjs";
import { BRAND } from "@/shared/lib/brand";
import { DoughnutChart } from "@/features/dashboard";
import { cartesianOptions } from "@/features/dashboard";
import { formatDateTime } from "@/shared/lib/date";
import type { AnalyticsOverview, AnalyticsPwaInstall } from "../types";
import { CardTitle, MetricGrid } from "./marks";
import { CalendarCheck, Smartphone, Users } from "lucide-react";

interface PwaInstallsProps {
  overview: AnalyticsOverview;
}

function platformLabel(
  platform: string,
  t: (
    key:
      | "pwa.platforms.ios"
      | "pwa.platforms.android"
      | "pwa.platforms.desktop"
      | "pwa.platforms.other",
  ) => string,
): string {
  if (platform === "ios" || platform === "android" || platform === "desktop") {
    return t(`pwa.platforms.${platform}`);
  }
  return t("pwa.platforms.other");
}

const PwaInstalls: React.FC<PwaInstallsProps> = ({ overview }) => {
  const { t, i18n } = useTranslation("analytics");
  const sort = useSorting(),
    gr = i18n.language.startsWith("el");
  const pwa = overview.pwa;
  const devices = (pwa?.devices ?? []).filter((item) => item.people > 0);
  const installs = pwa?.installs ?? [];

  const deviceData: ChartData<"bar"> = useMemo(
    () => ({
      labels: devices.map((item) => platformLabel(item.key, t)),
      datasets: [
        {
          label: t("pwa.people"),
          data: devices.map((item) => item.people),
          backgroundColor: devices.map((_, index) =>
            index === 0 ? BRAND.yellow : BRAND.ink,
          ),
          borderRadius: 6,
          barPercentage: 0.7,
        },
      ],
    }),
    [devices, t],
  );

  const displayName = (person: AnalyticsPwaInstall) =>
    person.name?.trim() || t("detail.guest");
  const initials = (name: string) => {
    const parts = name.trim().split(/\s+/).filter(Boolean);
    return `${parts[0]?.[0] ?? ""}${parts[1]?.[0] ?? ""}`.toUpperCase() || "?";
  };

  if (!pwa) return null;

  return (
    <section className="km-visits-pwa">
      <header className="km-visits-pwa__intro">
        <div>
          <CardTitle icon={Smartphone}>{t("pwa.title")}</CardTitle>
          <p>{t("pwa.lead")}</p>
        </div>
      </header>

      <MetricGrid
        items={[
          {
            key: "people",
            value: pwa.people,
            label: t("pwa.people"),
            icon: Users,
          },
          {
            key: "opened",
            value: pwa.opened_in_period,
            label: t("pwa.opened"),
            icon: CalendarCheck,
          },
        ]}
      />

      {pwa.people === 0 ? (
        <p className="km-visits-empty">{t("pwa.empty")}</p>
      ) : (
        <>
          <div className="km-visits-charts km-visits-pwa__charts">
            <section className="km-visits-card km-visits-chart">
              <header>
                <CardTitle icon={Smartphone}>{t("pwa.devices")}</CardTitle>
                <p>{t("pwa.devicesHint")}</p>
              </header>
              <div className="km-visits-chart__canvas">
                <Bar
                  data={deviceData}
                  options={cartesianOptions<"bar">({ horizontal: true })}
                />
              </div>
            </section>
            <section className="km-visits-card km-visits-chart">
              <header>
                <CardTitle icon={Users}>{t("pwa.audience")}</CardTitle>
                <p>{t("pwa.audienceHint")}</p>
              </header>
              <DoughnutChart
                labels={[t("kinds.member"), t("kinds.staff"), t("kinds.guest")]}
                values={[pwa.members, pwa.staff, pwa.guests]}
                format={(value) => String(value)}
                centerValue={String(pwa.people)}
                centerLabel={t("pwa.people")}
                colors={[BRAND.success, BRAND.yellow, BRAND.muted]}
                legend="bottom"
                height={220}
              />
            </section>
          </div>

          <section className="km-visits-card km-visits-pwa__list">
            <header>
              <CardTitle icon={Users}>{t("pwa.list")}</CardTitle>
              <span>{installs.length}</span>
            </header>
            <div className="visits-scroll">
              <table className="analysis-table visits-table">
                <thead>
                  <tr>
                    {sort.controls(
                      gr
                        ? [
                            "Όνομα",
                            "Ρόλος",
                            "Συσκευή",
                            "Επισκέψεις",
                            "Τελευταία χρήση",
                          ]
                        : ["Name", "Role", "Device", "Visits", "Last use"],
                    )}
                  </tr>
                </thead>
                <tbody>
                  {sort
                    .ordered(
                      installs,
                      (p, i) =>
                        [
                          displayName(p),
                          p.kind,
                          p.os,
                          p.sessions,
                          p.last_seen_at ? Date.parse(p.last_seen_at) : null,
                        ][i],
                    )
                    .map((person) => {
                      const name = displayName(person);
                      const who = (
                        <>
                          <span
                            className={`km-visits-avatar is-${person.kind}`}
                          >
                            {initials(name)}
                          </span>
                          <span className="km-visits-feed__who">
                            <strong>{name}</strong>
                            {(() => {
                              const meta = [
                                person.member_code,
                                person.last_seen_at &&
                                formatDateTime(person.first_seen_at) !==
                                  formatDateTime(person.last_seen_at)
                                  ? formatDateTime(person.first_seen_at)
                                  : null,
                              ]
                                .filter(Boolean)
                                .join(" · ");
                              return meta ? <small>{meta}</small> : null;
                            })()}
                          </span>
                        </>
                      );
                      return (
                        <tr
                          key={`${person.user_id ?? "guest"}-${person.platform}-${person.os}-${person.browser}`}
                        >
                          <th scope="row" className="is-label">
                            {person.member_id ? (
                              <Link
                                className="visits-person"
                                to={`/members/${person.member_id}`}
                              >
                                {who}
                              </Link>
                            ) : (
                              <span className="visits-person">{who}</span>
                            )}
                          </th>
                          <td>
                            <span
                              className={`km-visits-badge is-${person.kind}`}
                            >
                              {person.kind === "staff" ||
                              person.kind === "member" ||
                              person.kind === "guest"
                                ? t(`kinds.${person.kind}`)
                                : person.kind}
                            </span>
                          </td>
                          <td>
                            <span className="km-visits-feed__device">
                              <Platform compact value={person.os} />
                              <Platform compact value={person.browser} />
                            </span>
                          </td>
                          <td className="is-metric">
                            <b>{person.sessions}</b>
                          </td>
                          <td className="is-metric">
                            {person.last_seen_at
                              ? formatDateTime(person.last_seen_at)
                              : t("pwa.lastOpen")}
                          </td>
                        </tr>
                      );
                    })}
                </tbody>
              </table>
            </div>
          </section>
        </>
      )}
    </section>
  );
};

export default PwaInstalls;
