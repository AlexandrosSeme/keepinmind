import React from "react";
import { useTranslation } from "react-i18next";
import SettingsCard from "./SettingsCard";
import SettingsToggle from "./SettingsToggle";
import { asBool, asNumber } from "../api";
import type { SettingsDraft } from "../types";

interface MembershipsSectionProps {
  value: SettingsDraft;
  onChange: (patch: SettingsDraft) => void;
}

const MembershipsSection: React.FC<MembershipsSectionProps> = ({ value, onChange }) => {
  const { t } = useTranslation("settings");
  return (
    <SettingsCard title={t("memberships.title")} hint={t("memberships.hint")}>
      <SettingsToggle
        id="memberships.expiring_soon_enabled"
        label={t("memberships.expiringSoon")}
        hint={t("memberships.expiringSoonHint")}
        checked={asBool(value, "memberships.expiring_soon_enabled", true)}
        onChange={(checked) => onChange({ "memberships.expiring_soon_enabled": checked })}
      >
        <label className="form-label fw-semibold">{t("memberships.expiringSoonDays")}</label>
        <input
          type="number"
          min={1}
          max={60}
          className="form-control"
          value={asNumber(value, "memberships.expiring_soon_days", 14)}
          onChange={(e) =>
            onChange({ "memberships.expiring_soon_days": Number(e.target.value) })
          }
        />
      </SettingsToggle>
      <SettingsToggle
        id="memberships.allow_overlap"
        label={t("memberships.allowOverlap")}
        hint={t("memberships.allowOverlapHint")}
        checked={asBool(value, "memberships.allow_overlap")}
        onChange={(checked) => onChange({ "memberships.allow_overlap": checked })}
      />
    </SettingsCard>
  );
};

export default MembershipsSection;
