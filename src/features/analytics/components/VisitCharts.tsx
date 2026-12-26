import { pageName } from "../labels";
import React, { useMemo } from "react";
import { useTranslation } from "react-i18next";
import { Line } from "react-chartjs-2";
import type { ChartData } from "chart.js";
import "@/shared/lib/chartjs";
import { BRAND } from "@/shared/lib/brand";
import { DoughnutChart } from "@/features/dashboard";
import { cartesianOptions, verticalGradient } from "@/features/dashboard";
import type { AnalyticsOverview } from "../types";

interface VisitChartsProps {
  overview: AnalyticsOverview;
}

const VisitCharts: React.FC<VisitChartsProps> = ({ overview }) => {
  const { t, i18n } = useTranslation("analytics");
  const timeline = overview.timeline;
  const pages = overview.top_pages;
  const audienceTotal =
    overview.staff_sessions +
    overview.member_sessions +
    overview.guest_sessions;

  const activityData: ChartData<"line"> = useMemo(
    () => ({
      labels: timeline.map((point) => point.label),
      datasets: [
        {
          label: t("charts.sessions"),
          data: timeline.map((point) => point.sessions),
          borderColor: BRAND.ink,
          backgroundColor: verticalGradient("20, 20, 20", 0.16),
          fill: true,
          tension: 0.35,
          borderWidth: 2.5,
          pointRadius: timeline.length < 3 ? 3 : 0,
          pointHoverRadius: 4,
        },
        {
          label: t("charts.views"),
          data: timeline.map((point) => point.views),
          borderColor: BRAND.yellow,
          backgroundColor: verticalGradient("245, 196, 0", 0.22),
          fill: true,
          tension: 0.35,
          borderWidth: 2,
          pointRadius: timeline.length < 3 ? 3 : 0,
          pointHoverRadius: 4,
        },
      ],
    }),
    [t, timeline],
  );

  const peak = timeline.reduce<(typeof timeline)[number] | null>(
    (best, p) => (p.views > (best?.views ?? 0) ? p : best),
    null,
  );
  const gr = i18n.language.startsWith("el");
  return (
    <div className="km-visits-charts">
      <section className="km-visits-card km-visits-chart">
        <header>
          <h3>{t("charts.activity")}</h3>
          <p>
            {peak ? (
              <>
                {gr ? "Περισσότερες προβολές" : "Peak views"} ·{" "}
                <b>{peak.label}</b> · {peak.views} {gr ? "προβολές" : "views"}
              </>
            ) : (
              t("charts.activityHint")
            )}
          </p>
        </header>
        {timeline.some((point) => point.views > 0) ? (
          <div className="km-visits-chart__canvas">
            <Line
              data={activityData}
              options={cartesianOptions<"line">({ legend: true })}
            />
          </div>
        ) : (
          <p className="km-visits-empty">{t("charts.empty")}</p>
        )}
      </section>

      <section className="km-visits-card km-visits-chart">
        <header>
          <h3>{t("charts.audience")}</h3>
          <p>{t("charts.audienceHint")}</p>
        </header>
        {audienceTotal > 0 ? (
          <DoughnutChart
            labels={[t("kinds.staff"), t("kinds.member"), t("kinds.guest")]}
            values={[
              overview.staff_sessions,
              overview.member_sessions,
              overview.guest_sessions,
            ]}
            format={(value) => String(value)}
            centerValue={String(audienceTotal)}
            centerLabel={t("charts.sessions")}
            colors={[BRAND.yellow, BRAND.success, BRAND.muted]}
            legend="bottom"
            height={220}
          />
        ) : (
          <p className="km-visits-empty">{t("charts.empty")}</p>
        )}
      </section>

      <section className="km-visits-card km-visits-chart">
        <header>
          <h3>{t("charts.pages")}</h3>
          <p>{t("charts.pagesHint")}</p>
        </header>
        {pages.length > 0 ? (
          <ol className="page-ranking">
            {pages.map((p) => (
              <li key={p.path}>
                <div>
                  {pageName(p.path, gr)}
                  <small>{p.path}</small>
                </div>
                <b>{p.views}</b>
                <small>
                  {(p.views / Math.max(1, overview.views)).toLocaleString(
                    i18n.language,
                    { style: "percent", maximumFractionDigits: 1 },
                  )}
                </small>
              </li>
            ))}
          </ol>
        ) : (
          <p className="km-visits-empty">{t("charts.empty")}</p>
        )}
      </section>
    </div>
  );
};

export default VisitCharts;
