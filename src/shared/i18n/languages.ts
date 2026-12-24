export const LANGUAGES = ["el", "en"] as const;
export type Language = (typeof LANGUAGES)[number];
