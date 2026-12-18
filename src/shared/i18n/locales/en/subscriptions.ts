import type { LocaleShape } from "../../types";
import type el from "../el/subscriptions";

const subscriptions: LocaleShape<typeof el> = {
  page: {
    title: "Subscription Packages",
    subtitle: "Duration, price and active members. Assigning a plan counts the days from the start date.",
    newPackage: "New Package",
    emptyTitle: "No subscription packages",
    emptyText: "Create your first subscription package to get started",
    createPackage: "Create Package",
    count: "{{count}} packages",
    members: "{{count}} active members",
  },
  filters: {
    all: "All",
    day: "Day",
    week: "Week",
    month: "Month",
    long: "Multi-month",
  },
  confirmDelete: "Are you sure you want to delete the package “{{name}}”?",
  errors: {
    delete: "Delete failed. Check the database connection.",
    update: "Failed to update package.",
    create: "Failed to create package. Check the database connection.",
  },
  fields: {
    name: "Package name",
    namePlaceholder: "e.g. Monthly Unlimited",
    category: "Category",
    duration: "Duration",
    durationAmount: "Duration",
    durationUnit: "Unit",
    durationDays_one: "{{count}} day",
    durationDays_other: "{{count}} days",
    durationPreview_one: "{{count}} day of access",
    durationPreview_other: "{{count}} days of access",
    price: "Price (€)",
    activeMembers: "Active members",
  },
  units: {
    day_one: "Day",
    day_other: "Days",
    week_one: "Week",
    week_other: "Weeks",
    month_one: "Month",
    month_other: "Months",
    year_one: "Year",
    year_other: "Years",
  },
  form: {
    newTitle: "New Package",
    editTitle: "Edit Package",
    hint: "When this package is given to a member, it starts on the assignment day and the end date follows the duration.",
  },
};

export default subscriptions;
