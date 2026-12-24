import React from "react";
import { Bar } from "react-chartjs-2";
import type { ChartData, ChartOptions, Plugin } from "chart.js";
import { useTranslation } from "react-i18next";
import "@/shared/lib/chartjs";
import { BRAND, CHART_FONT } from "@/shared/lib/brand";
import { monthShort } from "@/shared/lib/date";
import type { PortalVisitMonth } from "../api";

const axisTicks = {
  color: BRAND.muted,
  font: { size: 10, weight: 700 },
} as const;

const barValueLabels: Plugin<"bar"> = {
  id: "portalBarValueLabels",
  afterDatasetsDraw(chart) {
    const { ctx } = chart;
    const meta = chart.getDatasetMeta(0);
    const values = chart.data.datasets[0]?.data ?? [];
    ctx.save();
    ctx.font = `700 10px ${CHART_FONT}`;
    ctx.fillStyle = BRAND.ink;
    ctx.textAlign = "center";
    ctx.textBaseline = "bottom";
    meta.data.forEach((bar, i) => {
      const value = Number(values[i]);
      if (value > 0) ctx.fillText(String(value), bar.x, bar.y - 3);
    });
    ctx.restore();
  },
};

function monthLabel(month: string): string {
  const index = Number(month.slice(5, 7)) - 1;
  if (index < 0 || index > 11) return month;
  return monthShort(index);
}

const MemberVisitsChart: React.FC<{ months: PortalVisitMonth[] }> = ({ months }) => {
  const { t } = useTranslation("memberPortal");
  const maxCount = Math.max(...months.map((item) => item.count), 0);
  const yAxisMax = maxCount > 5 ? Math.ceil(maxCount * 1.2) : 5;

  const chartData: ChartData<"bar"> = {
    labels: months.map((item) => monthLabel(item.month)),
    datasets: [
      {
        label: t("reports.chartTitle"),
        data: months.map((item) => item.count),
        backgroundColor: BRAND.yellow,
        borderRadius: { topLeft: 4, topRight: 4 },
        borderSkipped: "bottom",
        categoryPercentage: 0.55,
        barPercentage: 1,
        minBarLength: 2,
      },
    ],
  };

  const options: ChartOptions<"bar"> = {
    responsive: true,
    maintainAspectRatio: false,
    layout: { padding: { left: 2, right: 2, top: 16 } },
    plugins: {
      legend: { display: false },
      tooltip: {
        callbacks: {
          label: (ctx) => t("reports.tooltip", { count: ctx.parsed.y ?? 0 }),
        },
      },
    },
    scales: {
      x: {
        grid: { display: false },
        border: { display: false },
        ticks: {
          ...axisTicks,
          autoSkip: false,
          maxRotation: 0,
          minRotation: 0,
          font: { size: 9, weight: 700 },
        },
      },
      y: {
        min: 0,
        max: yAxisMax,
        grid: { color: BRAND.canvas },
        border: { display: false },
        ticks: {
          ...axisTicks,
          maxTicksLimit: 5,
          callback: (val) => String(Math.round(Number(val))),
        },
      },
    },
  };

  return (
    <div className="mp-report-chart">
      <Bar data={chartData} options={options} plugins={[barValueLabels]} />
    </div>
  );
};

export default MemberVisitsChart;
