import type { LocaleShape } from "../../types";
import type el from "../el/settings";

const settings: LocaleShape<typeof el> = {
  page: {
    title: "Settings",
    subtitle: "The admin turns each rule on or off. None of them are required.",
    saved: "Settings saved.",
    loadError: "Settings could not be loaded.",
    saveError: "Settings could not be saved.",
    unauthorized: "You do not have permission to view or change settings.",
  },
  status: {
    enabled: "Enabled",
    disabled: "Disabled",
  },
  gymInfo: {
    title: "Gym details",
    hint: "Optional. When filled in, they appear in the member portal.",
    name: "Name",
    address: "Address",
    phone: "Phone",
    email: "Email",
  },
  memberships: {
    title: "Memberships",
    hint: "Turn on only the rules you want to use.",
    expiringSoon: "Mark memberships that expire soon",
    expiringSoonHint: "When on, members inside the window are shown as expiring soon.",
    expiringSoonDays: "Days before expiry",
    allowOverlap: "Overlapping memberships",
    allowOverlapHint: "When off, a new purchase starts the day after the current membership ends.",
  },
  attendance: {
    title: "Entry",
    hint: "Optional checks at the door and at reception.",
    gracePeriod: "Entry after expiry",
    gracePeriodHint: "When on, the member can still enter for a few days after expiry.",
    gracePeriodDays: "Grace days",
    capacityLimit: "Limit people inside the gym",
    capacityLimitHint: "When on, entry stops once this number is reached.",
    maxConcurrentVisits: "Maximum people",
  },
  portal: {
    title: "Member portal",
    hint: "Choose which sign-in methods members can use. At least one stays on.",
    authPhone: "Sign in with phone",
    authPhoneHint: "The member enters with the mobile number on the list.",
    authEmail: "Sign in with email",
    authEmailHint: "The member enters with email and password.",
    phoneOtp: "SMS code for phone sign-in",
    phoneOtpHint: "Off. Turning it on sends SMS and costs money.",
    showDebts: "Show debts in the member portal",
    showDebtsHint: "Off. Turn it on only if members should see what they owe.",
  },
  classes: {
    title: "Classes",
    hint: "Optional booking rules.",
    requireMembership: "Require an active membership to book",
    requireMembershipHint: "When off, a member without an active package can still book a spot.",
    cancelCutoff: "Booking cancel deadline",
    cancelCutoffHint: "When on, cancellation stops a few hours before the class.",
    cancelMinHours: "Hours before class",
  },
  notifications: {
    title: "Notifications",
    hint: "Turn on only the messages you want to send. Announcements stay portal-only.",
    membershipExpiring: "Membership expiry reminder",
    membershipExpiringHint: "Notifies members whose membership expires soon.",
    paymentReceipt: "Receipt after a payment",
    paymentReceiptHint: "Sends a receipt email when a payment or refund is recorded.",
    emailEnabled: "Send email",
    emailEnabledHint: "Master switch for welcome, expiry and receipt emails.",
    smsEnabled: "Send SMS",
    smsEnabledHint: "Master switch for SMS. Needs a provider configured on the server.",
  },
};

export default settings;
