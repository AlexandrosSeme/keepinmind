import React, { useCallback, useEffect, useMemo, useState } from "react";
import { useTranslation } from "react-i18next";
import { Hand, Search } from "lucide-react";
import { DateField, DayNav, PageHeader, Select } from "@/shared/ui";
import { dayMonth, weekdayShort } from "@/features/dashboard/lib/format";
import ManualCheckInModal from "@/features/checkin/components/ManualCheckInModal";
import type { EntranceLog } from "../types";
import { getEntranceLogs } from "../api";
import { subscribeEntrances } from "../entranceBus";
import EntranceLogsTable from "../components/EntranceLogsTable";

type ValidationFilter = "all" | EntranceLog["validationStatus"];
type MethodFilter = "all" | EntranceLog["entranceType"];

const DAY_LIMIT = 120;

const toIso = (date: Date) => {
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${date.getFullYear()}-${month}-${day}`;
};

const startOfDay = (date: Date) =>
  new Date(date.getFullYear(), date.getMonth(), date.getDate());

const addDays = (date: Date, days: number) => {
  const next = new Date(date);
  next.setDate(next.getDate() + days);
  return next;
};

const sameDay = (a: Date, b: Date) =>
  a.getFullYear() === b.getFullYear() &&
  a.getMonth() === b.getMonth() &&
  a.getDate() === b.getDate();

const AttendancePage: React.FC = () => {
  const { t } = useTranslation(["attendance", "common"]);
  const [searchTerm, setSearchTerm] = useState("");
  const [statusFilter, setStatusFilter] = useState<ValidationFilter>("all");
  const [methodFilter, setMethodFilter] = useState<MethodFilter>("all");
  const [dayOffset, setDayOffset] = useState(0);
  const [entranceLogs, setEntranceLogs] = useState<EntranceLog[]>([]);
  const [manualCheckIn, setManualCheckIn] = useState(false);

  const loadLogs = useCallback(async () => {
    try {
      setEntranceLogs(await getEntranceLogs());
    } catch (error) {
      console.error("[Attendance] Error loading entrance logs:", error);
    }
  }, []);

  useEffect(() => {
    loadLogs();
  }, [loadLogs]);

  useEffect(() => {
    return subscribeEntrances((log) => {
      setEntranceLogs((current) =>
        current.some((item) => item.id === log.id) ? current : [log, ...current],
      );
    });
  }, []);

  const today = startOfDay(new Date());
  const day = addDays(today, -dayOffset);
  const pickDay = (iso: string) => {
    const [year, month, date] = iso.split("-").map(Number);
    if (!year || !month || !date) return;
    const picked = startOfDay(new Date(year, month - 1, date));
    const diff = Math.round((today.getTime() - picked.getTime()) / 86400000);
    setDayOffset(Math.min(DAY_LIMIT, Math.max(0, diff)));
  };
  const dayLogs = useMemo(
    () => entranceLogs.filter((log) => sameDay(new Date(log.timestamp), day)),
    [entranceLogs, day],
  );
  const dayLabel =
    dayOffset === 0
      ? t("page.today")
      : dayOffset === 1
        ? t("page.yesterday")
        : `${weekdayShort(day)} ${dayMonth(day)}`;

  return (
    <div>
      <PageHeader
        title={t("page.title")}
        subtitle={t("page.subtitle")}
        actions={
          <button type="button" className="btn btn-primary btn-sm" onClick={() => setManualCheckIn(true)}>
            <Hand size={14} className="me-1" />
            {t("manual.button")}
          </button>
        }
      />
      {manualCheckIn && <ManualCheckInModal onClose={() => setManualCheckIn(false)} />}

      <div className="card border-0 shadow-sm mb-4 km-toolbar-card">
        <div className="card-body">
          <div className="row g-3 align-items-center">
            <div className="col-12 col-lg-auto">
              <div className="d-flex align-items-center gap-2">
                <DayNav
                  offset={dayOffset}
                  max={DAY_LIMIT}
                  label={dayLabel}
                  groupLabel={t("page.day")}
                  olderLabel={t("page.older")}
                  newerLabel={t("page.newer")}
                  onChange={setDayOffset}
                />
                <div className="km-day-pick">
                  <DateField
                    value={toIso(day)}
                    min={toIso(addDays(today, -DAY_LIMIT))}
                    max={toIso(today)}
                    onChange={pickDay}
                    aria-label={t("page.pickDate")}
                  />
                </div>
                <span className="km-chip km-chip--brand">{t("page.dayTotal", { count: dayLogs.length })}</span>
              </div>
            </div>
            <div className="col-12 col-lg">
              <div className="position-relative">
                <Search
                  size={16}
                  className="position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"
                />
                <input
                  type="search"
                  className="form-control ps-5"
                  placeholder={t("page.searchPlaceholder")}
                  value={searchTerm}
                  onChange={(e) => setSearchTerm(e.target.value)}
                  aria-label={t("common:actions.search")}
                />
              </div>
            </div>
            <div className="col-sm-6 col-lg-2">
              <Select
                ariaLabel={t("fields.validation")}
                value={statusFilter}
                onChange={(value) => setStatusFilter(value as ValidationFilter)}
                options={[
                  { value: "all", label: t("filters.allStatuses") },
                  { value: "valid", label: t("common:status.valid") },
                  { value: "invalid", label: t("common:status.invalid") },
                  { value: "expiring_soon", label: t("common:status.expiring_soon") },
                ]}
              />
            </div>
            <div className="col-sm-6 col-lg-2">
              <Select
                ariaLabel={t("fields.type")}
                value={methodFilter}
                onChange={(value) => setMethodFilter(value as MethodFilter)}
                options={[
                  { value: "all", label: t("filters.allMethods") },
                  { value: "qr_scan", label: t("filters.qr") },
                  { value: "manual", label: t("filters.manual") },
                ]}
              />
            </div>
          </div>
        </div>
      </div>

      <EntranceLogsTable
        key={dayOffset}
        logs={dayLogs}
        history={entranceLogs}
        day={day}
        searchTerm={searchTerm}
        statusFilter={statusFilter}
        methodFilter={methodFilter}
      />
    </div>
  );
};

export default AttendancePage;
