import { createCollection } from "@/shared/api/collection";
import { logger } from "@/shared/lib/logger";
import type { Announcement } from "./types";

const announcements = createCollection<Announcement>("announcements");

export async function fetchAnnouncements(): Promise<Announcement[]> {
  try {
    const data = await announcements.list({
      _sort: "created_at",
      _order: "desc",
    });
    return data.filter((item) => item.published);
  } catch (err) {
    logger.warn("[Announcements] API unavailable:", err);
    return [];
  }
}

export function createAnnouncement(
  announcement: Omit<Announcement, "id" | "created_at">,
): Promise<Announcement | null> {
  return announcements.create({
    ...announcement,
    created_at: new Date().toISOString(),
  });
}