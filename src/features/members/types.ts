export type MemberStatus = "active" | "expiring_soon" | "expired";

export type PortalDeviceStatus = "pending" | "approved" | "rejected";
export type PortalDeviceKind = "first" | "extra";

export interface PortalDevice {
  id: number;
  platform?: string | null;
  browser?: string | null;
  model?: string | null;
  label: string;
  status: PortalDeviceStatus;
  /** first = this membership has no other approved phone; extra = another phone already works. */
  kind?: PortalDeviceKind;
  deviceUuid?: string;
  shortId: string;
  usedByOthers?: boolean;
  otherMembers?: string[];
  lastUsedAt?: string | null;
}

export interface Member {
  id: number;
  /** Permanent member code used by the Laravel check-in endpoint. */
  code?: string;
  name: string;
  first_name?: string;
  last_name?: string;
  phone: string;
  /** Landline. Not used to sign in. */
  homePhone?: string;
  email?: string;
  status: MemberStatus;
  expiry: string;
  package: string;
  /** Live or latest membership, when the member has one. */
  membershipId?: number;
  planId?: number;
  /** Plan category of the current package, when the member has one. */
  planCategory?: "subscription" | "hourly" | "kids";
  /** DD/MM/YYYY, the day the member joined. */
  dateRegistered?: string;
  /** DD/MM/YYYY, the day the current package starts. */
  packageStart?: string;
  /** DD/MM/YYYY, end of the current package. */
  dateExpired?: string;
  /** DD/MM/YYYY. Shown in the members table. */
  dateBirth?: string;
  territory?: string;
  photo_url?: string;
  /** Compressed doctor-note pages stored for this member. */
  medicalDocumentPages?: number;
  card_lost?: boolean;
  /** Portal walk-in still waiting for reception to check and approve. */
  awaitingApproval?: boolean;
  /** True when the member has chosen a portal PIN. */
  hasPortalPin?: boolean;
  /** Phones signed into the portal. Present on the member card, not the list. */
  portalDevices?: PortalDevice[];
  /** True when this phone is waiting for reception to approve it. */
  awaitingDeviceApproval?: boolean;
  /** Kind of the phone currently waiting, when this session is blocked. */
  portalDeviceKind?: PortalDeviceKind;
  portalDeviceLabel?: string;
  /** Total check-ins, when the portal profile includes the count. */
  visitsCount?: number;
  notes?: string;
  /** Answers from the reception-QR registration. */
  onboarding?: {
    health?: Record<string, boolean | string | null>;
    consents?: Record<string, boolean | string | null>;
  };
}

/** Portal walk-in who still has no package. Staff assigns dates from the member card. */
export function isSignupRequest(member: Member): boolean {
  return (
    (member.notes ?? "").includes("Signed up from the portal") &&
    !member.package.trim() &&
    !member.membershipId
  );
}

/** Catalog package name, or the custom label when dates were saved without a plan. */
export function memberPackageName(member: Member, customLabel: string): string {
  if (member.package.trim()) return member.package;
  if (member.membershipId) return customLabel;
  return "";
}

export function pendingPortalDevices(member: Member): PortalDevice[] {
  return (member.portalDevices ?? []).filter((device) => device.status === "pending");
}

/** True when a later phone is waiting and another phone is already approved. */
export function hasPendingExtraPhone(member: Member): boolean {
  const devices = member.portalDevices ?? [];
  return (
    devices.some((device) => device.status === "approved") &&
    devices.some((device) => device.status === "pending")
  );
}

/** True when the membership has no approved phone yet and one is waiting. */
export function hasPendingFirstPhone(member: Member): boolean {
  const devices = member.portalDevices ?? [];
  return (
    !devices.some((device) => device.status === "approved") &&
    devices.some((device) => device.status === "pending")
  );
}

export type MemberInput = Omit<Member, "id"> & {
  /** Portal login password. Sent only when the field is filled in. */
  password?: string;
  /** Membership plan purchased after the member account is created. */
  plan_id?: number;
};

export const EMPTY_MEMBER_INPUT: MemberInput = {
  name: "",
  first_name: "",
  last_name: "",
  phone: "",
  email: "",
  password: "",
  status: "active",
  expiry: "",
  package: "",
};

/** Form values for an existing member. Subscription status is not edited here. */
export function memberToInput(member: Member): MemberInput {
  const parts = member.name.trim().split(/\s+/).filter(Boolean);
  return {
    name: member.name,
    first_name: member.first_name || parts[0] || "",
    last_name: member.last_name || parts.slice(1).join(" "),
    phone: member.phone,
    homePhone: member.homePhone ?? "",
    email: member.email ?? "",
    password: "",
    status: member.status,
    expiry: member.expiry,
    package: member.package,
    dateRegistered: member.dateRegistered ?? "",
    packageStart: member.packageStart ?? "",
    plan_id: member.planId,
    photo_url: member.photo_url,
  };
}
