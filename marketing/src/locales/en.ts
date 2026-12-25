import type { Copy } from "./el";

export const en: Copy = {
  meta: {
    title: "Melos — Gym management software",
    description:
      "Members, memberships, payments, QR entry and class bookings. Front desk and members work in the same system.",
  },
  nav: {
    flow: "How it works",
    features: "Features",
    bookings: "Bookings",
    portal: "Member portal",
    demo: "Request a demo",
    menu: "Menu",
    close: "Close",
    language: "Language",
  },
  hero: {
    eyebrow: "For gyms",
    title: "Members, payments and classes in one system",
    lead: "The front desk sees who has an active membership, who still owes, and which class is full. Members check in with QR and book from their phone.",
    primary: "Request a demo",
    secondary: "See how it works",
  },
  live: {
    title: "Today at the gym",
    live: "Live",
    tabs: {
      desk: "Front desk",
      floor: "Entry",
      classes: "Classes",
    },
    stats: [
      { value: 128, label: "Active members" },
      { value: 46, label: "Check-ins today" },
      { value: 18, label: "Bookings" },
    ],
    desk: [
      { name: "Maria K.", detail: "Membership until 12 January", status: "Active" },
      { name: "Nikos P.", detail: "Expires in 4 days", status: "Renew" },
      { name: "Eleni D.", detail: "Membership balance", status: "Due" },
    ],
    floor: [
      { name: "Giorgos A.", detail: "QR · 18:12", status: "Entered" },
      { name: "Sofia M.", detail: "QR · 18:09", status: "Entered" },
      { name: "Kostas N.", detail: "Membership expired", status: "Denied" },
    ],
    classes: [
      { name: "Boxing", detail: "19:00 · 9/12 spots", status: "Open" },
      { name: "Pilates", detail: "20:00 · 12/12 spots", status: "Full" },
      { name: "Personal", detail: "21:00 · Nikos P.", status: "Booked" },
    ],
  },
  flow: {
    eyebrow: "How it works",
    title: "From the door to the end of the day",
    steps: [
      {
        title: "Entry",
        text: "The member shows a QR code from their phone. An active membership lets them in. An expired one is flagged immediately.",
      },
      {
        title: "Front desk",
        text: "You see who needs to renew, who still owes, and which memberships expire in the next few days.",
      },
      {
        title: "Classes",
        text: "Members book or cancel from their phone. Open spots update immediately.",
      },
      {
        title: "End of day",
        text: "Check-ins, payments and full classes are in front of you.",
      },
    ],
  },
  features: {
    eyebrow: "Features",
    title: "What the front desk needs every day",
    items: [
      {
        id: "members",
        title: "Members",
        text: "A member profile with contact details, membership and visit history.",
      },
      {
        id: "plans",
        title: "Memberships",
        text: "Plans, renewals, freezes and expiry dates.",
      },
      {
        id: "pay",
        title: "Payments",
        text: "What was paid, what is still open, and who has a balance.",
      },
      {
        id: "entry",
        title: "Attendance",
        text: "QR at the door, a membership check and a log of every visit.",
      },
      {
        id: "book",
        title: "Bookings",
        text: "Weekly schedule, spots per class and bookings from the phone.",
      },
      {
        id: "staff",
        title: "Staff",
        text: "Separate access for management, front desk and coaches.",
      },
    ],
    preview: {
      members: [
        { name: "Maria K.", detail: "Active until 12 January", status: "Active" },
        { name: "Nikos P.", detail: "Last visit today", status: "Visit" },
        { name: "Eleni D.", detail: "New member", status: "Profile" },
      ],
      plans: [
        { name: "Monthly", detail: "Renews 12 January", status: "Active" },
        { name: "Quarterly", detail: "7-day freeze", status: "Frozen" },
        { name: "Yearly", detail: "Expires in 4 days", status: "Expiry" },
      ],
      pay: [
        { name: "Maria K.", detail: "Monthly membership", status: "Paid" },
        { name: "Eleni D.", detail: "Balance €25", status: "Due" },
        { name: "Nikos P.", detail: "Renewal", status: "Pending" },
      ],
      entry: [
        { name: "Giorgos A.", detail: "QR · 18:12", status: "Entered" },
        { name: "Sofia M.", detail: "QR · 18:09", status: "Entered" },
        { name: "Kostas N.", detail: "Membership expired", status: "Denied" },
      ],
      book: [
        { name: "Pilates", detail: "18:00 · 7/10 spots", status: "Open" },
        { name: "Boxing", detail: "19:00 · 12/12 spots", status: "Full" },
        { name: "Personal", detail: "20:00 · Giorgos M.", status: "Booked" },
      ],
      staff: [
        { name: "Anna P.", detail: "Coach", status: "Classes" },
        { name: "Front desk", detail: "Entry and payments", status: "Shift" },
        { name: "Management", detail: "Members and reports", status: "Full" },
      ],
    },
  },
  bookings: {
    eyebrow: "Bookings",
    title: "Members book a spot from their phone",
    text: "Pick a day and a class. Spots change the same way they do when a member books or cancels.",
    days: ["Mon", "Tue", "Wed", "Thu", "Fri"],
    book: "Book a spot",
    booked: "Booked",
    full: "Full",
    spots: "spots",
    coach: "with",
    classes: [
      { day: 0, time: "07:30", title: "Strength", coach: "Anna P.", spots: 8, max: 12 },
      { day: 0, time: "19:00", title: "Boxing", coach: "Nikos R.", spots: 11, max: 12 },
      { day: 1, time: "18:00", title: "Pilates", coach: "Eleni K.", spots: 6, max: 10 },
      { day: 1, time: "20:00", title: "Personal", coach: "Giorgos M.", spots: 1, max: 1 },
      { day: 2, time: "09:00", title: "Mobility", coach: "Anna P.", spots: 4, max: 12 },
      { day: 2, time: "19:30", title: "Boxing", coach: "Nikos R.", spots: 12, max: 12 },
      { day: 3, time: "18:00", title: "Pilates", coach: "Eleni K.", spots: 7, max: 10 },
      { day: 3, time: "20:30", title: "Open gym", coach: "Front desk", spots: 14, max: 20 },
      { day: 4, time: "17:30", title: "Strength", coach: "Anna P.", spots: 5, max: 12 },
      { day: 4, time: "19:00", title: "Open class", coach: "Melos team", spots: 22, max: 30 },
    ],
  },
  portal: {
    eyebrow: "Member portal",
    title: "Membership, QR and bookings on the phone",
    text: "Members sign in with phone and PIN, show a QR at the door, and book a class without calling the front desk.",
    screens: {
      card: "Card",
      qr: "QR",
      book: "Booking",
    },
    member: "Maria K.",
    plan: "Membership until 12 January",
    qrHint: "Show this at the door",
    nextClass: "Next class",
    className: "Pilates · 18:00",
    points: [
      "Sign in with phone and PIN",
      "QR for the door",
      "Schedule and class bookings",
      "Gym announcements",
    ],
  },
  contact: {
    eyebrow: "Demo",
    title: "See Melos in your gym",
    text: "We book a short demo covering members, payments, entry and classes.",
    action: "Request a demo",
    subject: "Melos demo",
  },
  gallery: {
    eyebrow: "The floor",
    title: "For gyms with machines and classes",
  },
  photos: {
    floor: "Gym floor with machines and weights",
    reception: "Gym reception desk with a computer",
    studio: "Group training room",
    entrance: "Gym entrance",
    weights: "Rack with barbell and plates",
    cardio: "Treadmills and bikes in a gym",
    cables: "Cable machines and strength equipment",
    dumbbells: "Dumbbells, kettlebells and plates",
  },
  footer: "Melos · gym management software",
};
