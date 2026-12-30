/**
 * Translates json-server paths and records into the Laravel API, and maps
 * Laravel resources back to the shapes the React screens already render.
 */

const PATH_ALIASES: Record<string, string> = {
  "/packages": "/membership-plans",
  "/entrance_logs": "/entrance-logs",
  "/debts": "/finance/debts",
  "/bookings": "/class-sessions",
  "/staff": "/users",
};

const UI_ROLE_TO_SLUG: Record<string, string> = {
  admin: "admin",
  owner: "manager",
  trainer: "trainer",
  accountant: "receptionist",
  manager: "manager",
  receptionist: "receptionist",
};

const SLUG_TO_UI_ROLE: Record<string, string> = {
  admin: "admin",
  manager: "owner",
  receptionist: "accountant",
  trainer: "trainer",
  owner: "owner",
  accountant: "accountant",
};

const PAYMENT_METHOD_TO_API: Record<string, string> = {
  Μετρητα: "cash",
  Καρτα: "card",
  "Τραπεζικη Μεταφορα": "bank_transfer",
  IRIS: "web",
  Αλλο: "cash",
  cash: "cash",
  card: "card",
  bank_transfer: "bank_transfer",
  web: "web",
};

const API_METHOD_TO_UI: Record<string, string> = {
  cash: "Μετρητα",
  card: "Καρτα",
  bank_transfer: "Τραπεζικη Μεταφορα",
  web: "IRIS",
};

type Row = Record<string, unknown>;

function isRow(value: unknown): value is Row {
  return typeof value === "object" && value !== null && !Array.isArray(value);
}

export function aliasPath(pathname: string): string {
  for (const [from, to] of Object.entries(PATH_ALIASES)) {
    if (pathname === from || pathname.startsWith(`${from}/`)) {
      return to + pathname.slice(from.length);
    }
  }
  return pathname;
}

/** Drops json-server operators and uses Laravel's query names. */
export function toLaravelSearch(search: URLSearchParams): URLSearchParams {
  const next = new URLSearchParams();
  const sort = search.get("_sort");
  const order = search.get("_order");
  const limit = search.get("_limit");
  if (sort) next.set("sort", sort);
  if (order) next.set("direction", order);
  next.set("per_page", limit ?? "100");

  search.forEach((value, key) => {
    if (key.startsWith("_")) return;
    if (key === "timestamp_gte") next.set("from", value);
    else if (key === "timestamp_lte") next.set("to", value);
    else if (key === "memberId") next.set("member_id", value);
    else next.set(key, value);
  });

  return next;
}

function greekOrIsoDate(value: unknown): string | undefined {
  if (typeof value !== "string") return undefined;
  const trimmed = value.trim();
  const greek = trimmed.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
  if (greek) return `${greek[3]}-${greek[2]}-${greek[1]}`;
  if (/^\d{4}-\d{2}-\d{2}$/.test(trimmed)) return trimmed;
  return undefined;
}

function isoToGR(value: unknown): string {
  if (typeof value !== "string" || value.length < 10) return "";
  const [year, month, day] = value.slice(0, 10).split("-");
  if (!year || !month || !day || year.length !== 4) return value;
  return `${day}/${month}/${year}`;
}

/** Member rows only. `/memberships` and `/membership-plans` must not match. */
function isMemberRecordPath(pathname: string): boolean {
  return pathname === "/members" || pathname.startsWith("/members/");
}

function roleSlug(raw: Row): string | undefined {
  const role = raw.role;
  if (typeof role === "string") return role;
  if (isRow(role) && typeof role.slug === "string") return role.slug;
  return undefined;
}

function mapMember(raw: Row): Row {
  const membership = isRow(raw.current_membership) ? raw.current_membership : null;
  const plan = membership && isRow(membership.plan) ? membership.plan : null;
  const subscription = raw.subscription_status;
  const status =
    subscription === "active" ||
    subscription === "expiring_soon" ||
    subscription === "expired"
      ? subscription
      : "expired";

  return {
    id: raw.id,
    code: raw.code,
    first_name: typeof raw.first_name === "string" ? raw.first_name : "",
    last_name: typeof raw.last_name === "string" ? raw.last_name : "",
    name: typeof raw.name === "string" ? raw.name : "",
    phone: typeof raw.phone === "string" ? raw.phone : "",
    homePhone: typeof raw.home_phone === "string" ? raw.home_phone : "",
    email: raw.email ?? undefined,
    status,
    expiry: isoToGR(membership?.ends_at),
    package: typeof plan?.name === "string" ? plan.name : "",
    membershipId: typeof membership?.id === "number" ? membership.id : undefined,
    planId: typeof plan?.id === "number" ? plan.id : undefined,
    planCategory:
      plan?.category === "subscription" || plan?.category === "hourly" || plan?.category === "kids"
        ? plan.category
        : undefined,
    dateRegistered: isoToGR(raw.joined_at) || undefined,
    packageStart: isoToGR(membership?.starts_at) || undefined,
    dateExpired: isoToGR(membership?.ends_at) || undefined,
    dateBirth: isoToGR(raw.birth_date) || undefined,
    territory: typeof raw.address === "string" ? raw.address : undefined,
    photo_url: typeof raw.photo_url === "string" ? raw.photo_url : undefined,
    medicalDocumentPages: typeof raw.medical_document_pages === "number" ? raw.medical_document_pages : 0,
    card_lost: raw.card_status === "lost",
    hasPortalPin: raw.has_portal_pin === true,
    portalDevices: mapPortalDevices(raw.portal_devices),
    notes: typeof raw.notes === "string" ? raw.notes : undefined,
    onboarding: mapOnboarding(raw.onboarding),
  };
}

function mapPortalDevices(value: unknown): Row[] | undefined {
  if (!Array.isArray(value)) return undefined;
  return value.filter(isRow).map((device) => ({
    id: device.id,
    platform: typeof device.platform === "string" ? device.platform : null,
    browser: typeof device.browser === "string" ? device.browser : null,
    model: typeof device.model === "string" ? device.model : null,
    label:
      typeof device.label === "string" && device.label
        ? device.label
        : [device.model, device.platform, device.browser].filter((part) => typeof part === "string" && part).join(" · ") ||
          "Unknown device",
    status:
      device.status === "approved" || device.status === "rejected" || device.status === "pending"
        ? device.status
        : "pending",
    kind: device.kind === "extra" || device.kind === "first" ? device.kind : undefined,
    deviceUuid: typeof device.device_uuid === "string" ? device.device_uuid : undefined,
    shortId:
      typeof device.short_id === "string" && device.short_id
        ? device.short_id
        : typeof device.device_uuid === "string"
          ? device.device_uuid.slice(-8)
          : "",
    usedByOthers: device.used_by_others === true,
    otherMembers: Array.isArray(device.other_members)
      ? device.other_members.filter((name): name is string => typeof name === "string")
      : [],
    lastUsedAt: typeof device.last_used_at === "string" ? device.last_used_at : null,
  }));
}

function mapOnboarding(value: unknown): { health?: Row; consents?: Row } | undefined {
  if (!isRow(value)) return undefined;
  const health = isRow(value.health) ? value.health : undefined;
  const consents = isRow(value.consents) ? value.consents : undefined;
  if (!health && !consents) return undefined;
  return { health, consents };
}

function mapPayment(raw: Row): Row {
  const member = isRow(raw.member) ? raw.member : null;
  const membership = isRow(raw.membership) ? raw.membership : null;
  const status = raw.status;
  return {
    id: raw.id,
    memberId: raw.member_id,
    memberName: typeof member?.name === "string" ? member.name : "",
    package: typeof membership?.plan === "string" ? membership.plan : undefined,
    amount: typeof raw.amount === "number" ? raw.amount : 0,
    date: isoToGR(raw.paid_at),
    status:
      status === "pending" || status === "failed" || status === "completed"
        ? status
        : "completed",
    method:
      typeof raw.method === "string"
        ? (API_METHOD_TO_UI[raw.method] ?? raw.method)
        : "Μετρητα",
    type: raw.type === "refund" || raw.type === "charge" ? raw.type : undefined,
    invoiceId: typeof raw.invoice_id === "number" ? raw.invoice_id : undefined,
  };
}

function planDurationDays(raw: Row): number {
  if (typeof raw.duration_days === "number" && raw.duration_days > 0) return raw.duration_days;
  if (typeof raw.durationDays === "number" && raw.durationDays > 0) return raw.durationDays;
  if (typeof raw.duration === "string") {
    const parsed = Number.parseInt(raw.duration, 10);
    if (Number.isFinite(parsed) && parsed > 0) return parsed;
  }
  return 30;
}

function planPrice(raw: Row): number {
  if (typeof raw.price === "number") return raw.price;
  if (typeof raw.price_cents === "number") return raw.price_cents / 100;
  return 0;
}

function mapPlan(raw: Row): Row {
  const category = raw.category;
  const durationDays = planDurationDays(raw);
  return {
    id: raw.id,
    name: raw.name,
    category:
      category === "hourly" || category === "kids" || category === "subscription"
        ? category
        : "subscription",
    duration: typeof raw.duration === "string" && raw.duration ? raw.duration : `${durationDays}`,
    durationDays,
    price: planPrice(raw),
  };
}

function mapDebt(raw: Row): Row {
  const member = isRow(raw.member) ? raw.member : null;
  const severity = raw.debt_status;
  return {
    id: raw.id,
    memberId: raw.member_id,
    name: typeof member?.name === "string" ? member.name : "",
    amount: typeof raw.balance === "number" ? raw.balance : 0,
    dueDate: isoToGR(raw.due_date) || undefined,
    daysOverdue: typeof raw.days_overdue === "number" ? raw.days_overdue : 0,
    status:
      severity === "warning" || severity === "critical" || severity === "overdue"
        ? severity
        : "overdue",
    lastContact: isoToGR(raw.last_contact) || undefined,
    phone: typeof member?.phone === "string" ? member.phone : undefined,
    email: typeof member?.email === "string" ? member.email : undefined,
  };
}

function mapEntrance(raw: Row): Row {
  const memberStatus = raw.member_status;
  const validation = raw.validation_status;
  const entrance = raw.entrance_type;
  return {
    id: raw.id,
    memberId: typeof raw.member_id === "number" ? raw.member_id : 0,
    memberName: raw.member_name ?? "",
    memberPhone: raw.member_phone ?? "",
    memberStatus:
      memberStatus === "active" ||
      memberStatus === "expiring_soon" ||
      memberStatus === "expired"
        ? memberStatus
        : "active",
    validationStatus:
      validation === "valid" || validation === "invalid" || validation === "expiring_soon"
        ? validation
        : "valid",
    validationMessage: raw.validation_message ?? "",
    entranceType: entrance === "manual" ? "manual" : "qr_scan",
    timestamp: raw.timestamp ?? raw.created_at ?? new Date().toISOString(),
    notes: raw.notes ?? undefined,
  };
}

function mapSession(raw: Row): Row {
  const type = raw.type;
  const status = raw.status;
  return {
    id: raw.id,
    memberId: 0,
    memberName: "",
    title: raw.title ?? "",
    description: raw.description ?? undefined,
    type:
      type === "personal_training" || type === "appointment" || type === "event"
        ? type
        : "class",
    startTime: raw.starts_at ?? "",
    endTime: raw.ends_at ?? "",
    status:
      status === "cancelled"
        ? "cancelled"
        : status === "completed"
          ? "completed"
          : "confirmed",
    instructor: typeof raw.instructor === "string" ? raw.instructor : undefined,
    maxParticipants: raw.capacity ?? undefined,
    currentParticipants: typeof raw.booked_count === "number" ? raw.booked_count : 0,
    color: typeof raw.color === "string" ? raw.color : undefined,
    created_at: raw.created_at,
    updated_at: raw.updated_at,
  };
}

function mapAnnouncement(raw: Row): Row {
  const allowed = ["all", "new", "active", "expiring", "expired", "pending", "subscription", "hourly", "kids", "birthday"];
  const audiences = Array.isArray(raw.audiences)
    ? raw.audiences.filter((item): item is string => typeof item === "string" && allowed.includes(item))
    : [];
  const audience = typeof raw.audience === "string" ? raw.audience : "all";
  return {
    id: raw.id,
    title: raw.title ?? "",
    body: raw.body ?? "",
    audience: allowed.includes(audience) || audience === "members" || audience === "staff" ? audience : "all",
    kind: raw.kind === "welcome" ? "welcome" : null,
    audiences:
      audiences.length > 0
        ? audiences
        : audience === "staff"
          ? []
          : audience === "members" || !allowed.includes(audience)
            ? ["all"]
            : [audience],
    recipientCount: typeof raw.recipient_count === "number" ? raw.recipient_count : null,
    published: Boolean(raw.published ?? raw.is_active),
    publishedAt: typeof raw.published_at === "string" ? raw.published_at : null,
    expiresAt: typeof raw.expires_at === "string" ? raw.expires_at : null,
    author: typeof raw.author === "string" ? raw.author : null,
    created_at: typeof raw.created_at === "string" ? raw.created_at : new Date().toISOString(),
  };
}

function mapUser(raw: Row): Row {
  const slug = roleSlug(raw);
  return {
    id: raw.id,
    email: raw.email ?? "",
    fullName: typeof raw.name === "string" ? raw.name : null,
    role: slug && SLUG_TO_UI_ROLE[slug] ? SLUG_TO_UI_ROLE[slug] : "member",
    createdAt: raw.created_at ?? "",
    lastSignInAt: raw.last_sign_in_at ?? null,
    password: "",
  };
}

function adaptOne(pathname: string, raw: unknown): unknown {
  if (!isRow(raw)) return raw;
  if (isMemberRecordPath(pathname)) return mapMember(raw);
  if (pathname.startsWith("/payments")) return mapPayment(raw);
  if (pathname.startsWith("/membership-plans")) return mapPlan(raw);
  if (pathname.startsWith("/finance/debts")) return mapDebt(raw);
  if (pathname.startsWith("/entrance-logs")) return mapEntrance(raw);
  if (pathname.startsWith("/class-sessions")) return mapSession(raw);
  if (pathname === "/announcements" || pathname.startsWith("/announcements/")) {
    return mapAnnouncement(raw);
  }
  if (pathname.startsWith("/users")) return mapUser(raw);
  return raw;
}

/** Unwraps a Laravel payload into the array or object the screen expects. */
export function adaptIncoming(pathname: string, data: unknown): unknown {
  if (
    pathname.startsWith("/finance/debts") &&
    isRow(data) &&
    Array.isArray(data.invoices)
  ) {
    return data.invoices.map((row) => adaptOne(pathname, row));
  }
  if (Array.isArray(data)) return data.map((row) => adaptOne(pathname, row));
  return adaptOne(pathname, data);
}

export function adaptOutgoing(pathname: string, body: unknown, roleId?: number): unknown {
  if (!isRow(body)) return body;

  if (isMemberRecordPath(pathname)) {
    const payload: Row = {};
    if (typeof body.first_name === "string") payload.first_name = body.first_name.trim();
    if (typeof body.last_name === "string") payload.last_name = body.last_name.trim();
    if (
      payload.first_name === undefined &&
      payload.last_name === undefined &&
      typeof body.name === "string" &&
      body.name.trim()
    ) {
      const [first = "", ...rest] = body.name.trim().split(/\s+/);
      if (first) payload.first_name = first;
      const last = rest.join(" ").trim();
      if (last) payload.last_name = last;
    }
    if ("email" in body) {
      payload.email =
        typeof body.email === "string" && body.email.trim() ? body.email.trim() : null;
    }
    if ("phone" in body) {
      payload.phone =
        typeof body.phone === "string" && body.phone.trim() ? body.phone.trim() : null;
    }
    if ("homePhone" in body) {
      payload.home_phone =
        typeof body.homePhone === "string" && body.homePhone.trim() ? body.homePhone.trim() : null;
    }
    if ("territory" in body) {
      payload.address =
        typeof body.territory === "string" && body.territory.trim()
          ? body.territory.trim()
          : null;
    }
    if (body.card_lost === true) payload.card_status = "lost";
    else if (body.card_lost === false) payload.card_status = "active";
    if (typeof body.password === "string" && body.password !== "") {
      payload.password = body.password;
    }
    const joined = greekOrIsoDate(body.dateRegistered);
    if (joined) payload.joined_at = joined;
    if ("dateBirth" in body) {
      payload.birth_date = greekOrIsoDate(body.dateBirth) ?? null;
    }
    return payload;
  }

  if (pathname.startsWith("/payments")) {
    const method = typeof body.method === "string" ? body.method : "cash";
    const status = body.status;
    const paidAt = greekOrIsoDate(body.date);
    return {
      member_id: body.memberId,
      amount: body.amount,
      method: PAYMENT_METHOD_TO_API[method] ?? "cash",
      status:
        status === "pending" || status === "failed" || status === "completed"
          ? status
          : "completed",
      ...(paidAt ? { paid_at: paidAt } : {}),
      ...(typeof body.invoiceId === "number" ? { invoice_id: body.invoiceId } : {}),
    };
  }

  if (pathname.startsWith("/membership-plans")) {
    const fromDays =
      typeof body.durationDays === "number"
        ? body.durationDays
        : typeof body.duration_days === "number"
          ? body.duration_days
          : Number.parseInt(typeof body.duration === "string" ? body.duration : "", 10);
    return {
      name: body.name,
      category: body.category,
      duration_days: Number.isFinite(fromDays) && fromDays > 0 ? fromDays : 30,
      price: body.price,
      is_active: true,
    };
  }

  if (pathname === "/announcements" || pathname.startsWith("/announcements/")) {
    const audiences = Array.isArray(body.audiences) ? body.audiences : undefined;
    return {
      title: body.title,
      body: body.body,
      audiences,
      audience: Array.isArray(audiences) && typeof audiences[0] === "string" ? audiences[0] : "all",
      published: body.published ?? true,
      ...(typeof body.publishedAt === "string" || body.publishedAt === null
        ? { published_at: body.publishedAt }
        : {}),
      ...("expiresAt" in body ? { expires_at: body.expiresAt ?? null } : {}),
    };
  }

  if (pathname.startsWith("/users")) {
    const role = typeof body.role === "string" ? body.role : "trainer";
    const payload: Row = {
      email: body.email,
      name: typeof body.fullName === "string" ? body.fullName.trim() || null : null,
      role_id: roleId,
      _roleSlug: UI_ROLE_TO_SLUG[role] ?? role,
    };
    if (typeof body.password === "string" && body.password !== "") {
      payload.password = body.password;
    }
    if (typeof body.is_active === "boolean") {
      payload.is_active = body.is_active;
    }
    return payload;
  }

  return body;
}

export function roleSlugFromOutgoing(body: unknown): string | null {
  if (!isRow(body) || typeof body._roleSlug !== "string") return null;
  return body._roleSlug;
}

export function withoutRoleSlug(body: unknown): unknown {
  if (!isRow(body)) return body;
  const { _roleSlug: _ignored, ...rest } = body;
  return rest;
}
