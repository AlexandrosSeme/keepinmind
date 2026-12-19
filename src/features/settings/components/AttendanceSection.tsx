import React from "react";
import { useTranslation } from "react-i18next";
import SettingsCard from "./SettingsCard";
import SettingsToggle from "./SettingsToggle";
import { asBool, asNumber } from "../api";
import type { SettingsDraft } from "../types";

interface AttendanceSectionProps {
  value: SettingsDraft;
  onChange: (patch: SettingsDraft) => void;
}

const AttendanceSection: React.FC<AttendanceSectionProps> = ({ value, onChange }) => {
  const { t } = useTranslation("settings");
  return (
    <SettingsCard title={t("attendance.title")} hint={t("attendance.hint")}>
      <SettingsToggle
        id="attendance.grace_period_enabled"
        label={t("attendance.gracePeriod")}
        hint={t("attendance.gracePeriodHint")}
        checked={asBool(value, "attendance.grace_period_enabled", true)}
        onChange={(checked) => onChange({ "attendance.grace_period_enabled": checked })}
      >
        <label className="form-label fw-semibold">{t("attendance.gracePeriodDays")}</label>
        <input
          type="number"
          min={1}
          max={30}
          className="form-control"
          value={asNumber(value, "attendance.grace_period_days", 3)}
          onChange={(e) =>
            onChange({ "attendance.grace_period_days": Number(e.target.value) })
          }
        />
      </SettingsToggle>
      <SettingsToggle
        id="attendance.capacity_limit_enabled"
        label={t("attendance.capacityLimit")}
        hint={t("attendance.capacityLimitHint")}
        checked={asBool(value, "attendance.capacity_limit_enabled", true)}
        onChange={(checked) => onChange({ "attendance.capacity_limit_enabled": checked })}
      >
        <label className="form-label fw-semibold">{t("attendance.maxConcurrentVisits")}</label>
        <input
          type="number"
          min={1}
          max={10000}
          className="form-control"
          value={asNumber(value, "attendance.max_concurrent_visits", 100)}
          onChange={(e) =>
            onChange({ "attendance.max_concurrent_visits": Number(e.target.value) })
          }
        />
      </SettingsToggle>
    </SettingsCard>
  );
};

export default AttendanceSection;
