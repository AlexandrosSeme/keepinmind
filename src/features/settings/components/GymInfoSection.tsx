import React from "react";
import { useTranslation } from "react-i18next";
import SettingsCard from "./SettingsCard";
import { asString } from "../api";
import type { SettingsDraft } from "../types";

interface GymInfoSectionProps {
  value: SettingsDraft;
  onChange: (patch: SettingsDraft) => void;
}

const GymInfoSection: React.FC<GymInfoSectionProps> = ({ value, onChange }) => {
  const { t } = useTranslation("settings");
  return (
    <SettingsCard title={t("gymInfo.title")} hint={t("gymInfo.hint")}>
      <div className="mb-3">
        <label className="form-label fw-semibold">{t("gymInfo.name")}</label>
        <input
          type="text"
          className="form-control"
          value={asString(value, "gym.name")}
          onChange={(e) => onChange({ "gym.name": e.target.value })}
        />
      </div>
      <div className="mb-3">
        <label className="form-label fw-semibold">{t("gymInfo.address")}</label>
        <input
          type="text"
          className="form-control"
          value={asString(value, "gym.address")}
          onChange={(e) => onChange({ "gym.address": e.target.value })}
        />
      </div>
      <div className="mb-3">
        <label className="form-label fw-semibold">{t("gymInfo.phone")}</label>
        <input
          type="text"
          className="form-control"
          value={asString(value, "gym.phone")}
          onChange={(e) => onChange({ "gym.phone": e.target.value })}
        />
      </div>
      <div className="mb-0">
        <label className="form-label fw-semibold">{t("gymInfo.email")}</label>
        <input
          type="email"
          className="form-control"
          value={asString(value, "gym.email")}
          onChange={(e) => onChange({ "gym.email": e.target.value })}
        />
      </div>
    </SettingsCard>
  );
};

export default GymInfoSection;
