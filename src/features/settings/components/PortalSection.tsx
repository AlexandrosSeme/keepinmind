import React from "react";
import { useTranslation } from "react-i18next";
import SettingsCard from "./SettingsCard";
import SettingsToggle from "./SettingsToggle";
import { asBool, asString } from "../api";
import type { SettingsDraft } from "../types";

interface PortalSectionProps {
  value: SettingsDraft;
  onChange: (patch: SettingsDraft) => void;
}

function authMethods(phone: boolean, email: boolean): string {
  if (phone && email) return "both";
  if (email) return "email";
  return "phone";
}

const PortalSection: React.FC<PortalSectionProps> = ({ value, onChange }) => {
  const { t } = useTranslation("settings");
  const methods = asString(value, "portal.auth_methods") || "both";
  const phoneOn = methods === "phone" || methods === "both";
  const emailOn = methods === "email" || methods === "both";

  return (
    <SettingsCard title={t("portal.title")} hint={t("portal.hint")}>
      <SettingsToggle
        id="portal.auth_phone"
        label={t("portal.authPhone")}
        hint={t("portal.authPhoneHint")}
        checked={phoneOn}
        onChange={(checked) => {
          if (!checked && !emailOn) return;
          onChange({ "portal.auth_methods": authMethods(checked, emailOn) });
        }}
      />
      <SettingsToggle
        id="portal.auth_email"
        label={t("portal.authEmail")}
        hint={t("portal.authEmailHint")}
        checked={emailOn}
        onChange={(checked) => {
          if (!checked && !phoneOn) return;
          onChange({ "portal.auth_methods": authMethods(phoneOn, checked) });
        }}
      />
      <SettingsToggle
        id="portal.phone_otp"
        label={t("portal.phoneOtp")}
        hint={t("portal.phoneOtpHint")}
        checked={asBool(value, "portal.phone_otp")}
        onChange={(checked) => onChange({ "portal.phone_otp": checked })}
      />
      <SettingsToggle
        id="portal.show_debts"
        label={t("portal.showDebts")}
        hint={t("portal.showDebtsHint")}
        checked={asBool(value, "portal.show_debts")}
        onChange={(checked) => onChange({ "portal.show_debts": checked })}
      />
    </SettingsCard>
  );
};

export default PortalSection;
