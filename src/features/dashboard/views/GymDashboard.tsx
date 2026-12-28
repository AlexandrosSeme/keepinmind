import React, { useMemo, useState, type ReactNode } from "react";
import { useNavigate, useSearchParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { Bar, Chart } from "react-chartjs-2";
import type { ChartData } from "chart.js";
import "@/shared/lib/chartjs";
import {
  Ban,
  CalendarDays,
  DoorOpen,
  Hand,
  QrCode,
  UserCheck,
  UserPlus,
  Users,
} from "lucide-react";
import { DayNav, PanelCard } from "@/shared/ui";
import { BRAND } from "@/shared/lib/brand";
import { useStaffAuth } from "@/features/auth";
import ManualCheckInModal from "@/features/checkin/components/ManualCheckInModal";
import { useMembers } from "@/features/members";
import { useBookingsWindow, useRecentVisits, useUpcomingExpiries } from "../queries";
import {
  addDays,
  averageVisitsByHour,
  classSlots,
  inactiveMembers,
  presentNow,
  upcomingBirthdays,
  sameDay,
  startOfDay,
  trainerStats,
  visitsByDay,
  visitsByHour,
  type TrainerStats,
} from "../lib/analytics";
import { cartesianOptions } from "../lib/chartOptions";
import { dayMonth, weekdayShort } from "../lib/format";
import DashboardHeader from "../components/DashboardHeader";
import StatTile from "../components/StatTile";
import ExpiriesPanel from "../components/ExpiriesPanel";
// import SchedulePanel from "../components/gym/SchedulePanel";
import CheckinFeed from "../components/gym/CheckinFeed";
import DeskPanel from "../components/gym/DeskPanel";
import InactivePanel from "../components/gym/InactivePanel";
// import TrainerSelect from "../components/gym/TrainerSelect";
// import TrainersOverview from "../components/gym/TrainersOverview";
import { useTrainerDirectory } from "../components/gym/useTrainerDirectory";

/** Hourly slots while the gym is open: Mon–Fri 07:00–23:00, Sat 09:00–20:00, Sun 09:00–17:00. */
const openingHours = (day: Date) => {
  const [open, close] = day.getDay() === 0 ? [9, 17] : day.getDay() === 6 ? [9, 20] : [7, 23];
  return Array.from({ length: close - open }, (_, i) => open + i);
};

const slotLabel = (hour: number) => `${String(hour).padStart(2, "0")}:00`;
const slotRange = (hour: number) => `${slotLabel(hour)}–${slotLabel(hour + 1)}`;
const WINDOW_DAYS = 7;
/** How far the peak-hours carousel can step back. The visit query also covers the 4-week average behind the oldest day. */
const PEAK_DAYS = 60;

interface GymViewProps {
  /** Owner/admin monitoring all trainers vs a trainer looking at their own day. */
  mode: "manager" | "self";
  /** Instructor to focus on; empty = all trainers (manager mode only). */
  trainer: string;
  /** Signed-in trainer's instructor name (self mode), highlighted as "You". */
  me: string;
  labelOf: (instructor: string) => string;
  filter?: ReactNode;
  overview?: (stats: TrainerStats[]) => ReactNode;
  /** Rendered inside another page header (admin tabs): show only a toolbar. */
  embedded?: boolean;
}

/** Floor view: schedule, live check-ins, traffic, class occupancy and follow-ups. No finances. */
const GymView: React.FC<GymViewProps> = ({
  mode,
  filter,
  overview,
  embedded = false,
}) => {
  const navigate = useNavigate();
  const { t } = useTranslation("dashboard");
  const { members } = useMembers();
  const { upcomingExpiries } = useUpcomingExpiries();
  const { logs } = useRecentVisits(PEAK_DAYS + 28);
  const { bookings } = useBookingsWindow(0, WINDOW_DAYS - 1);
  // const [selectedDay, setSelectedDay] = useState(() => startOfDay(new Date()));
  /** Days back shown on the peak-hours chart (0 = today). */
  const [peakOffset, setPeakOffset] = useState(0);
  const [manualCheckIn, setManualCheckIn] = useState(false);

  const now = new Date();
  const manager = mode === "manager";
  // const days = Array.from({ length: WINDOW_DAYS }, (_, i) => addDays(startOfDay(now), i));

  const allSlots = useMemo(() => classSlots(bookings), [bookings]);
  const stats = useMemo(() => trainerStats(allSlots), [allSlots]);

  const todayLogs = logs.filter((l) => sameDay(new Date(l.timestamp), now));
  const admittedToday = todayLogs.filter((l) => l.validationStatus !== "invalid").length;
  const rejectedToday = todayLogs.length - admittedToday;
  const yesterday = addDays(now, -1);
  const yesterdayByNow = logs.filter((l) => {
    const d = new Date(l.timestamp);
    return (
      sameDay(d, yesterday) &&
      l.validationStatus !== "invalid" &&
      d.getHours() * 60 + d.getMinutes() <= now.getHours() * 60 + now.getMinutes()
    );
  }).length;
  const week = visitsByDay(logs, 7);
  const inactive = useMemo(() => inactiveMembers(members, logs, 14), [members, logs]);
  const birthdays = useMemo(() => upcomingBirthdays(members, 7, now), [members, now]);

  // Peak-hours chart: today (actual so far + estimate for the rest) or a past day (full).
  const peakDay = addDays(startOfDay(now), -peakOffset);
  const isToday = peakOffset === 0;
  const hourActual = visitsByHour(logs, peakDay);
  const hourAvg = averageVisitsByHour(logs, peakDay, 4);
  const openHours = openingHours(peakDay);
  const currentSlot = isToday ? now.getHours() : 24;
  const peakData: ChartData<"bar" | "line", (number | null)[], string> = {
    labels: openHours.map(slotLabel),
    datasets: [
      {
        type: "bar",
        label: isToday ? t("trainer.peak.today") : t("trainer.peak.actual"),
        // Hours that have not started yet have no actual value (not 0).
        data: openHours.map((h) => (h <= currentSlot ? hourActual[h] : null)),
        backgroundColor: openHours.map((h) => (h === currentSlot ? BRAND.yellow : BRAND.muted)),
        borderRadius: 4,
        barPercentage: 0.88,
        categoryPercentage: 1,
        grouped: false,
        order: 2,
      },
      ...(isToday
        ? [
          {
            type: "bar" as const,
            label: t("trainer.peak.estimate"),
            // Rest of today, from the same-weekday average.
            data: openHours.map((h) => (h > currentSlot ? Math.round(hourAvg[h]) : null)),
            backgroundColor: "rgba(26, 26, 26, 0.14)",
            borderColor: "rgba(26, 26, 26, 0.35)",
            borderWidth: 1,
            borderRadius: 4,
            barPercentage: 0.88,
            categoryPercentage: 0.96,
            grouped: false,
            order: 3,
          },
        ]
        : []),
      {
        type: "line",
        label: t("trainer.peak.average"),
        data: openHours.map((h) => hourAvg[h]),
        borderColor: BRAND.yellowStrong,
        backgroundColor: BRAND.yellowStrong,
        borderWidth: 2,
        borderDash: [5, 4],
        // Monotone keeps the curve on the data (no overshoot below 0 or above peaks).
        cubicInterpolationMode: "monotone",
        pointRadius: 0,
        pointHoverRadius: 4,
        order: 1,
      },
    ],
  };
  const peakOptions = cartesianOptions<"bar" | "line">({ legend: true });
  peakOptions.maintainAspectRatio = false;
  peakOptions.plugins!.legend!.align = "start";
  peakOptions.plugins!.legend!.labels = {
    ...peakOptions.plugins!.legend!.labels,
    padding: 8,
    font: { size: 10, weight: 700 },
  };
  peakOptions.plugins!.tooltip!.callbacks!.title = (items) => {
    const slot = openHours[items[0]?.dataIndex ?? 0];
    return slot === undefined ? "" : slotRange(slot);
  };
  peakOptions.plugins!.tooltip!.callbacks!.label = (ctx) => {
    if (ctx.parsed.y === null) return "";
    const inProgress =
      ctx.datasetIndex === 0 && openHours[ctx.dataIndex] === currentSlot;
    return ` ${ctx.dataset.label}${inProgress ? ` (${t("trainer.peak.inProgress")})` : ""}: ${ctx.parsed.y}`;
  };
  const peakScale = peakOptions.scales?.x;
  if (peakScale?.ticks) {
    // Keep every hour when the card is wide enough; skip labels that would collide.
    peakScale.ticks.autoSkip = true;
    peakScale.ticks.autoSkipPadding = 8;
    peakScale.ticks.maxRotation = 0;
    peakScale.ticks.callback = (_value, index) => slotLabel(openHours[index] ?? 0);
  }
  const peakLabel =
    peakOffset === 0
      ? t("trainer.schedule.today")
      : peakOffset === 1
        ? t("trainer.peak.yesterday")
        : `${weekdayShort(peakDay)} ${dayMonth(peakDay)}`;

  const weekData: ChartData<"bar"> = {
    labels: week.map((d) => weekdayShort(d.date)),
    datasets: [
      {
        label: t("trainer.week.dataset"),
        data: week.map((d) => d.count),
        backgroundColor: week.map((_, i) => (i === week.length - 1 ? BRAND.yellow : BRAND.canvas)),
        hoverBackgroundColor: BRAND.yellowStrong,
        borderRadius: 6,
        barPercentage: 0.65,
      },
    ],
  };

  const actions = (
    <>
      {filter}
      <button type="button" className="btn btn-primary btn-sm" onClick={() => navigate("/qr-scanner")}>
        <QrCode size={14} className="me-1" />
        {t("quickActions.qr")}
      </button>
      <button type="button" className="btn btn-outline-secondary btn-sm" onClick={() => setManualCheckIn(true)}>
        <Hand size={14} className="me-1" />
        {t("quickActions.manual")}
      </button>
      <button type="button" className="btn btn-outline-secondary btn-sm" onClick={() => navigate("/members?new=1")}>
        <UserPlus size={14} className="me-1" />
        {t("trainer.desk.newMember")}
      </button>
      {/* <button type="button" className="btn btn-outline-secondary btn-sm" onClick={() => navigate("/calendar")}>
        <CalendarDays size={14} className="me-1" />
        {t("quickActions.calendar")}
      </button> */}
    </>
  );

  return (
    <div className="km-dash">
      {manualCheckIn && <ManualCheckInModal onClose={() => setManualCheckIn(false)} />}
      {embedded ? (
        <div className="km-dash-toolbar">{actions}</div>
      ) : (
        <DashboardHeader subtitle={t(manager ? "subtitle.gym" : "subtitle.trainer")} actions={actions} />
      )}

      <div className="km-stat-grid">
        <StatTile
          tone="brand"
          icon={<DoorOpen size={16} />}
          label={t("trainer.kpi.visitsToday")}
          value={admittedToday}
          hint={t("trainer.kpi.visitsTodayHint", { count: yesterdayByNow })}
          onClick={() => navigate("/attendance")}
        />
        <StatTile
          tone="success"
          icon={<UserCheck size={16} />}
          label={t("trainer.kpi.inGym")}
          value={presentNow(logs, 90, now)}
          hint={t("trainer.kpi.inGymHint")}
        />
        <StatTile
          tone="danger"
          icon={<Ban size={16} />}
          label={t("trainer.kpi.rejected")}
          value={rejectedToday}
          hint={t("trainer.kpi.rejectedHint")}
        />
        <StatTile
          tone="dark"
          icon={<Users size={16} />}
          label={t("trainer.kpi.activeMembers")}
          value={members.filter((member) => member.status !== "expired").length}
          hint={t("trainer.kpi.activeMembersHint")}
          onClick={() => navigate("/members")}
        />
        <StatTile
          tone="info"
          icon={<CalendarDays size={16} />}
          label={t("trainer.kpi.expiringSoon")}
          value={upcomingExpiries.length}
          hint={t("trainer.kpi.expiringSoonHint")}
          onClick={() => navigate("/members")}
        />
      </div>

      <div className="km-dash-grid">
        {/* <div className="km-col-7">
          <SchedulePanel
            slots={daySlots}
            days={days}
            selectedDay={selectedDay}
            onSelectDay={setSelectedDay}
            me={manager ? "" : me}
            labelOf={labelOf}
            now={now}
          />
        </div> */}


        {manager && overview && <div className="km-col-6">{overview(stats)}</div>}
        <PanelCard
          title={t("trainer.peak.title")}
          action={
            <DayNav
              offset={peakOffset}
              max={PEAK_DAYS}
              label={peakLabel}
              groupLabel={t("trainer.peak.day")}
              olderLabel={t("trainer.peak.older")}
              newerLabel={t("trainer.peak.newer")}
              onChange={setPeakOffset}
            />
          }
          className="km-dash-panel km-col-6 km-dash-peak"
        >
          <div className="km-chart">
            <Chart<"bar" | "line", (number | null)[], string>
              type="bar"
              data={peakData}
              options={peakOptions}
            />
          </div>
        </PanelCard>

        <div className="km-col-3 km-dash-checkins">
          <CheckinFeed
            logs={logs}
            maxDays={PEAK_DAYS}
            offset={peakOffset}
            onOffsetChange={setPeakOffset}
          />
        </div>
        <div className="km-col-3 km-dash-desk-col">
          <DeskPanel members={members} birthdays={birthdays} />
        </div>
        <PanelCard title={t("trainer.week.title")} className="km-dash-panel km-col-4">
          <div className="km-chart">
            <Bar data={weekData} options={cartesianOptions<"bar">()} />
          </div>
        </PanelCard>

        <div className="km-col-4">
          <ExpiriesPanel upcomingExpiries={upcomingExpiries} />
        </div>
        <div className="km-col-4">
          <InactivePanel members={members} rows={inactive} now={now} maxDays={PEAK_DAYS} />
        </div>
      </div>
    </div>
  );
};

/** Owner/admin: whole gym, with a trainer filter kept in the URL (`?trainer=`). */
export const ManagerGymDashboard: React.FC<{ embedded?: boolean }> = ({ embedded = false }) => {
  const [params] = useSearchParams();
  const trainer = params.get("trainer") ?? "";
  const { bookings } = useBookingsWindow(0, WINDOW_DAYS - 1);
  const slots = useMemo(() => classSlots(bookings), [bookings]);
  const { labelOf } = useTrainerDirectory(slots);

  // const select = (key: string) =>
  //   setParams(
  //     (prev) => {
  //       const next = new URLSearchParams(prev);
  //       if (key) next.set("trainer", key);
  //       else next.delete("trainer");
  //       return next;
  //     },
  //     { replace: true },
  //   );

  return (
    <GymView
      mode="manager"
      trainer={trainer}
      me=""
      labelOf={labelOf}
      embedded={embedded}
    // filter={<TrainerSelect options={options} value={trainer} onChange={select} />}
    // overview={(stats) => (
    //   <TrainersOverview stats={stats} labelOf={labelOf} selected={trainer} onSelect={select} />
    // )}
    />
  );
};

/** Trainer: the gym today with their own sessions highlighted. */
export const TrainerGymDashboard: React.FC = () => {
  const { profile } = useStaffAuth();
  // Trainers appear in the schedule by first name.
  const me = (profile?.fullName ?? "").split(" ")[0];
  return <GymView mode="self" trainer="" me={me} labelOf={(name) => name} />;
};
