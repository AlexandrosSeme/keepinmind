import type { LocaleShape } from "../../types";
import type el from "../el/layout";

const layout: LocaleShape<typeof el> = {
  nav: {
    dashboard: "Dashboard",
    financeSection: "More",
    finance: "Overview",
    members: "Members",
    subscriptions: "Subscriptions",
    payments: "Payments",
    debts: "Debts",
    calendar: "Calendar",
    attendance: "Attendance",
    "qr-scanner": "Scan QR Code",
    "view-qr": "View QR Code",
    "print-qr-codes": "Cards",
    "portal-qr": "Reception QR",
    notifications: "Notifications",
    announcements: "Announcements",
    settings: "Settings",
    staff: "Users",
    analytics: "Visits",
    "member-portal": "Member portal",
  },
  sidebar: {
    collapse: "Collapse menu",
    expand: "Expand menu",
  },
  topbar: {
    welcome: "Welcome to the management system",
    openMenu: "Open menu",
    closeMenu: "Close menu",
    notifications: "Notifications",
    accountMenu: "Account menu",
  },
  notFound: {
    title: "Page not found",
    back: "Back to Dashboard",
  },
};

export default layout;
