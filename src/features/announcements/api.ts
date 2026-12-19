import { api } from "@/shared/api/httpClient";
import { ApiError } from "@/shared/api/apiError";
import { normalizeAudiences } from "./lib/audiences";
import type {
  Announcement,
  AnnouncementInput,
  AnnouncementTemplate,
} from "./types";

export async function fetchAnnouncements(includeDrafts = false): Promise<Announcement[]> {
  const data = await api.get<Announcement[]>(
    includeDrafts ? "/announcements?include_inactive=1" : "/announcements",
  );
  return includeDrafts ? data : data.filter((item) => item.published);
}

export async function createAnnouncement(input: AnnouncementInput): Promise<Announcement> {
  return api.post<Announcement>("/announcements", input);
}

export async function updateAnnouncement(
  id: number,
  input: Partial<AnnouncementInput>,
): Promise<Announcement> {
  return api.patch<Announcement>(`/announcements/${id}`, input);
}

export async function deleteAnnouncement(id: number): Promise<void> {
  await api.delete(`/announcements/${id}`);
}

function mapTemplate(item: AnnouncementTemplate): AnnouncementTemplate {
  return {
    ...item,
    audiences: normalizeAudiences(item.audiences),
  };
}

export async function fetchAnnouncementTemplates(): Promise<AnnouncementTemplate[]> {
  const data = await api.get<AnnouncementTemplate[]>("/announcement-templates");
  return (Array.isArray(data) ? data : []).map(mapTemplate);
}

export async function createAnnouncementTemplate(
  input: Omit<AnnouncementTemplate, "id">,
): Promise<AnnouncementTemplate> {
  const created = await api.post<AnnouncementTemplate>("/announcement-templates", input);
  if (!created || typeof created.id !== "number") {
    throw new ApiError(500, "Invalid template response");
  }
  return mapTemplate(created);
}

export async function deleteAnnouncementTemplate(id: number): Promise<void> {
  await api.delete(`/announcement-templates/${id}`);
}
