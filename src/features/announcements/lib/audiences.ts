import { isSignupRequest, type Member } from "@/features/members/types";
import {
  ANNOUNCEMENT_AUDIENCES,
  type AnnouncementAudience,
} from "../types";

export function isAnnouncementAudience(value: unknown): value is AnnouncementAudience {
  return typeof value === "string" && (ANNOUNCEMENT_AUDIENCES as readonly string[]).includes(value);
}

export function normalizeAudiences(value: unknown, legacy?: unknown): AnnouncementAudience[] {
  const raw = Array.isArray(value) ? value.filter(isAnnouncementAudience) : [];
  if (raw.includes("all") || raw.length === 0) {
    if (raw.length > 0) return ["all"];
    if (legacy === "members" || legacy === "all" || legacy == null) return ["all"];
    if (isAnnouncementAudience(legacy)) return [legacy];
    return ["all"];
  }
  return [...new Set(raw)];
}

export const NEW_MEMBER_DAYS = 30;

function joinedWithinDays(member: Member, days: number): boolean {
  const raw = member.dateRegistered;
  if (!raw) return false;
  const match = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(raw);
  if (!match) return false;
  const joined = new Date(Number(match[3]), Number(match[2]) - 1, Number(match[1]));
  const start = new Date();
  start.setHours(0, 0, 0, 0);
  start.setDate(start.getDate() - days);
  return joined >= start;
}

export function memberMatchesAudiences(member: Member, audiences: AnnouncementAudience[]): boolean {
  const selected = normalizeAudiences(audiences);
  if (selected.includes("all")) return true;
  return selected.some((audience) => {
    if (audience === "pending") return isSignupRequest(member);
    if (audience === "active") return member.status === "active" && !isSignupRequest(member);
    if (audience === "expiring") return member.status === "expiring_soon";
    if (audience === "expired") return member.status === "expired" && !isSignupRequest(member);
    if (audience === "new") return joinedWithinDays(member, NEW_MEMBER_DAYS);
    if (audience === "subscription" || audience === "hourly" || audience === "kids") {
      return member.planCategory === audience;
    }
    return false;
  });
}

export function countAudience(members: Member[], audience: AnnouncementAudience): number {
  return members.filter((member) => memberMatchesAudiences(member, [audience])).length;
}

export function countSelected(members: Member[], audiences: AnnouncementAudience[]): number {
  return members.filter((member) => memberMatchesAudiences(member, audiences)).length;
}

export function toggleAudience(
  current: AnnouncementAudience[],
  audience: AnnouncementAudience,
): AnnouncementAudience[] {
  if (audience === "all") return ["all"];
  const withoutAll = current.filter((item) => item !== "all");
  const next = withoutAll.includes(audience)
    ? withoutAll.filter((item) => item !== audience)
    : [...withoutAll, audience];
  return next.length > 0 ? next : ["all"];
}
