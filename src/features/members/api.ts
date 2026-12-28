import { ApiError, LARAVEL_API_URL, LARAVEL_TOKEN_KEY, api } from "@/shared/api/httpClient";
import { createCollection } from "@/shared/api/collection";
import { logger } from "@/shared/lib/logger";
import { withoutUndefined } from "@/shared/lib/object";
import type { Member, MemberInput } from "./types";

const members = createCollection<Member, MemberInput>("members");

export const fetchMembers = (): Promise<Member[]> =>
  members.list({ _sort: "id", _order: "asc" });

export async function fetchMemberById(id: number): Promise<Member | null> {
  try {
    return await members.get(id);
  } catch (error) {
    logger.error("[API] Error fetching member:", error);
    return null;
  }
}

export const createMember = (member: MemberInput): Promise<Member | null> =>
  members.create(withoutUndefined(member));

export function toDateInput(value: string | undefined): string {
  return toIsoDate(value) ?? "";
}

function toIsoDate(value: string | undefined): string | null {
  if (!value) return null;
  const trimmed = value.trim();
  const greek = trimmed.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
  if (greek) return `${greek[3]}-${greek[2]}-${greek[1]}`;
  if (/^\d{4}-\d{2}-\d{2}$/.test(trimmed)) return trimmed;
  return null;
}

/**
 * Package and dates are a membership, not columns on the member.
 * Start may be in the past so staff can record packages that already began.
 */
export async function assignMembership(
  memberId: number,
  planId: number | undefined,
  startsAt?: string,
  endsAt?: string,
): Promise<void> {
  const starts = toIsoDate(startsAt);
  const ends = toIsoDate(endsAt);
  const created = await api.post<{ id?: number; ends_at?: string }>("/memberships", {
    member_id: memberId,
    ...(planId ? { plan_id: planId } : {}),
    ...(starts ? { starts_at: starts } : {}),
    ...(ends ? { ends_at: ends } : {}),
  });
  const createdEnd = toIsoDate(created?.ends_at);
  if (created?.id && ends && ends !== createdEnd) {
    await api.put(`/memberships/${created.id}/adjust`, { ends_at: ends });
  }
}

export async function adjustMembershipEnd(
  membershipId: number,
  endsAt: string,
): Promise<void> {
  const ends = toIsoDate(endsAt);
  if (!ends) return;
  await api.put(`/memberships/${membershipId}/adjust`, { ends_at: ends });
}

function membershipIsLive(status: Member["status"] | undefined): boolean {
  return status === "active" || status === "expiring_soon";
}

/**
 * Writes a package with start and end dates.
 * A different package, or a new start date, replaces the live membership.
 * The same package only moves the end date.
 */
export async function applyMemberAccess(
  member: Pick<Member, "id" | "membershipId" | "expiry" | "planId" | "packageStart"> & {
    status?: Member["status"];
  },
  values: { plan_id?: number; expiry?: string; packageStart?: string },
): Promise<void> {
  const expiry = values.expiry?.trim() ?? "";
  const start = values.packageStart?.trim() ?? "";
  const nextPlan = values.plan_id;
  const hasLive = Boolean(member.membershipId) && membershipIsLive(member.status);
  const planChanged = (nextPlan ?? null) !== (member.planId ?? null);
  const startChanged = Boolean(toIsoDate(start) && toIsoDate(start) !== toIsoDate(member.packageStart));
  const expiryChanged = Boolean(toIsoDate(expiry) && toIsoDate(expiry) !== toIsoDate(member.expiry));

  if (!planChanged && !startChanged && !expiryChanged) return;

  // An expired package can keep its start and only move the end date.
  if (!hasLive && member.membershipId && !planChanged && !startChanged && expiryChanged) {
    const next = toIsoDate(expiry);
    if (next) await adjustMembershipEnd(member.membershipId, next);
    return;
  }

  if (!hasLive || planChanged || startChanged) {
    if (!nextPlan) {
      if (!start && !expiry) return;
      if (!toIsoDate(start) || !toIsoDate(expiry)) throw new Error("needDates");
    }
    if (hasLive && member.membershipId && (planChanged || startChanged)) {
      await api.post(`/memberships/${member.membershipId}/cancel`, {
        reason: "Package changed by staff",
      });
    }
    await assignMembership(member.id, nextPlan, start || undefined, expiry || undefined);
    return;
  }

  const next = toIsoDate(expiry);
  const current = toIsoDate(member.expiry);
  if (member.membershipId && next && next !== current) {
    await adjustMembershipEnd(member.membershipId, next);
  }
}

export const updateMember = (
  id: number,
  updates: Partial<MemberInput>,
): Promise<Member | null> => members.update(id, withoutUndefined(updates));

export const deleteMember = (id: number): Promise<boolean> =>
  members.remove(id);

export async function approveMemberPortalDevice(
  memberId: number,
  deviceId: number,
): Promise<Member | null> {
  try {
    const payload = await api.post<Member>(`/members/${memberId}/portal-devices/${deviceId}/approve`, {});
    return payload?.id ? payload : null;
  } catch (error) {
    logger.error("[API] Error approving portal device:", error);
    return null;
  }
}

export async function rejectMemberPortalDevice(
  memberId: number,
  deviceId: number,
): Promise<Member | null> {
  try {
    const payload = await api.post<Member>(`/members/${memberId}/portal-devices/${deviceId}/reject`, {});
    return payload?.id ? payload : null;
  } catch (error) {
    logger.error("[API] Error rejecting portal device:", error);
    return null;
  }
}

export interface PendingPortalDevice {
  id: number;
  memberId: number;
  memberName: string;
  phone: string;
  label: string;
  shortId: string;
  kind: "first" | "extra";
}

export async function fetchPendingPortalDevices(): Promise<PendingPortalDevice[]> {
  try {
    const rows = await api.get<
      Array<{
        id: number;
        member_id: number;
        member_name: string;
        phone?: string | null;
        label: string;
        short_id: string;
        kind?: string;
      }>
    >("/portal-devices/pending");
    return (Array.isArray(rows) ? rows : []).map((row) => ({
      id: row.id,
      memberId: row.member_id,
      memberName: row.member_name,
      phone: row.phone ?? "",
      label: row.label,
      shortId: row.short_id,
      kind: row.kind === "extra" ? "extra" : "first",
    }));
  } catch (error) {
    logger.error("[API] Error loading pending portal devices:", error);
    return [];
  }
}

export async function resetMemberPortalPin(id: number): Promise<Member | null> {
  try {
    const payload = await api.post<Member>(`/members/${id}/portal-pin/reset`, {});
    return payload?.id ? payload : null;
  } catch (error) {
    logger.error("[API] Error resetting portal PIN:", error);
    return null;
  }
}

export interface MemberImportError {
  row: number;
  code: string;
}

export interface MemberImportResult {
  created: number;
  skipped: number;
  errors: MemberImportError[];
}

/** Uploads the reception spreadsheet. Phones already on the list are skipped. */
export async function importMembers(file: File): Promise<MemberImportResult> {
  if (!LARAVEL_API_URL) {
    throw new ApiError(0, "VITE_LARAVEL_API_URL is not set in .env");
  }
  const token = localStorage.getItem(LARAVEL_TOKEN_KEY);
  const body = new FormData();
  body.append("file", file);
  const response = await fetch(`${LARAVEL_API_URL}/members/import`, {
    method: "POST",
    headers: {
      Accept: "application/json",
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
    body,
  });
  const payload = (await response.json().catch(() => null)) as {
    data?: MemberImportResult;
    message?: string;
  } | null;
  if (!response.ok || !payload?.data) {
    throw new ApiError(response.status, payload?.message ?? "Import failed");
  }
  return payload.data;
}
