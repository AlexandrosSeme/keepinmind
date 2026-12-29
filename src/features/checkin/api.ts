import { ApiError, getOrNull, LARAVEL_API_URL, laravelRequest } from "@/shared/api/httpClient";
import i18n from "@/shared/i18n";
import type { Member } from "@/features/members";
import { logEntrance } from "@/features/attendance";
import { extractRotatingToken } from "./lib/parseScan";
import type { ValidationResult } from "./types";

/** Looks up the member and decides whether they may enter. */
export async function validateMemberEntry(
  memberId: number,
): Promise<ValidationResult> {
  try {
    const member = await getOrNull<Member>(`/members/${memberId}`);

    if (!member) {
      return {
        valid: false,
        member: null,
        message: i18n.t("checkin:validation.invalidCode"),
        reason: i18n.t("checkin:validation.memberNotFound"),
      };
    }

    if (member.card_lost === true) {
      return {
        valid: false,
        member,
        message: i18n.t("checkin:validation.cardLost"),
        reason: i18n.t("checkin:validation.cardLostReason"),
      };
    }

    switch (member.status) {
      case "expired":
        return {
          valid: false,
          member,
          message: i18n.t("checkin:validation.expired"),
          reason: i18n.t("checkin:validation.expiredReason", {
            date: member.expiry,
          }),
        };
      case "expiring_soon":
        return {
          valid: true,
          member,
          message: i18n.t("checkin:validation.expiringSoon"),
          reason: i18n.t("checkin:validation.expiringSoonReason", {
            date: member.expiry,
          }),
        };
      case "active":
        return {
          valid: true,
          member,
          message: i18n.t("checkin:validation.active"),
        };
      default:
        return {
          valid: false,
          member,
          message: i18n.t("checkin:validation.invalidStatus"),
          reason: i18n.t("checkin:validation.invalidStatusReason"),
        };
    }
  } catch {
    return {
      valid: false,
      member: null,
      message: i18n.t("checkin:validation.validationError"),
      reason: i18n.t("checkin:validation.dbError"),
    };
  }
}

function explainCheckInError(apiMessage: string): Pick<ValidationResult, "message" | "reason"> {
  const text = apiMessage.toLowerCase();
  if (text.includes("expired")) {
    return {
      message: i18n.t("checkin:scan.expiredQr"),
      reason: i18n.t("checkin:scan.expiredQrReason"),
    };
  }
  if (text.includes("not an entry pass") || text.includes("failed verification")) {
    return {
      message: i18n.t("checkin:scan.staticQr"),
      reason: i18n.t("checkin:scan.staticQrReason"),
    };
  }
  if (text.includes("already checked in")) {
    return {
      message: i18n.t("checkin:scan.alreadyIn"),
      reason: apiMessage,
    };
  }
  if (text.includes("no valid membership")) {
    return {
      message: i18n.t("checkin:validation.expired"),
      reason: i18n.t("checkin:scan.noMembership"),
    };
  }
  return { message: apiMessage, reason: apiMessage };
}

/** Repeat scan while the member is still inside — the API keeps the first visit. */
function isRepeatedVisit(data?: { repeated?: boolean; checked_in_at?: string }): boolean {
  if (data?.repeated === true) return true;
  if (!data?.checked_in_at) return false;
  const age = Date.now() - new Date(data.checked_in_at).getTime();
  return Number.isFinite(age) && age > 20_000;
}

function isAlreadyInsideMessage(message: string): boolean {
  return message.toLowerCase().includes("already checked in");
}

/** Same door read can reach the page scanner and the global scanner together. */
const inflightScans = new Map<string, Promise<ValidationResult>>();
/** A reader can emit the same code again just after the first request finished. */
const recentScans = new Map<string, { at: number; result: Promise<ValidationResult> }>();

/**
 * Door scan. A live portal token (`MEL1.…`) checks the member in. Any other
 * code is still posted so the API writes the entrance row Lives reads.
 */
export async function scanEntryCode(raw: string): Promise<ValidationResult> {
  const token = extractRotatingToken(raw);
  const code = token ?? raw.trim();

  if (!LARAVEL_API_URL) {
    return {
      valid: false,
      member: null,
      message: i18n.t("checkin:validation.validationError"),
      reason: i18n.t("checkin:validation.dbError"),
    };
  }

  if (!code) {
    const message = i18n.t("checkin:scan.staticQr");
    const reason = i18n.t("checkin:scan.staticQrReason");
    await logEntrance(0, message, "", "expired", "invalid", message, "qr_scan", reason);
    return { valid: false, member: null, message, reason };
  }

  const pending = inflightScans.get(code);
  if (pending) return pending;

  const recent = recentScans.get(code);
  if (recent && Date.now() - recent.at < 2000) return recent.result;

  const run = postScanEntry(code).finally(() => {
    inflightScans.delete(code);
  });
  inflightScans.set(code, run);
  recentScans.set(code, { at: Date.now(), result: run });
  return run;
}

async function postScanEntry(code: string): Promise<ValidationResult> {
  try {
    const body = await laravelRequest<{
      data?: {
        member_id?: number;
        repeated?: boolean;
        checked_in_at?: string;
        member?: { id?: number; name?: string; phone?: string; code?: string };
      };
    }>("POST", "/attendance/check-in", { code, method: "qr" });

    const summary = body.data?.member;
    const memberId = summary?.id ?? body.data?.member_id;
    let loaded: Member | null = null;
    if (memberId) {
      try {
        loaded = await getOrNull<Member>(`/members/${memberId}`);
      } catch {
        loaded = null;
      }
    }
    const member: Member | null =
      loaded ??
      (memberId
        ? {
            id: memberId,
            code: summary?.code,
            name: summary?.name ?? "",
            phone: summary?.phone ?? "",
            status: "active",
            expiry: "",
            package: "",
          }
        : null);

    const message =
      member?.status === "expiring_soon"
        ? i18n.t("checkin:validation.expiringSoon")
        : i18n.t("checkin:validation.active");

    if (member && !isRepeatedVisit(body.data)) {
      await logEntrance(
        member.id,
        member.name,
        member.phone,
        member.status,
        member.status === "expiring_soon" ? "expiring_soon" : "valid",
        message,
        "qr_scan",
      );
    }

    return { valid: true, member, message };
  } catch (error) {
    const apiMessage =
      error instanceof ApiError
        ? error.message
        : i18n.t("checkin:validation.validationError");
    const explained = explainCheckInError(apiMessage);
    // A leftover "already inside" reject must not land on the live feed.
    if (!isAlreadyInsideMessage(apiMessage)) {
      await logEntrance(
        0,
        explained.message,
        "",
        "expired",
        "invalid",
        explained.message,
        "qr_scan",
        explained.reason,
      );
    }
    return { valid: false, member: null, ...explained };
  }
}

/**
 * Persists a manual entrance. The API is the authority: rejected attempts
 * are stored there (it writes the audit row, then returns 422).
 */
export async function recordEntrance(
  result: ValidationResult,
  entranceType: "qr_scan" | "manual",
): Promise<ValidationResult> {
  const { member } = result;
  if (!member) return result;

  let outcome = result;

  let repeated = false;

  if (LARAVEL_API_URL && member.code) {
    try {
      const body = await laravelRequest<{
        data?: { repeated?: boolean; checked_in_at?: string };
      }>("POST", "/attendance/check-in", {
        code: member.code,
        method: "manual",
      });
      repeated = isRepeatedVisit(body.data);
      if (!result.valid) {
        outcome = {
          ...result,
          valid: true,
          message: i18n.t("checkin:validation.active"),
          reason: undefined,
        };
      }
    } catch (error) {
      const apiMessage =
        error instanceof ApiError
          ? error.message
          : i18n.t("checkin:validation.validationError");
      const explained = explainCheckInError(apiMessage);
      outcome = {
        ...result,
        valid: false,
        ...explained,
      };
      if (isAlreadyInsideMessage(apiMessage)) {
        return outcome;
      }
    }
  }

  if (repeated) return outcome;

  const validationStatus = !outcome.valid
    ? "invalid"
    : member.status === "expiring_soon"
      ? "expiring_soon"
      : "valid";

  await logEntrance(
    member.id,
    member.name,
    member.phone,
    member.status,
    validationStatus,
    outcome.message,
    entranceType,
    outcome.reason,
  );

  return outcome;
}
