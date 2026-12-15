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

function toIsoDate(value: string | undefined): string | null {
  if (!value) return null;
  const trimmed = value.trim();
  const greek = trimmed.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
  if (greek) return `${greek[3]}-${greek[2]}-${greek[1]}`;
  if (/^\d{4}-\d{2}-\d{2}$/.test(trimmed)) return trimmed;
  return null;
}

/**
 * Package and end date are a membership, not columns on the member.
 * A custom end date is applied after the plan's own duration is set.
 */
export async function assignMembership(
  memberId: number,
  planId: number,
  endsAt?: string,
): Promise<void> {
  try {
    const created = await api.post<{ id?: number }>("/memberships", {
      member_id: memberId,
      plan_id: planId,
    });
    const ends = toIsoDate(endsAt);
    if (created?.id && ends) {
      await api.patch(`/memberships/${created.id}/adjust`, { ends_at: ends });
    }
  } catch (error) {
    logger.error("[API] Error assigning membership:", error);
  }
}

export const updateMember = (
  id: number,
  updates: Partial<MemberInput>,
): Promise<Member | null> => members.update(id, withoutUndefined(updates));

export const deleteMember = (id: number): Promise<boolean> =>
  members.remove(id);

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
