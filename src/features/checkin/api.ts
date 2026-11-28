import { ApiError, getOrNull, LARAVEL_API_URL, laravelRequest } from "@/shared/api/httpClient";
import i18n from "@/shared/i18n";
import type { Member } from "@/features/members";
import { logEntrance } from "@/features/attendance";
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

/**
 * Persists the entrance. Laravel is the authority: a portal QR is only a
 * member id, so the local status must not skip POST /attendance/check-in.
 * Rejected attempts are still stored (the API writes the audit row, then 422).
 */
export async function recordEntrance(
  result: ValidationResult,
  entranceType: "qr_scan" | "manual",
): Promise<ValidationResult> {
  const { member } = result;
  if (!member) return result;

  let outcome = result;

  if (LARAVEL_API_URL && member.code) {
    try {
      await laravelRequest("POST", "/attendance/check-in", {
        code: member.code,
        method: entranceType === "qr_scan" ? "qr" : "manual",
      });
      if (!result.valid) {
        outcome = {
          ...result,
          valid: true,
          message: i18n.t("checkin:validation.active"),
          reason: undefined,
        };
      }
    } catch (error) {
      const message =
        error instanceof ApiError
          ? error.message
          : i18n.t("checkin:validation.validationError");
      outcome = {
        ...result,
        valid: false,
        message,
        reason: message,
      };
    }
  }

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
