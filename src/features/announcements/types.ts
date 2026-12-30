export const ANNOUNCEMENT_AUDIENCES = [
  "all",
  "new",
  "active",
  "expiring",
  "expired",
  "pending",
  "subscription",
  "birthday",
] as const;

/** Older announcements may still target these plan groups. */
export const LEGACY_ANNOUNCEMENT_AUDIENCES = ["hourly", "kids"] as const;

export type AnnouncementAudience =
  | (typeof ANNOUNCEMENT_AUDIENCES)[number]
  | (typeof LEGACY_ANNOUNCEMENT_AUDIENCES)[number];

export interface Announcement {
  id: number;
  title: string;
  body: string;
  audience: AnnouncementAudience | "members" | "staff";
  kind?: "welcome" | null;
  audiences: AnnouncementAudience[];
  recipientCount?: number | null;
  published: boolean;
  publishedAt?: string | null;
  expiresAt?: string | null;
  author?: string | null;
  created_at: string;
}

export interface AnnouncementTemplate {
  id: number;
  name: string;
  title: string;
  body: string;
  audiences: AnnouncementAudience[];
}

export interface AnnouncementInput {
  title: string;
  body: string;
  audiences: AnnouncementAudience[];
  published: boolean;
  publishedAt?: string | null;
  expiresAt?: string | null;
}

export interface SendResult {
  success: boolean;
  message: string;
}
