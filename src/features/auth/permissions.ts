/**
 * Staff roles of the admin app. Members are not staff: they only use the
 * member portal (`/member`) with its own phone-based session.
 */
export const STAFF_ROLES = ["admin", "owner", "trainer", "accountant"] as const;
export type StaffRole = (typeof STAFF_ROLES)[number];

/** Roles that appear in Users and can be assigned. Accountant stays off this list. */
export const LISTED_STAFF_ROLES = ["admin", "owner", "trainer"] as const;

export type Permission =
  /** Payments, debts, revenue. */
  | "finance"
  /** Create, edit and price subscription packages. */
  | "packages.manage"
  /** Gym info, memberships, entry, portal, classes, notifications, finance defaults. */
  | "settings.business"
  /** Messaging providers, credentials, send rate (developer settings). */
  | "settings.dev"
  /** Create, edit and delete staff users (limited by `manageableRoles`). */
  | "staff.manage"
  /** First-party visit analytics. Admin only. */
  | "analytics.view"
  /** Reception QR poster and the staff shortcut into the member portal. */
  | "portal.view";

const ROLE_PERMISSIONS: Record<StaffRole, readonly Permission[]> = {
  admin: [
    "packages.manage",
    "settings.business",
    "settings.dev",
    "staff.manage",
    "analytics.view",
    "portal.view",
  ],
  owner: ["packages.manage", "staff.manage"],
  // Same staff-app pages as the owner/manager.
  trainer: ["packages.manage", "staff.manage"],
  // Desk pages plus finance. Settings stay with the admin.
  accountant: ["finance", "packages.manage", "staff.manage", "portal.view"],
};

/** Roles a user may create, edit, delete or assign. Owners cannot touch admins. */
const MANAGEABLE_ROLES: Record<StaffRole, readonly StaffRole[]> = {
  admin: LISTED_STAFF_ROLES,
  owner: ["owner", "trainer"],
  trainer: ["owner", "trainer"],
  accountant: ["owner", "trainer"],
};

export function isStaffRole(value: unknown): value is StaffRole {
  return (
    typeof value === "string" &&
    (STAFF_ROLES as readonly string[]).includes(value)
  );
}

export function isListedStaffRole(value: unknown): value is StaffRole {
  return (
    typeof value === "string" &&
    (LISTED_STAFF_ROLES as readonly string[]).includes(value)
  );
}

export function hasPermission(
  role: StaffRole | null | undefined,
  permission: Permission,
): boolean {
  return role ? ROLE_PERMISSIONS[role].includes(permission) : false;
}

export function hasAnyPermission(
  role: StaffRole | null | undefined,
  permissions: readonly Permission[],
): boolean {
  return permissions.some((p) => hasPermission(role, p));
}

export function manageableRoles(
  role: StaffRole | null | undefined,
): readonly StaffRole[] {
  return role ? MANAGEABLE_ROLES[role] : [];
}
