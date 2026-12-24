import type elCommon from "./locales/el/common";
import type elLayout from "./locales/el/layout";
import type elDashboard from "./locales/el/dashboard";
import type elMembers from "./locales/el/members";
import type elSubscriptions from "./locales/el/subscriptions";
import type elPayments from "./locales/el/payments";
import type elDebts from "./locales/el/debts";
import type elBookings from "./locales/el/bookings";
import type elAttendance from "./locales/el/attendance";
import type elCheckin from "./locales/el/checkin";
import type elQrCodes from "./locales/el/qrCodes";
import type elAnnouncements from "./locales/el/announcements";
import type elNotifications from "./locales/el/notifications";
import type elSettings from "./locales/el/settings";
import type elMemberPortal from "./locales/el/memberPortal";
import type elAuth from "./locales/el/auth";
import type elStaff from "./locales/el/staff";

/** Greek resource shape used by i18next types. Runtime bundles load on demand. */
export type ElResources = {
  common: typeof elCommon;
  layout: typeof elLayout;
  dashboard: typeof elDashboard;
  members: typeof elMembers;
  subscriptions: typeof elSubscriptions;
  payments: typeof elPayments;
  debts: typeof elDebts;
  bookings: typeof elBookings;
  attendance: typeof elAttendance;
  checkin: typeof elCheckin;
  qrCodes: typeof elQrCodes;
  announcements: typeof elAnnouncements;
  notifications: typeof elNotifications;
  settings: typeof elSettings;
  memberPortal: typeof elMemberPortal;
  auth: typeof elAuth;
  staff: typeof elStaff;
};
