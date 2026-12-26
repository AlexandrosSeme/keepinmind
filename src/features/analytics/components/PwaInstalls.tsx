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

  if (!pwa) return null;

  return (
    <section className="km-visits-pwa">
      <header className="km-visits-pwa__intro">
        <div>
          <h3>{t("pwa.title")}</h3>
          <p>{t("pwa.lead")}</p>
        </div>
      </header>

      <div className="km-visits-metrics km-visits-pwa__metrics">
        <article>
          <span>{t("pwa.people")}</span>
          <strong>{pwa.people}</strong>
        </article>
        <article>
          <span>{t("pwa.members")}</span>
          <strong>{pwa.members}</strong>
        </article>
        <article>
          <span>{t("pwa.staff")}</span>
          <strong>{pwa.staff}</strong>
        </article>
        <article>
          <span>{t("pwa.opened")}</span>
          <strong>{pwa.opened_in_period}</strong>
        </article>
      </div>

      {pwa.people === 0 ? (
        <p className="km-visits-empty">{t("pwa.empty")}</p>
      ) : (
        <>
          <div className="km-visits-charts km-visits-pwa__charts">
            <section className="km-visits-card km-visits-chart">
              <header>
                <h3>{t("pwa.devices")}</h3>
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
                <h3>{t("pwa.audience")}</h3>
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
              <h3>{t("pwa.list")}</h3>
              <span>{installs.length}</span>
            </header>
            <div className="sort-strip">
              {sort.controls(
                gr
                  ? [
                      "Όνομα",
                      "Πρώτη χρήση",
                      "Λειτουργικό",
                      "Browser",
                      "Ρόλος",
                      "Επισκέψεις",
                      "Τελευταία χρήση",
                    ]
                  : [
                      "Name",
                      "First use",
                      "OS",
                      "Browser",
                      "Role",
                      "Visits",
                      "Last use",
                    ],
                false,
              )}
            </div>
            <ul>
              {sort
                .ordered(
                  installs,
                  (p, i) =>
                    [
                      displayName(p),
                      Date.parse(p.first_seen_at),
                      p.os,
                      p.browser,
                      p.kind,
                      p.sessions,
                      p.last_seen_at ? Date.parse(p.last_seen_at) : null,
                    ][i],
                )
                .map((person) => {
                  const name = displayName(person);
                  const body = (
                    <>
                      <span className={`km-visits-avatar is-${person.kind}`}>
                        {name.slice(0, 2).toUpperCase()}
                      </span>
                      <span className="km-visits-feed__who">
                        <strong>{name}</strong>
                        <small>
                          {[
                            person.member_code,
                            formatDateTime(person.first_seen_at),
                          ]
                            .filter(Boolean)
                            .join(" · ")}{" "}
                          <Platform value={person.os} />{" "}
                          <Platform value={person.browser} />
                        </small>
                      </span>
                      <span className={`km-visits-badge is-${person.kind}`}>
                        {person.kind === "staff" ||
                        person.kind === "member" ||
                        person.kind === "guest"
                          ? t(`kinds.${person.kind}`)
                          : person.kind}
                      </span>
                      <span className="km-visits-feed__meta">
                        <b>{person.sessions}</b>
                        <small>
                          {person.last_seen_at
                            ? formatDateTime(person.last_seen_at)
                            : t("pwa.lastOpen")}
                        </small>
                      </span>
                    </>
                  );

                  return (
                    <li
                      key={`${person.user_id ?? "guest"}-${person.platform}-${person.os}-${person.browser}`}
                    >
                      {person.member_id ? (
                        <Link to={`/members/${person.member_id}`}>{body}</Link>
                      ) : (
                        <div>{body}</div>
                      )}
                    </li>
                  );
                })}
            </ul>
          </section>
        </>
      )}
    </section>
  );
};

export default PwaInstalls;
