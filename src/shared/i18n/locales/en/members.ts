import type { LocaleShape } from "../../types";
import type el from "../el/members";

const members: LocaleShape<typeof el> = {
  page: {
    title: "Gym Members",
    newMember: "New Member",
    searchPlaceholder: "Search members (name, phone)...",
    filters: "Filters",
    allStatuses: "All statuses",
    export: "Export",
    addTitle: "Add New Member",
    editTitle: "Edit Member",
    empty: "No members found",
    import: "Import Excel",
    portalQr: "Reception QR",
    importing: "Importing...",
    importHint:
      "Columns: first name, last name, phone, registration date, package start, package end. A phone that is already on the list is left as it is.",
    importDone:
      "Added {{created}}. Already on the list: {{skipped}}. Rows with a problem: {{errors}}.",
    importErrorRow: "Row {{row}}: {{reason}}",
    importFailed: "Import failed",
    importReasons: {
      missing_name: "missing first or last name",
      missing_phone: "missing a valid phone",
      bad_date: "invalid package date",
      too_many_rows: "the file is over the limit",
    },
  },
  confirmDelete: "Are you sure you want to delete this member?",
  fields: {
    name: "Full Name",
    firstName: "First name",
    lastName: "Last name",
    phone: "Phone",
    email: "Email",
    password: "Portal password",
    passwordHint: "Optional. At least {{min}} characters.",
    noPlan: "No package",
    status: "Status",
    package: "Package",
    expiry: "Expiry",
    expiryDate: "Expiry Date",
    dateRegistered: "Registered",
    dateExpired: "Package end",
    dateBirth: "Birth date",
    territory: "Area",
    photo: "Profile Photo",
    actions: "Actions",
    yearAttendance: "Visits this year",
    notSet: "Not set",
  },
  actions: {
    view: "View",
    activateCard: "Activate Card",
    printNewCard: "Print New Card",
    cancelCard: "Cancel Card",
    cancelCardLost: "Cancel Card (Lost)",
  },
  cardLost: {
    confirmActivate: "Are you sure you want to activate {{name}}'s card?",
    confirmCancel:
      "Are you sure you want to cancel {{name}}'s card?\n\nThe card will be unusable until a new one is printed.",
    activated: "{{name}}'s card was activated successfully.",
    cancelled: "{{name}}'s card was cancelled. You can now print a new card.",
  },
  details: {
    title: "Member Details",
    backToList: "Back to List",
    errors: {
      noId: "Member ID not found",
      noDb: "The database connection is not available",
      notFoundById: "No member found with this ID",
      load: "Error loading data",
      notFound: "Member not found",
    },
  },
  attendance: {
    title: "Visits",
    chartTitle: "Visits per month",
    tooltip_one: "{{count}} visit",
    tooltip_other: "{{count}} visits",
    week: "Week",
    month: "Month",
    year: "Year",
  },
  logs: {
    empty: "No records",
    date: "Date",
    method: "Method",
    status: "Status",
    message: "Message",
  },
};

export default members;
