const labels: Record<string, [string, string]> = {
  sessions: ["Συνεδρίες", "Sessions"],
  views: ["Προβολές", "Views"],
  people: ["Συνδεδεμένοι χρήστες", "Signed-in users"],
  returning: ["Επιστρέφοντες", "Returning"],
  new: ["Νέοι χρήστες", "First seen"],
  per_session: ["Προβολές ανά συνεδρία", "Views per session"],
  duration: ["Μέση διάρκεια", "Mean duration"],
  active: ["Μέσος ενεργός χρόνος", "Mean active time"],
  day: ["Σήμερα", "Today"],
  week: ["Τελευταίες 7 ημέρες", "Last 7 days"],
  away15: ["Απουσία 15+ ημερών", "Away 15+ days"],
  away30: ["Απουσία 30+ ημερών", "Away 30+ days"],
  never: ["Χωρίς καταγεγραμμένη χρήση", "No usage recorded"],
  noVisits: [
    "Ενεργή συνδρομή χωρίς είσοδο για 30 ημέρες",
    "Active membership, no check-in in 30 days",
  ],
  noLogin: ["Χωρίς καταγεγραμμένη σύνδεση", "No login recorded"],
  installed: ["Χρήση από αρχική οθόνη", "Standalone usage"],
  browser: ["Μόνο browser", "Browser only"],
  success: ["Επιτυχείς συνδέσεις · 24ωρο", "Successful logins · 24h"],
  failed: ["Αποτυχημένες συνδέσεις · 24ωρο", "Failed logins · 24h"],
  rejected: ["Απορρίψεις εισόδου · 24ωρο", "Denied check-ins · 24h"],
  locked: ["Κλειδωμένα PIN", "Locked PINs"],
  cards: ["Ακυρωμένες ή χαμένες κάρτες", "Cancelled or lost cards"],
  pending: ["Συσκευές προς έγκριση", "Pending devices"],
  revoke: ["Αποσύνδεση συσκευής", "Session revoked"],
  login: ["Σύνδεση", "Sign in"],
  logout: ["Αποσύνδεση", "Sign out"],
  book: ["Κράτηση", "Booking"],
  cancel: ["Ακύρωση κράτησης", "Booking cancelled"],
  payment: ["Καταχώριση πληρωμής", "Payment recorded"],
  renew: ["Ανανέωση συνδρομής", "Renewal"],
  scan: ["Έλεγχος εισόδου", "Check-in attempt"],
  reset: ["Επαναφορά PIN", "PIN reset"],
  approve: ["Έγκριση συσκευής", "Device approved"],
  dashboard: ["Αρχική", "Dashboard"],
  analytics: ["Επισκεψιμότητα", "Analytics"],
  members: ["Μέλη", "Members"],
  member: ["Χώρος μέλους", "Member portal"],
  subscriptions: ["Συνδρομές", "Memberships"],
  calendar: ["Πρόγραμμα", "Schedule"],
  attendance: ["Ιστορικό εισόδων", "Attendance"],
  settings: ["Ρυθμίσεις", "Settings"],
  payments: ["Πληρωμές", "Payments"],
  "qr-scanner": ["Έλεγχος εισόδου", "Entry check"],
  announcements: ["Ανακοινώσεις", "Announcements"],
  bookings: ["Κρατήσεις", "Bookings"],
  qr: ["Ψηφιακή κάρτα", "QR pass"],
  app: ["Εφαρμογή", "App"],
  staff: ["Χρήστες", "Staff"],
  users: ["Χρήστες", "Users"],
  "portal-qr": ["QR υποδοχής", "Reception QR"],
  "user-qr": ["QR χρήστη", "User QR"],
  finance: ["Οικονομικά", "Finance"],
};
export const label = (key: string, gr: boolean) =>
  labels[key]?.[gr ? 0 : 1] ?? key;
export function pageName(path: string, gr: boolean) {
  if (path === "/") return gr ? "Αρχική σελίδα" : "Home";
  if (/^\/members\/\d+/.test(path))
    return gr ? "Καρτέλα μέλους" : "Member profile";
  return path
    .split("/")
    .filter(Boolean)
    .map((part) => label(part, gr))
    .join(" › ");
}

const greekAreas: Record<string, string> = {
  Alimos: "Άλιμος",
  Álimos: "Άλιμος",
  Athens: "Αθήνα",
  Attica: "Αττική",
  Attiki: "Αττική",
  Piraeus: "Πειραιάς",
  Thessaloniki: "Θεσσαλονίκη",
  Glyfada: "Γλυφάδα",
  GR: "Ελλάδα",
};
export function areaName(area: string | null | undefined, gr: boolean) {
  if (!area) return "—";
  return gr
    ? area
        .split(", ")
        .map((part) => greekAreas[part] ?? part)
        .join(", ")
    : area;
}
