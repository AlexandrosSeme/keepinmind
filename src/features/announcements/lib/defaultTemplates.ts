import type { AnnouncementAudience } from "../types";

export const DEFAULT_ANNOUNCEMENT_TEMPLATES = [
  {
    key: "birthday",
    icon: "cake",
    audiences: ["birthday"] as AnnouncementAudience[],
  },
  {
    key: "welcome",
    icon: "welcome",
    audiences: ["new"] as AnnouncementAudience[],
  },
  {
    key: "christmas",
    icon: "christmas",
    audiences: ["all"] as AnnouncementAudience[],
  },
] as const;

export type DefaultAnnouncementTemplateKey =
  (typeof DEFAULT_ANNOUNCEMENT_TEMPLATES)[number]["key"];
