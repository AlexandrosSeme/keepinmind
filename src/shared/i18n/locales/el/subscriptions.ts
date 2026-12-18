const subscriptions = {
  page: {
    title: "Πακέτα Συνδρομών",
    subtitle: "Διάρκεια, τιμή και ενεργά μέλη. Η ανάθεση σε μέλος μετράει τις ημέρες από την έναρξη.",
    newPackage: "Νέο Πακέτο",
    emptyTitle: "Δεν υπάρχουν πακέτα συνδρομών",
    emptyText: "Δημιουργήστε το πρώτο πακέτο συνδρομής για να ξεκινήσετε",
    createPackage: "Δημιουργία Πακέτου",
    count: "{{count}} πακέτα",
    members: "{{count}} ενεργά μέλη",
  },
  filters: {
    all: "Όλα",
    day: "Ημέρα",
    week: "Εβδομάδα",
    month: "Μήνας",
    long: "Πολύμηνα",
  },
  confirmDelete:
    "Είστε σίγουροι ότι θέλετε να διαγράψετε το πακέτο «{{name}}»;",
  errors: {
    delete: "Αποτυχία διαγραφής. Ελέγξτε τη σύνδεση με τη βάση.",
    update: "Αποτυχία ενημέρωσης πακέτου.",
    create: "Αποτυχία δημιουργίας πακέτου. Ελέγξτε τη σύνδεση με τη βάση.",
  },
  fields: {
    name: "Όνομα πακέτου",
    namePlaceholder: "π.χ. Μηνιαία Unlimited",
    category: "Κατηγορία",
    duration: "Διάρκεια",
    durationAmount: "Διάρκεια",
    durationUnit: "Μονάδα",
    durationDays_one: "{{count}} ημέρα",
    durationDays_other: "{{count}} ημέρες",
    durationPreview_one: "{{count}} ημέρα ισχύος",
    durationPreview_other: "{{count}} ημέρες ισχύος",
    price: "Τιμή (€)",
    activeMembers: "Ενεργά μέλη",
  },
  units: {
    day_one: "Ημέρα",
    day_other: "Ημέρες",
    week_one: "Εβδομάδα",
    week_other: "Εβδομάδες",
    month_one: "Μήνας",
    month_other: "Μήνες",
    year_one: "Χρόνος",
    year_other: "Χρόνια",
  },
  form: {
    newTitle: "Νέο Πακέτο",
    editTitle: "Επεξεργασία Πακέτου",
    hint: "Όταν το πακέτο μπει σε μέλος, η έναρξη είναι η ημέρα ανάθεσης και η λήξη μετράει από τη διάρκεια.",
  },
} as const;

export default subscriptions;
