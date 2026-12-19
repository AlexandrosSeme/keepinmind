import React from "react";
import { useTranslation } from "react-i18next";
import SettingsCard from "./SettingsCard";
import SettingsToggle from "./SettingsToggle";
import { asBool, asNumber } from "../api";
import type { SettingsDraft } from "../types";

interface ClassesSectionProps {
  value: SettingsDraft;
  onChange: (patch: SettingsDraft) => void;
}

const ClassesSection: React.FC<ClassesSectionProps> = ({ value, onChange }) => {
  const { t } = useTranslation("settings");
  return (
    <SettingsCard title={t("classes.title")} hint={t("classes.hint")}>
      <SettingsToggle
        id="classes.require_membership"
        label={t("classes.requireMembership")}
        hint={t("classes.requireMembershipHint")}
        checked={asBool(value, "classes.require_membership")}
        onChange={(checked) => onChange({ "classes.require_membership": checked })}
      />
      <SettingsToggle
        id="classes.cancel_cutoff_enabled"
        label={t("classes.cancelCutoff")}
        hint={t("classes.cancelCutoffHint")}
        checked={asBool(value, "classes.cancel_cutoff_enabled", true)}
        onChange={(checked) => onChange({ "classes.cancel_cutoff_enabled": checked })}
      >
        <label className="form-label fw-semibold">{t("classes.cancelMinHours")}</label>
        <input
          type="number"
          min={1}
          max={48}
          className="form-control"
          value={asNumber(value, "classes.cancel_min_hours", 2)}
          onChange={(e) =>
            onChange({ "classes.cancel_min_hours": Number(e.target.value) })
          }
        />
      </SettingsToggle>
    </SettingsCard>
  );
};

export default ClassesSection;
