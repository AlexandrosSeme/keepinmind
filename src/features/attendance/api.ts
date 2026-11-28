import { createCollection } from "@/shared/api/collection";
import { LARAVEL_API_URL } from "@/shared/api/httpClient";
import { logger } from "@/shared/lib/logger";
import type { MemberStatus } from "@/features/members";
import { publishEntrance } from "./entranceBus";
import type { EntranceLog } from "./types";

const entranceLogs = createCollection<EntranceLog>("entrance_logs");

// In-memory fallback when the JSON API is unavailable.
let entranceLogsCache: EntranceLog[] = [];

function addToCache(log: Omit<EntranceLog, "id">): EntranceLog {
  // A small sequential id collides with a real entrance-log id, and the live
  // feed then drops the scan as a duplicate. Clock ids stay unique.
  const cached = { ...log, id: Date.now() };
  entranceLogsCache.unshift(cached);
  return cached;
}

export async function logEntrance(
  memberId: number,
  memberName: string,
  memberPhone: string,
  memberStatus: MemberStatus,
  validationStatus: EntranceLog["validationStatus"],
  validationMessage: string,
  entranceType: EntranceLog["entranceType"],
  notes?: string,
): Promise<EntranceLog | null> {
  const logData: Omit<EntranceLog, "id"> = {
    memberId,
    memberName,
    memberPhone,
    memberStatus,
    validationStatus,
    validationMessage,
    entranceType,
    timestamp: new Date().toISOString(),
    notes: notes || undefined,
  };

  logger.debug("[EntranceLog] Saving entrance log:", logData);
  // Laravel records the visit itself on POST /attendance/check-in. There is
  // no collection to POST a dummy log into.
  if (LARAVEL_API_URL) {
    const log = addToCache(logData);
    publishEntrance(log);
    return log;
  }
  const saved = await entranceLogs.create(logData);
  const log = saved ?? addToCache(logData);
  if (saved) entranceLogsCache.unshift(saved);
  publishEntrance(log);
  return log;
}

export async function getEntranceLogs(): Promise<EntranceLog[]> {
  try {
    const data = await entranceLogs.list({
      _sort: "created_at",
      _order: "desc",
      _limit: 1000,
    });
    if (data.length > 0) entranceLogsCache = data;
  } catch (err) {
    logger.error("[EntranceLog] Error fetching logs:", err);
  }
  return [...entranceLogsCache];
}

export async function getEntranceLogsByMember(
  memberId: number,
): Promise<EntranceLog[]> {
  try {
    const data = await entranceLogs.list({
      memberId,
      _sort: "created_at",
      _order: "desc",
      _limit: 100,
    });
    if (data.length > 0) return data;
  } catch (err) {
    logger.error("[EntranceLog] Error fetching by member:", err);
  }
  return entranceLogsCache.filter((log) => log.memberId === memberId);
}

function dayKey(date: Date): string {
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${date.getFullYear()}-${month}-${day}`;
}

/** Entrance logs with `from <= timestamp < to` (oldest first), for dashboards and trends. */
export function getEntranceLogsBetween(from: Date, to?: Date): Promise<EntranceLog[]> {
  const end = to ? new Date(to.getTime() - 1) : undefined;
  return entranceLogs.list({
    timestamp_gte: dayKey(from),
    timestamp_lte: end ? dayKey(end) : undefined,
    _sort: "created_at",
    _order: "asc",
  });
}