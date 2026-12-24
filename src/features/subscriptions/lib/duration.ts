import { addDaysIso, todayIso, toIsoDate } from "@/shared/lib/date";
import type { DurationUnit, Package } from "../types";

export const DURATION_UNITS: readonly DurationUnit[] = ["day", "week", "month", "year"];

/** Gym months are 30 days so a 2-month plan is exactly 60 days. */
export const UNIT_DAYS: Record<DurationUnit, number> = {
  day: 1,
  week: 7,
  month: 30,
  year: 365,
};

/** Matches the membership-plan API: 1 to 1095 days. */
export const MAX_DURATION_DAYS = 1095;

export function maxAmountForUnit(unit: DurationUnit): number {
  return Math.max(1, Math.floor(MAX_DURATION_DAYS / UNIT_DAYS[unit]));
}

export function daysFromUnit(amount: number, unit: DurationUnit): number {
  const count = Math.max(1, Math.round(amount) || 1);
  return Math.min(MAX_DURATION_DAYS, count * UNIT_DAYS[unit]);
}

/** Picks the largest unit that divides the day count cleanly. */
export function splitDuration(days: number): { amount: number; unit: DurationUnit } {
  const safe = Math.max(1, Math.round(days) || 1);
  if (safe % UNIT_DAYS.year === 0) return { amount: safe / UNIT_DAYS.year, unit: "year" };
  if (safe % UNIT_DAYS.month === 0) return { amount: safe / UNIT_DAYS.month, unit: "month" };
  if (safe % UNIT_DAYS.week === 0) return { amount: safe / UNIT_DAYS.week, unit: "week" };
  return { amount: safe, unit: "day" };
}

export function packageDurationDays(pkg: Pick<Package, "durationDays" | "duration">): number {
  if (pkg.durationDays > 0) return pkg.durationDays;
  const parsed = Number.parseInt(pkg.duration, 10);
  return Number.isFinite(parsed) && parsed > 0 ? parsed : 30;
}

/**
 * Inclusive window: a 60-day plan starting today lasts 60 calendar days,
 * so the end date is start + 59 days.
 */
export function membershipWindow(
  durationDays: number,
  start?: string,
): { start: string; end: string } {
  const from = toIsoDate(start) || todayIso();
  const days = Math.max(1, Math.round(durationDays) || 1);
  return { start: from, end: addDaysIso(from, days - 1) };
}

export type DurationFilter = "all" | "day" | "week" | "month" | "long";

export function matchesDurationFilter(days: number, filter: DurationFilter): boolean {
  if (filter === "all") return true;
  if (filter === "day") return days <= 1;
  if (filter === "week") return days > 1 && days <= 7;
  if (filter === "month") return days > 7 && days <= 31;
  return days > 31;
}
