export type SettingValue = string | number | boolean;

export type SettingsDraft = Record<string, SettingValue>;

export interface SettingRow {
  key: string;
  label: string;
  type: string;
  value: SettingValue;
}

export type GroupedSettings = Record<string, SettingRow[]>;

export const BUSINESS_SETTING_KEYS = [
  "gym.name",
  "gym.address",
  "gym.phone",
  "gym.email",
  "memberships.allow_overlap",
  "memberships.expiring_soon_days",
  "attendance.grace_period_days",
  "attendance.max_concurrent_visits",
  "portal.auth_methods",
  "portal.phone_otp",
  "portal.show_debts",
  "classes.cancel_min_hours",
  "classes.require_membership",
  "finance.currency",
  "finance.vat_rate",
  "finance.invoice_due_days",
  "notifications.sms_enabled",
  "notifications.email_enabled",
  "notifications.membership_expiring",
  "notifications.payment_receipt",
  "notifications.class_reminder",
] as const;
