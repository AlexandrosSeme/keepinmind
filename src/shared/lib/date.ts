import i18n from "@/shared/i18n";

/** Short month name (0-11) in the given language (defaults to the active one). */
export const monthShort = (monthIndex: number, lng?: string): string =>
  i18n.t(`monthsShort.${String(monthIndex) as "0"}`, { lng });

const pad2 = (n: number) => String(n).padStart(2, "0");

/** DD/MM/YYYY */
export function formatDate(date: Date): string {
  return `${pad2(date.getDate())}/${pad2(date.getMonth() + 1)}/${date.getFullYear()}`;
}

/** DD/MM/YYYY HH:mm — returns the input unchanged if it is not a valid date. */
export function formatDateTime(value: string): string {
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return value;
  return `${formatDate(date)} ${pad2(date.getHours())}:${pad2(date.getMinutes())}`;
}

/** Today as DD/MM/YYYY. */
export const todayGR = (): string => formatDate(new Date());

/** Today as `yyyy-mm-dd`. */
export function todayIso(today = new Date()): string {
  return `${today.getFullYear()}-${pad2(today.getMonth() + 1)}-${pad2(today.getDate())}`;
}

/** Adds calendar days to a Greek or ISO date. Empty when the input is not a real day. */
export function addDaysIso(value: string | undefined, days: number): string {
  const iso = toIsoDate(value);
  if (!iso) return "";
  const [year, month, day] = iso.split("-").map(Number);
  const date = new Date(year, month - 1, day);
  date.setDate(date.getDate() + days);
  return `${date.getFullYear()}-${pad2(date.getMonth() + 1)}-${pad2(date.getDate())}`;
}

/** Parses DD/MM/YYYY (also accepts `.` or `-` separators). */
export function parseGRDate(value: string): Date | null {
  const parts = value.trim().split(/[./-]/);
  if (parts.length !== 3) return null;
  const [dd, mm, yyyy] = parts.map(Number);
  if (!dd || !mm || !yyyy) return null;
  const d = new Date(yyyy, mm - 1, dd);
  return Number.isNaN(d.getTime()) ? null : d;
}

const startOfDay = (date: Date) => new Date(date.getFullYear(), date.getMonth(), date.getDate());

/** Whole years from a DD/MM/YYYY birth date. Missing or future dates return null. */
export function ageInYears(value: string | undefined, today = new Date()): number | null {
  const born = parseGRDate(value ?? "");
  if (!born) return null;
  const now = startOfDay(today);
  const birth = startOfDay(born);
  if (birth > now) return null;
  let age = now.getFullYear() - birth.getFullYear();
  const month = now.getMonth() - birth.getMonth();
  if (month < 0 || (month === 0 && now.getDate() < birth.getDate())) age -= 1;
  return age;
}

/** `yyyy-mm-dd` from a Greek or ISO date, or "" when it is not a real calendar day. */
export function toIsoDate(value: string | undefined): string {
  const trimmed = value?.trim() ?? "";
  const greek = trimmed.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
  const iso = greek
    ? `${greek[3]}-${greek[2]}-${greek[1]}`
    : /^\d{4}-\d{2}-\d{2}/.test(trimmed)
      ? trimmed.slice(0, 10)
      : "";
  if (!iso) return "";
  const [year, month, day] = iso.split("-").map(Number);
  const date = new Date(year, month - 1, day);
  if (
    date.getFullYear() !== year ||
    date.getMonth() !== month - 1 ||
    date.getDate() !== day
  ) {
    return "";
  }
  return iso;
}

/** `dd/MM/yyyy` from a Greek or ISO date. */
export function toGreekDate(value: string | undefined): string {
  const iso = toIsoDate(value);
  if (!iso) return "";
  const [year, month, day] = iso.split("-");
  return `${day}/${month}/${year}`;
}

export function formatClock(date: Date): string {
  return `${pad2(date.getHours())}:${pad2(date.getMinutes())}`;
}

/** Calendar days from today until a DD/MM/YYYY date. Negative when that day has passed. */
export function daysUntil(value: string | undefined, today = new Date()): number | null {
  const target = parseGRDate(value ?? "");
  if (!target) return null;
  const ms = startOfDay(target).getTime() - startOfDay(today).getTime();
  return Math.round(ms / 86_400_000);
}
