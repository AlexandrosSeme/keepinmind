import type { Member } from "@/features/members";

/** Members 1001–1005 carry legacy barcode cards instead of QR codes. */
export const isBarcodeMember = (memberId: number): boolean =>
  memberId >= 1001 && memberId <= 1005;

/**
 * Value encoded in the member QR.
 * A USB wedge scanner types this through the laptop keyboard. Digits survive a
 * Greek layout; a JSON payload of names and punctuation does not, so the scan
 * never became a check-in and never reached «Είσοδοι live».
 */
export const buildMemberQrValue = (member: Pick<Member, "id">): string =>
  String(member.id);
