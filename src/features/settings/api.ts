import { api } from "@/shared/api/httpClient";
import type { GroupedSettings, SettingValue, SettingsDraft } from "./types";

function asValue(value: unknown): SettingValue {
  if (typeof value === "boolean" || typeof value === "number") return value;
  if (typeof value === "string") return value;
  return "";
}

export function flattenSettings(grouped: GroupedSettings): SettingsDraft {
  const draft: SettingsDraft = {};
  Object.values(grouped).forEach((rows) => {
    (Array.isArray(rows) ? rows : []).forEach((row) => {
      if (row?.key) draft[row.key] = asValue(row.value);
    });
  });
  return draft;
}

export async function fetchSettings(): Promise<SettingsDraft> {
  const data = await api.get<GroupedSettings>("/settings");
  return flattenSettings(data ?? {});
}

export async function saveSettings(draft: SettingsDraft): Promise<SettingsDraft> {
  const data = await api.patch<GroupedSettings>("/settings", draft);
  return flattenSettings(data ?? {});
}

export function asString(draft: SettingsDraft, key: string): string {
  const value = draft[key];
  return value === undefined || value === null ? "" : String(value);
}

export function asNumber(draft: SettingsDraft, key: string, fallback = 0): number {
  const value = Number(draft[key]);
  return Number.isFinite(value) ? value : fallback;
}

export function asBool(draft: SettingsDraft, key: string, fallback = false): boolean {
  if (!(key in draft)) return fallback;
  const value = draft[key];
  return value === true || value === 1 || value === "1" || value === "true";
}
