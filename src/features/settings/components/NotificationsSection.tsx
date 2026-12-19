import React from "react";
import { useTranslation } from "react-i18next";
import SettingsCard from "./SettingsCard";
import SettingsToggle from "./SettingsToggle";
import { asBool } from "../api";
import type { SettingsDraft } from "../types";

interface NotificationsSectionProps {
  value: SettingsDraft;
  onChange: (patch: SettingsDraft) => void;
}

const NotificationsSection: React.FC<NotificationsSectionProps> = ({
  value,
  onChange,
}) => {
  const { t } = useTranslation("settings");
  return (
    <SettingsCard title={t("notifications.title")} hint={t("notifications.hint")}>
      <SettingsToggle
        id="notifications.membership_expiring"
        label={t("notifications.membershipExpiring")}
        hint={t("notifications.membershipExpiringHint")}
        checked={asBool(value, "notifications.membership_expiring")}
        onChange={(checked) =>
          onChange({ "notifications.membership_expiring": checked })
        }
      />
      <SettingsToggle
        id="notifications.payment_receipt"
        label={t("notifications.paymentReceipt")}
        hint={t("notifications.paymentReceiptHint")}
        checked={asBool(value, "notifications.payment_receipt")}
        onChange={(checked) => onChange({ "notifications.payment_receipt": checked })}
      />
      <SettingsToggle
        id="notifications.email_enabled"
        label={t("notifications.emailEnabled")}
        hint={t("notifications.emailEnabledHint")}
        checked={asBool(value, "notifications.email_enabled")}
        onChange={(checked) => onChange({ "notifications.email_enabled": checked })}
      />
      <SettingsToggle
        id="notifications.sms_enabled"
        label={t("notifications.smsEnabled")}
        hint={t("notifications.smsEnabledHint")}
        checked={asBool(value, "notifications.sms_enabled")}
        onChange={(checked) => onChange({ "notifications.sms_enabled": checked })}
      />
    </SettingsCard>
  );
};

export default NotificationsSection;
