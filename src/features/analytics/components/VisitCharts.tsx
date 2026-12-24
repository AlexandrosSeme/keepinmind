import React, { useMemo } from "react";
import { useTranslation } from "react-i18next";
import { Bar, Line } from "react-chartjs-2";
import type { ChartData } from "chart.js";
import "@/shared/lib/chartjs";
import { BRAND } from "@/shared/lib/brand";
import DoughnutChart from "@/features/dashboard/components/DoughnutChart";
import { cartesianOptions, verticalGradient } from "@/features/dashboard/lib/chartOptions";
import type { AnalyticsOverview } from "../types";

interface VisitChartsProps {
  overview: AnalyticsOverview;
}

const VisitCharts: React.FC<VisitChartsProps> = ({ overview }) => {
  const { t } = useTranslation("analytics");
  const timeline = overview.timeline ?? [];
  const pages = overview.top_pages ?? [];
  const audienceTotal =
    overview.staff_sessions + overview.member_sessions + overview.guest_sessions;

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
          pointRadius: 0,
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
          pointRadius: 0,
          pointHoverRadius: 4,
        },
      ],
    }),
    [t, timeline],
  );

  const pagesData: ChartData<"bar"> = useMemo(
    () => ({
      labels: pages.map((page) => page.path),
      datasets: [
        {
          label: t("charts.views"),
          data: pages.map((page) => page.views),
          backgroundColor: pages.map((_, index) =>
            index === 0 ? BRAND.yellow : BRAND.ink,
          ),
          borderRadius: 6,
          barPercentage: 0.72,
        },
      ],
    }),
    [pages, t],
  );

  return (
    <div className="km-visits-charts">
      <section className="km-visits-card km-visits-chart">
        <header>
          <h3>{t("charts.activity")}</h3>
          <p>{t("charts.activityHint")}</p>
        </header>
        {timeline.some((point) => point.views > 0) ? (
          <div className="km-visits-chart__canvas">
            <Line data={activityData} options={cartesianOptions<"line">({ legend: true })} />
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
          <div className="km-visits-chart__canvas">
            <Bar
              data={pagesData}
              options={cartesianOptions<"bar">({ horizontal: true })}
            />
          </div>
        ) : (
          <p className="km-visits-empty">{t("charts.empty")}</p>
        )}
      </section>
    </div>
  );
};

export default VisitCharts;
