import { intlLocale } from "@/shared/i18n";
import { formatDate } from "@/shared/lib/date";

export const formatEuro = (value: number) =>
  new Intl.NumberFormat(intlLocale(), {
    style: "currency",
    currency: "EUR",
    maximumFractionDigits: 0,
  }).format(value);

export const formatNumber = (value: number) =>
  new Intl.NumberFormat(intlLocale(), { maximumFractionDigits: 1 }).format(value);

export const formatTime = (date: Date) =>
  date.toLocaleTimeString(intlLocale(), {
    hour: "2-digit",
    minute: "2-digit",
    hourCycle: "h23",
  });

export const weekdayShort = (date: Date) =>
  date.toLocaleDateString(intlLocale(), { weekday: "short" });

export const dayMonth = (date: Date) => formatDate(date).slice(0, 5);

export const longDate = (date: Date) => formatDate(date);

export const monthLabel = (month: number, year: number) =>
  new Date(year, month, 1).toLocaleDateString(intlLocale(), { month: "short" });
