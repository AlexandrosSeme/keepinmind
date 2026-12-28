import { todayIso } from "@/shared/lib/date";

const pad2 = (n: number) => String(n).padStart(2, "0");

export interface DateTimeParts {
  date: string;
  time: string;
}

export function nowLocalParts(now = new Date()): DateTimeParts {
  return {
    date: todayIso(now),
    time: `${pad2(now.getHours())}:${pad2(now.getMinutes())}`,
  };
}

export function splitDateTime(value?: string | null): DateTimeParts {
  if (!value) return { date: "", time: "" };
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return { date: "", time: "" };
  return {
    date: todayIso(date),
    time: `${pad2(date.getHours())}:${pad2(date.getMinutes())}`,
  };
}

export function toIsoDateTime(date: string, time: string): string | null {
  if (!date || !time) return null;
  const value = new Date(`${date}T${time}:00`);
  return Number.isNaN(value.getTime()) ? null : value.toISOString();
}

export function isScheduled(published: boolean, publishedAt?: string | null, now = Date.now()): boolean {
  if (!published || !publishedAt) return false;
  const start = Date.parse(publishedAt);
  return Number.isFinite(start) && start > now;
}
