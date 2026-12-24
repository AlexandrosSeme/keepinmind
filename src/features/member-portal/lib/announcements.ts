import { intlLocale } from "@/shared/i18n";
import { formatDate } from "@/shared/lib/date";
import { announcementPlainText, type Announcement } from "@/features/announcements";

export function parseAnnouncementDate(value: string): Date | null {
  const date = new Date(value);
  return Number.isNaN(date.getTime()) ? null : date;
}

export function announcementDayKey(value: string): string {
  const date = parseAnnouncementDate(value);
  if (!date) return "unknown";
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}`;
}

export function announcementMonthLabel(value: string): string {
  const date = parseAnnouncementDate(value);
  if (!date) return "";
  return new Intl.DateTimeFormat(intlLocale(), {
    month: "long",
    year: "numeric",
  }).format(date);
}

export function announcementListDate(
  value: string,
  labels: { today: string; yesterday: string },
): string {
  const date = parseAnnouncementDate(value);
  if (!date) return "";
  const today = new Date();
  const startToday = new Date(today.getFullYear(), today.getMonth(), today.getDate());
  const startThat = new Date(date.getFullYear(), date.getMonth(), date.getDate());
  const diffDays = Math.round((startToday.getTime() - startThat.getTime()) / 86_400_000);
  if (diffDays === 0) return labels.today;
  if (diffDays === 1) return labels.yesterday;
  return formatDate(date);
}

export function announcementMatchesQuery(item: Announcement, query: string): boolean {
  const needle = query.trim().toLocaleLowerCase(intlLocale());
  if (!needle) return true;
  const haystack = `${item.title} ${announcementPlainText(item.body)}`.toLocaleLowerCase(
    intlLocale(),
  );
  return haystack.includes(needle);
}

export function groupAnnouncementsByMonth(items: Announcement[]): Array<{
  key: string;
  label: string;
  items: Announcement[];
}> {
  const groups: Array<{ key: string; label: string; items: Announcement[] }> = [];
  for (const item of items) {
    const key = announcementDayKey(item.created_at);
    const last = groups.at(-1);
    if (last?.key === key) {
      last.items.push(item);
      continue;
    }
    groups.push({
      key,
      label: announcementMonthLabel(item.created_at),
      items: [item],
    });
  }
  return groups;
}
