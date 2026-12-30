import { isSignupRequest, type Member } from "@/features/members/types";
import { parseGRDate } from "@/shared/lib/date";
import {
  ANNOUNCEMENT_AUDIENCES,
  LEGACY_ANNOUNCEMENT_AUDIENCES,
  type AnnouncementAudience,
} from "../types";

const KNOWN_AUDIENCES = [
  ...ANNOUNCEMENT_AUDIENCES,
  ...LEGACY_ANNOUNCEMENT_AUDIENCES,
] as const;

export function isAnnouncementAudience(value: unknown): value is AnnouncementAudience {
  return typeof value === "string" && (KNOWN_AUDIENCES as readonly string[]).includes(value);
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

function isLeapYear(year: number): boolean {
  return (year % 4 === 0 && year % 100 !== 0) || year % 400 === 0;
}

export function hasBirthdayOn(member: Member, on: Date): boolean {
  const born = parseGRDate(member.dateBirth ?? "");
  if (!born) return false;
  const month = born.getMonth();
  const day = born.getDate();
  if (month === 1 && day === 29 && !isLeapYear(on.getFullYear())) {
    return on.getMonth() === 1 && on.getDate() === 28;
  }
  return on.getMonth() === month && on.getDate() === day;
}

export function audienceDay(startDate?: string, fallback = new Date()): Date {
  if (startDate && /^\d{4}-\d{2}-\d{2}$/.test(startDate)) {
    const [year, month, day] = startDate.split("-").map(Number);
    return new Date(year, month - 1, day);
  }
  return fallback;
}

export function memberMatchesAudiences(
  member: Member,
  audiences: AnnouncementAudience[],
  on = new Date(),
): boolean {
  const selected = normalizeAudiences(audiences);
  if (selected.includes("all")) return true;
  return selected.some((audience) => {
    if (audience === "pending") return isSignupRequest(member);
    if (audience === "active") return member.status === "active" && !isSignupRequest(member);
    if (audience === "expiring") return member.status === "expiring_soon";
    if (audience === "expired") return member.status === "expired" && !isSignupRequest(member);
    if (audience === "new") return joinedWithinDays(member, NEW_MEMBER_DAYS);
    if (audience === "birthday") return hasBirthdayOn(member, on);
    if (audience === "subscription" || audience === "hourly" || audience === "kids") {
      return member.planCategory === audience;
    }
    return false;
  });
}

export function countAudience(
  members: Member[],
  audience: AnnouncementAudience,
  on = new Date(),
): number {
  return members.filter((member) => memberMatchesAudiences(member, [audience], on)).length;
}

export function countSelected(
  members: Member[],
  audiences: AnnouncementAudience[],
  on = new Date(),
): number {
  return members.filter((member) => memberMatchesAudiences(member, audiences, on)).length;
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
