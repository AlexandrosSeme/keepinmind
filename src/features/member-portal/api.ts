import { visitHeaders } from "@/shared/analytics/session";
import { ApiError, LARAVEL_API_URL } from "@/shared/api/httpClient";
import i18n from "@/shared/i18n";
import { NATIONAL_LENGTH, nationalPhone } from "@/shared/lib/phone";
import type { Member, MemberStatus } from "@/features/members";
import type { Announcement } from "@/features/announcements";
import type { Booking, ClassSession } from "@/features/bookings";
import type { Debt } from "@/features/debts";

const SESSION_KEY = "melos_member_session";
const PORTAL_TOKEN_KEY = "melos_portal_token";
const MEMBER_CACHE_KEY = "melos_member_profile";
const DEVICE_KEY = "melos_portal_device_id";

export function portalDeviceId(): string {
  const existing = localStorage.getItem(DEVICE_KEY);
  if (existing && existing.length <= 64) return existing;
  const created = crypto.randomUUID();
  localStorage.setItem(DEVICE_KEY, created);
  return created;
}

interface NavigatorUAData {
  getHighEntropyValues?: (hints: string[]) => Promise<{ model?: string; platform?: string }>;
}

export async function portalDeviceHints(): Promise<{
  device_id: string;
  device_model?: string;
  device_platform?: string;
  screen_width: number;
  screen_height: number;
  screen_dpr: number;
}> {
  let model = "";
  let platform = "";
  const uaData = (navigator as Navigator & { userAgentData?: NavigatorUAData }).userAgentData;
  if (uaData?.getHighEntropyValues) {
    try {
      const hints = await uaData.getHighEntropyValues(["model", "platform"]);
      model = hints.model?.trim() ?? "";
      platform = hints.platform?.trim() ?? "";
    } catch {
      // Client Hints are optional; the server still reads the user agent.
    }
  }

  return {
    device_id: portalDeviceId(),
    device_model: model || undefined,
    device_platform: platform || undefined,
    screen_width: Math.round(window.screen.width),
    screen_height: Math.round(window.screen.height),
    screen_dpr: window.devicePixelRatio || 1,
  };
}

export function isPortalPin(value: string): boolean {
  return /^\d{4}$/.test(value);
}

export interface MemberSession {
  memberId: number;
  name: string;
  phone: string;
  loggedInAt: string;
}

export function loadPortalToken(): string | null {
  return localStorage.getItem(PORTAL_TOKEN_KEY);
}

export function loadMemberSession(): MemberSession | null {
  if (!loadPortalToken()) return null;
  try {
    const raw = localStorage.getItem(SESSION_KEY);
    if (!raw) return null;
    return JSON.parse(raw) as MemberSession;
  } catch {
    return null;
  }
}

export function saveMemberSession(session: MemberSession): void {
  localStorage.setItem(SESSION_KEY, JSON.stringify(session));
}

export function clearMemberSession(): void {
  localStorage.removeItem(SESSION_KEY);
  localStorage.removeItem(PORTAL_TOKEN_KEY);
  localStorage.removeItem(MEMBER_CACHE_KEY);
}

export function loadCachedMember(): Member | null {
  try {
    const raw = localStorage.getItem(MEMBER_CACHE_KEY);
    if (!raw) return null;
    const member = JSON.parse(raw) as Member;
    return member?.id ? member : null;
  } catch {
    return null;
  }
}

export function saveCachedMember(member: Member): void {
  localStorage.setItem(MEMBER_CACHE_KEY, JSON.stringify(member));
}

export function memberFromSession(session: MemberSession): Member {
  return {
    id: session.memberId,
    name: session.name,
    phone: session.phone,
    status: "expired",
    expiry: "",
    package: "",
  };
}

function savePortalToken(token: string): void {
  localStorage.setItem(PORTAL_TOKEN_KEY, token);
}

interface PortalMembership {
  plan?: string;
  ends_at?: string;
}

interface PortalMemberPayload {
  id?: number;
  code?: string;
  name?: string;
  first_name?: string;
  last_name?: string;
  phone?: string;
  email?: string;
  card_status?: string;
  subscription_status?: string | null;
  awaiting_approval?: boolean;
  visits_count?: number;
  membership?: PortalMembership | null;
}

interface PortalDevicePayload {
  status?: string;
  kind?: string;
  label?: string;
  model?: string | null;
  platform?: string | null;
  browser?: string | null;
  short_id?: string;
}

function isoToGR(value: unknown): string {
  if (typeof value !== "string") return "";
  const match = value.match(/^(\d{4})-(\d{2})-(\d{2})/);
  return match ? `${match[3]}/${match[2]}/${match[1]}` : "";
}

function membershipStatus(endsAt: string, windowDays = 14): MemberStatus {
  if (!endsAt) return "expired";
  const end = new Date(`${endsAt}T00:00:00`);
  const today = new Date();
  today.setHours(0, 0, 0, 0);
  const days = Math.round((end.getTime() - today.getTime()) / 86_400_000);
  if (days < 0) return "expired";
  if (windowDays > 0 && days <= windowDays) return "expiring_soon";
  return "active";
}

function portalStatus(raw: PortalMemberPayload): MemberStatus {
  if (
    raw.subscription_status === "active" ||
    raw.subscription_status === "expiring_soon" ||
    raw.subscription_status === "expired"
  ) {
    return raw.subscription_status;
  }
  return membershipStatus(raw.membership?.ends_at ?? "");
}

function readPortalAuth(payload: {
  data?: {
    token?: string;
    member?: PortalMemberPayload & { data?: PortalMemberPayload };
    device?: PortalDevicePayload | null;
  };
  token?: string;
  member?: PortalMemberPayload;
}): { token: string | null; member: PortalMemberPayload | null; device: PortalDevicePayload | null } {
  const data = payload.data ?? payload;
  const raw = data.member as (PortalMemberPayload & { data?: PortalMemberPayload }) | undefined;
  const member = raw?.id ? raw : raw?.data?.id ? raw.data : raw ?? null;
  const device = "device" in data ? data.device ?? null : null;
  return { token: data.token ?? payload.token ?? null, member, device };
}

function portalMemberToMember(raw: PortalMemberPayload, fallbackPhone = ""): Member {
  const endsAt = raw.membership?.ends_at ?? "";
  return {
    id: Number(raw.id),
    code: raw.code,
    name: raw.name ?? "",
    first_name: raw.first_name,
    last_name: raw.last_name,
    phone: raw.phone || fallbackPhone,
    email: raw.email,
    status: portalStatus(raw),
    expiry: isoToGR(endsAt),
    package: raw.membership?.plan ?? "",
    card_lost: raw.card_status === "lost",
    awaitingApproval: Boolean(raw.awaiting_approval) || !raw.membership,
    visitsCount: typeof raw.visits_count === "number" ? raw.visits_count : undefined,
  };
}

function withDeviceState(member: Member, device: PortalDevicePayload | null | undefined): Member {
  return {
    ...member,
    awaitingDeviceApproval: device?.status === "pending",
    portalDeviceKind: device?.kind === "extra" || device?.kind === "first" ? device.kind : undefined,
    portalDeviceLabel: device?.label,
  };
}

async function portalCall<T>(
  path: string,
  options: { method?: string; body?: unknown; token?: string | null } = {},
): Promise<T> {
  if (!LARAVEL_API_URL) {
    throw new ApiError(0, "VITE_LARAVEL_API_URL is not set in .env");
  }
  const headers: Record<string, string> = { Accept: "application/json", ...visitHeaders() };
  if (options.body !== undefined) headers["Content-Type"] = "application/json";
  if (options.token) headers.Authorization = `Bearer ${options.token}`;

  const response = await fetch(`${LARAVEL_API_URL}${path}`, {
    method: options.method ?? "GET",
    headers,
    body: options.body === undefined ? undefined : JSON.stringify(options.body),
  });
  const payload = (await response.json().catch(() => null)) as
    | (T & { message?: string; errors?: Record<string, string[]>; code?: string })
    | null;
  if (!response.ok) {
    throw new ApiError(
      response.status,
      payload?.message ?? `${options.method ?? "GET"} ${path} failed (${response.status})`,
      payload?.errors ?? null,
      payload?.code ?? null,
    );
  }
  return payload as T;
}

export interface EntryQr {
  token: string;
  expiresAt: number;
  ttlSeconds: number;
}

/** Live door QR for the signed-in member. A photo of it stops working when it expires. */
export async function fetchEntryQr(): Promise<EntryQr> {
  const token = loadPortalToken();
  if (!token) throw new ApiError(401, "Not signed in");
  const payload = await portalCall<{
    data?: { token?: string; expires_at?: string; ttl_seconds?: number };
  }>("/portal/qr-token", { token });
  const data = payload.data;
  if (!data?.token || !data.expires_at) {
    throw new ApiError(502, "QR token missing");
  }
  return {
    token: data.token,
    expiresAt: Date.parse(data.expires_at),
    ttlSeconds: data.ttl_seconds ?? 120,
  };
}

export async function fetchPortalProfile(): Promise<Member | null> {
  const token = loadPortalToken();
  if (!token) return null;
  try {
    const payload = await portalCall<{
      data?: {
        member?: PortalMemberPayload;
        device?: PortalDevicePayload | null;
        visits_count?: number;
      };
    }>("/portal/me", { token });
    const member = payload.data?.member;
    if (!member?.id) return null;
    const mapped = withDeviceState(
      portalMemberToMember({
        ...member,
        visits_count: payload.data?.visits_count ?? member.visits_count,
      }),
      payload.data?.device,
    );
    saveCachedMember(mapped);
    return mapped;
  } catch (error) {
    if (error instanceof ApiError && (error.status === 401 || error.status === 403)) {
      throw error;
    }
    return null;
  }
}

async function portalGet<T>(path: string): Promise<T> {
  const token = loadPortalToken();
  if (!token) throw new ApiError(401, "Not signed in");
  return portalCall<T>(path, { token });
}

export interface PortalGymContact {
  name: string;
  address: string;
  phone: string;
  email: string;
}

export interface PortalAuthConfig {
  phoneOtp: boolean;
  smsAvailable: boolean;
}

export async function fetchPortalAuthConfig(): Promise<PortalAuthConfig> {
  try {
    const payload = await portalCall<{
      data?: { phone_otp?: boolean; sms_available?: boolean };
    }>("/portal/config");
    return {
      phoneOtp: Boolean(payload.data?.phone_otp),
      smsAvailable: Boolean(payload.data?.sms_available),
    };
  } catch {
    return { phoneOtp: false, smsAvailable: false };
  }
}

export async function requestMemberOtp(
  phoneInput: string,
): Promise<{ error: string | null; retryAfter: number | null }> {
  const phone = nationalPhone(phoneInput);
  if (phone.length !== NATIONAL_LENGTH) {
    return { error: i18n.t("memberPortal:errors.invalidPhone"), retryAfter: null };
  }

  try {
    await portalCall("/portal/otp/request", {
      method: "POST",
      body: { phone: phoneInput.trim() },
    });
    return { error: null, retryAfter: null };
  } catch (error) {
    if (error instanceof ApiError) {
      if (error.code === "portal_otp_throttled") {
        return {
          error: i18n.t("memberPortal:errors.otpThrottled"),
          retryAfter: null,
        };
      }
      if (error.code === "portal_sms_unavailable") {
        return { error: i18n.t("memberPortal:errors.smsUnavailable"), retryAfter: null };
      }
      if (error.code === "portal_phone_unknown") {
        return { error: i18n.t("memberPortal:errors.notFound"), retryAfter: null };
      }
      return { error: error.message || i18n.t("memberPortal:errors.loginFailed"), retryAfter: null };
    }
    return { error: i18n.t("memberPortal:errors.loginError"), retryAfter: null };
  }
}

export async function loginMemberByOtp(
  phoneInput: string,
  code: string,
): Promise<MemberLoginResult> {
  const phone = nationalPhone(phoneInput);
  if (phone.length !== NATIONAL_LENGTH) {
    return {
      member: null,
      error: i18n.t("memberPortal:errors.invalidPhone"),
      notFound: false,
      needsPinSetup: false,
    };
  }
  if (!/^\d{6}$/.test(code)) {
    return {
      member: null,
      error: i18n.t("memberPortal:errors.otpInvalid"),
      notFound: false,
      needsPinSetup: false,
    };
  }

  try {
    const payload = await portalCall<{
      data?: { token?: string; member?: PortalMemberPayload };
    }>("/portal/otp/verify", {
      method: "POST",
      body: { phone: phoneInput.trim(), code, ...(await portalDeviceHints()) },
    });
    return persistPortalLogin(payload, phone);
  } catch (error) {
    if (error instanceof ApiError && error.code === "portal_otp_invalid") {
      return {
        member: null,
        error: i18n.t("memberPortal:errors.otpInvalid"),
        notFound: false,
        needsPinSetup: false,
      };
    }
    return portalLoginError(error);
  }
}

export async function fetchPortalGymContact(): Promise<PortalGymContact | null> {
  try {
    const payload = await portalCall<{
      data?: { gym?: Partial<PortalGymContact> };
    }>("/portal/config");
    const gym = payload.data?.gym;
    if (!gym) return null;
    return {
      name: gym.name ?? "",
      address: gym.address ?? "",
      phone: gym.phone ?? "",
      email: gym.email ?? "",
    };
  } catch {
    return null;
  }
}

export type PortalVisitMethod = "qr" | "card" | "manual" | "self_scan";

export interface PortalVisit {
  id: number;
  checkedInAt: string;
  checkedOutAt: string | null;
  method: PortalVisitMethod;
}

function visitMethod(value: unknown): PortalVisitMethod {
  if (value === "card" || value === "manual" || value === "self_scan" || value === "qr") {
    return value;
  }
  return "qr";
}

/** The signed-in member's check-ins, newest first. */
export async function fetchPortalVisits(): Promise<PortalVisit[]> {
  const payload = await portalGet<{
    data?: Array<{
      id?: number;
      checked_in_at?: string;
      checked_out_at?: string | null;
      method?: string;
    }>;
  }>("/portal/visits");
  return (payload.data ?? [])
    .filter((item) => item.id && item.checked_in_at)
    .map((item) => ({
      id: Number(item.id),
      checkedInAt: item.checked_in_at as string,
      checkedOutAt: item.checked_out_at ?? null,
      method: visitMethod(item.method),
    }));
}

export interface PortalVisitMonth {
  month: string;
  count: number;
}

export interface PortalVisitStats {
  months: PortalVisitMonth[];
  thisMonth: number;
  total: number;
}

/** Monthly check-in totals for the signed-in member. */
export async function fetchPortalVisitStats(): Promise<PortalVisitStats> {
  const payload = await portalGet<{
    data?: {
      months?: Array<{ month?: string; count?: number }>;
      this_month?: number;
      total?: number;
    };
  }>("/portal/visits/stats");
  return {
    months: (payload.data?.months ?? [])
      .filter((item) => item.month)
      .map((item) => ({
        month: item.month as string,
        count: Number(item.count ?? 0),
      })),
    thisMonth: Number(payload.data?.this_month ?? 0),
    total: Number(payload.data?.total ?? 0),
  };
}

/** Announcements the signed-in member is allowed to see. */
export async function fetchPortalAnnouncements(): Promise<Announcement[]> {
  const payload = await portalGet<{
    data?: Array<{ id?: number; title?: string; body?: string; kind?: string | null; published_at?: string }>;
  }>("/portal/announcements");
  return (payload.data ?? []).map((item) => ({
    id: Number(item.id),
    title: item.title ?? "",
    body: item.body ?? "",
    audience: "all",
    kind: item.kind === "welcome" ? "welcome" : null,
    audiences: ["all"],
    published: true,
    created_at: item.published_at ?? "",
  }));
}

interface PortalBookingPayload {
  id?: number;
  status?: string;
  session?: {
    title?: string;
    starts_at?: string;
    ends_at?: string;
    instructor?: string | null;
    trainer?: string | null;
    color?: string;
    description?: string | null;
  };
}

function toBooking(raw: PortalBookingPayload, memberId: number): Booking {
  const status = raw.status === "cancelled" ? "cancelled" : "confirmed";
  return {
    id: Number(raw.id),
    memberId,
    memberName: "",
    title: raw.session?.title ?? "",
    description: raw.session?.description ?? undefined,
    type: "class",
    startTime: raw.session?.starts_at ?? "",
    endTime: raw.session?.ends_at ?? "",
    status,
    instructor: raw.session?.instructor ?? raw.session?.trainer ?? undefined,
    color: raw.session?.color,
  };
}

/** The signed-in member's class bookings. */
export async function fetchPortalBookings(memberId: number): Promise<Booking[]> {
  const payload = await portalGet<{ data?: PortalBookingPayload[] }>("/portal/bookings");
  return (payload.data ?? [])
    .map((item) => toBooking(item, memberId))
    .sort((a, b) => new Date(a.startTime).getTime() - new Date(b.startTime).getTime());
}

/** Open balance from the member profile. One row when they owe money. */
export async function fetchPortalDebt(): Promise<Debt[]> {
  const payload = await portalGet<{
    data?: { show_debts?: boolean; debt_cents?: number; debt_overdue?: boolean };
  }>("/portal/me");
  if (!payload.data?.show_debts) return [];
  const cents = payload.data?.debt_cents ?? 0;
  if (cents <= 0) return [];
  return [
    {
      id: 1,
      name: "",
      amount: cents / 100,
      daysOverdue: payload.data?.debt_overdue ? 1 : 0,
      status: payload.data?.debt_overdue ? "overdue" : "warning",
    },
  ];
}

/** Bookable classes for the next two weeks. */
export async function fetchPortalSchedule(): Promise<ClassSession[]> {
  const payload = await portalGet<{
    data?: Array<{
      id?: number;
      title?: string;
      description?: string | null;
      instructor?: string | null;
      trainer?: string | null;
      starts_at?: string;
      ends_at?: string;
      capacity?: number;
      current_participants?: number;
      color?: string;
    }>;
  }>("/portal/schedule");
  return (payload.data ?? []).map((item) => ({
    key: String(item.id),
    title: item.title ?? "",
    description: item.description ?? undefined,
    type: "class" as const,
    startTime: item.starts_at ?? "",
    endTime: item.ends_at ?? "",
    instructor: item.instructor ?? item.trainer ?? undefined,
    maxParticipants: item.capacity,
    bookedCount: item.current_participants ?? 0,
    color: item.color,
    templateId: item.id,
  }));
}

export async function bookPortalSession(
  sessionId: number,
): Promise<{ ok: boolean; error: string | null }> {
  const token = loadPortalToken();
  if (!token) return { ok: false, error: i18n.t("memberPortal:errors.loginFailed") };
  try {
    await portalCall("/portal/bookings", {
      method: "POST",
      token,
      body: { session_id: sessionId },
    });
    return { ok: true, error: null };
  } catch (error) {
    const message =
      error instanceof ApiError
        ? error.message
        : i18n.t("memberPortal:errors.loginError");
    return { ok: false, error: message };
  }
}

export async function cancelPortalBooking(bookingId: number): Promise<boolean> {
  const token = loadPortalToken();
  if (!token) return false;
  try {
    await portalCall(`/portal/bookings/${bookingId}/cancel`, {
      method: "POST",
      token,
    });
    return true;
  } catch {
    return false;
  }
}

export interface MemberLoginResult {
  member: Member | null;
  error: string | null;
  /** True when this phone is not on the member list, so the person should register. */
  notFound: boolean;
  /** True when the membership exists but has no PIN yet. */
  needsPinSetup: boolean;
}

/**
 * True when this mobile is already on the member list.
 * Uses the dedicated check when the API has it, and falls back to a login
 * probe that does not keep the token.
 */
export async function checkPortalPhoneRegistered(
  phoneInput: string,
): Promise<{ registered: boolean; hasPin: boolean; error: string | null }> {
  const phone = nationalPhone(phoneInput);
  if (phone.length !== NATIONAL_LENGTH) {
    return { registered: false, hasPin: false, error: i18n.t("memberPortal:errors.invalidPhone") };
  }

  try {
    const payload = await portalCall<{ data?: { registered?: boolean; has_pin?: boolean } }>(
      "/portal/phone-check",
      { method: "POST", body: { phone: phoneInput.trim() } },
    );
    return {
      registered: Boolean(payload.data?.registered),
      hasPin: Boolean(payload.data?.has_pin),
      error: null,
    };
  } catch (error) {
    if (error instanceof ApiError && error.status === 422) {
      return { registered: false, hasPin: false, error: i18n.t("memberPortal:errors.invalidPhone") };
    }
    return { registered: false, hasPin: false, error: i18n.t("memberPortal:errors.registerError") };
  }
}

function portalLoginError(error: unknown): MemberLoginResult {
  if (error instanceof ApiError) {
    const text = error.message.toLowerCase();
    if (error.code === "pin_setup_required" || error.status === 409) {
      return {
        member: null,
        error: null,
        notFound: false,
        needsPinSetup: true,
      };
    }
    if (error.code === "portal_pin_locked" || error.status === 429) {
      return {
        member: null,
        error: i18n.t("memberPortal:errors.pinLocked"),
        notFound: false,
        needsPinSetup: false,
      };
    }
    if (error.code === "portal_pin_invalid") {
      return {
        member: null,
        error: i18n.t("memberPortal:errors.pinInvalid"),
        notFound: false,
        needsPinSetup: false,
      };
    }
    if (error.status === 401 && text.includes("sms")) {
      return {
        member: null,
        error: i18n.t("memberPortal:errors.otpRequired"),
        notFound: false,
        needsPinSetup: false,
      };
    }
    if (error.status === 401 && text.includes("disabled")) {
      return {
        member: null,
        error: i18n.t("memberPortal:errors.phoneDisabled"),
        notFound: false,
        needsPinSetup: false,
      };
    }
    if (error.status === 401 && (text.includes("no member") || text.includes("not found"))) {
      return {
        member: null,
        error: i18n.t("memberPortal:errors.notFound"),
        notFound: true,
        needsPinSetup: false,
      };
    }
    if (error.status === 401) {
      return {
        member: null,
        error: i18n.t("memberPortal:errors.loginFailed"),
        notFound: false,
        needsPinSetup: false,
      };
    }
    if (error.status === 422) {
      return {
        member: null,
        error: i18n.t("memberPortal:errors.pinInvalid"),
        notFound: false,
        needsPinSetup: false,
      };
    }
    return {
      member: null,
      error: i18n.t("memberPortal:errors.dbUnavailable"),
      notFound: false,
      needsPinSetup: false,
    };
  }
  return {
    member: null,
    error: i18n.t("memberPortal:errors.loginError"),
    notFound: false,
    needsPinSetup: false,
  };
}

function persistPortalLogin(
  payload: { data?: { token?: string; member?: PortalMemberPayload; device?: PortalDevicePayload | null } },
  phone: string,
): MemberLoginResult {
  const { token, member: raw, device } = readPortalAuth(payload);
  if (!token || !raw?.id) {
    return {
      member: null,
      error: i18n.t("memberPortal:errors.loginFailed"),
      notFound: false,
      needsPinSetup: false,
    };
  }

  const member = withDeviceState(portalMemberToMember(raw, phone), device);
  savePortalToken(token);
  saveMemberSession({
    memberId: member.id,
    name: member.name,
    phone: member.phone,
    loggedInAt: new Date().toISOString(),
  });
  saveCachedMember(member);
  return { member, error: null, notFound: false, needsPinSetup: false };
}

/** Phone + PIN login against the member portal. Issues the token that mints a live QR. */
export async function loginMemberByPhone(
  phoneInput: string,
  pin: string,
): Promise<MemberLoginResult> {
  const phone = nationalPhone(phoneInput);
  if (phone.length !== NATIONAL_LENGTH) {
    return {
      member: null,
      error: i18n.t("memberPortal:errors.invalidPhone"),
      notFound: false,
      needsPinSetup: false,
    };
  }
  if (!isPortalPin(pin)) {
    return {
      member: null,
      error: i18n.t("memberPortal:errors.pinInvalid"),
      notFound: false,
      needsPinSetup: false,
    };
  }

  try {
    const payload = await portalCall<{
      data?: { token?: string; member?: PortalMemberPayload };
    }>("/portal/login", {
      method: "POST",
      body: { phone: phoneInput.trim(), pin, ...(await portalDeviceHints()) },
    });
    return persistPortalLogin(payload, phone);
  } catch (error) {
    return portalLoginError(error);
  }
}

/** First visit: choose a 4-digit PIN, then open the portal. */
export async function setupMemberPin(
  phoneInput: string,
  pin: string,
  pinConfirmation: string,
): Promise<MemberLoginResult> {
  const phone = nationalPhone(phoneInput);
  if (phone.length !== NATIONAL_LENGTH) {
    return {
      member: null,
      error: i18n.t("memberPortal:errors.invalidPhone"),
      notFound: false,
      needsPinSetup: true,
    };
  }
  if (!isPortalPin(pin) || pin !== pinConfirmation) {
    return {
      member: null,
      error: pin !== pinConfirmation
        ? i18n.t("memberPortal:errors.pinMismatch")
        : i18n.t("memberPortal:errors.pinInvalid"),
      notFound: false,
      needsPinSetup: true,
    };
  }

  try {
    const payload = await portalCall<{
      data?: { token?: string; member?: PortalMemberPayload };
    }>("/portal/pin", {
      method: "POST",
      body: {
        phone: phoneInput.trim(),
        pin,
        pin_confirmation: pinConfirmation,
        ...(await portalDeviceHints()),
      },
    });
    return persistPortalLogin(payload, phone);
  } catch (error) {
    if (error instanceof ApiError && error.code === "pin_already_set") {
      return {
        member: null,
        error: i18n.t("memberPortal:errors.pinAlreadySet"),
        notFound: false,
        needsPinSetup: false,
      };
    }
    return portalLoginError(error);
  }
}

export async function changeMemberPin(
  currentPin: string,
  pin: string,
  pinConfirmation: string,
): Promise<string | null> {
  if (!isPortalPin(currentPin) || !isPortalPin(pin)) {
    return i18n.t("memberPortal:errors.pinInvalid");
  }
  if (pin !== pinConfirmation) {
    return i18n.t("memberPortal:errors.pinMismatch");
  }
  const token = loadPortalToken();
  if (!token) return i18n.t("memberPortal:errors.loginFailed");
  try {
    await portalCall("/portal/me/pin", {
      method: "PUT",
      token,
      body: {
        current_pin: currentPin,
        pin,
        pin_confirmation: pinConfirmation,
      },
    });
    return null;
  } catch (error) {
    if (error instanceof ApiError && (error.code === "portal_pin_invalid" || error.status === 401)) {
      return i18n.t("memberPortal:errors.pinInvalid");
    }
    if (error instanceof ApiError && (error.code === "portal_pin_locked" || error.status === 429)) {
      return i18n.t("memberPortal:errors.pinLocked");
    }
    return i18n.t("memberPortal:errors.pinChangeFailed");
  }
}

export interface WalkInHealth {
  conditions: string;
  chest: boolean;
  breathing: boolean;
  dizzy: boolean;
  chestNote: string;
  breathingNote: string;
  dizzyNote: string;
  cause: string;
  musculoskeletal: boolean;
  musculoskeletalNote: string;
  medication: boolean;
  medicationNote: string;
  hospital: string;
  exerciseAllowed: boolean;
  exerciseNote: string;
  otherNote: string;
}

export interface WalkInConsents {
  rules: boolean;
  declaration: boolean;
  contact: boolean;
}

export interface WalkInInput {
  firstName: string;
  lastName: string;
  phone: string;
  /** yyyy-mm-dd */
  birthDate: string;
  email?: string;
  profession?: string;
  address?: string;
  area?: string;
  homePhone?: string;
  pin: string;
  pinConfirmation: string;
  health: WalkInHealth;
  consents: WalkInConsents;
}

/** Opens a portal account for someone who is not on the imported list. */
export async function registerWalkIn(
  input: WalkInInput,
): Promise<{ member: Member | null; error: string | null; status?: number }> {
  const phone = nationalPhone(input.phone);
  if (phone.length !== NATIONAL_LENGTH) {
    return { member: null, error: i18n.t("memberPortal:errors.invalidPhone") };
  }
  if (!input.firstName.trim() || !input.lastName.trim()) {
    return { member: null, error: i18n.t("memberPortal:errors.nameRequired") };
  }
  if (!/^\d{4}-\d{2}-\d{2}$/.test(input.birthDate)) {
    return { member: null, error: i18n.t("memberPortal:errors.birthRequired") };
  }
  const homePhone = nationalPhone(input.homePhone);
  if (input.homePhone?.trim() && homePhone.length !== NATIONAL_LENGTH) {
    return { member: null, error: i18n.t("memberPortal:errors.invalidHomePhone") };
  }
  if (!isPortalPin(input.pin) || input.pin !== input.pinConfirmation) {
    return {
      member: null,
      error: input.pin !== input.pinConfirmation
        ? i18n.t("memberPortal:errors.pinMismatch")
        : i18n.t("memberPortal:errors.pinInvalid"),
    };
  }

  try {
    const payload = await portalCall<{
      data?: { token?: string; member?: PortalMemberPayload };
    }>("/portal/register", {
      method: "POST",
      body: {
        first_name: input.firstName.trim(),
        last_name: input.lastName.trim(),
        phone: input.phone.trim(),
        birth_date: input.birthDate,
        email: input.email?.trim() || null,
        profession: input.profession?.trim() || null,
        address: input.address?.trim() || null,
        area: input.area?.trim() || null,
        home_phone: homePhone || null,
        pin: input.pin,
        pin_confirmation: input.pinConfirmation,
        ...(await portalDeviceHints()),
        health: {
          conditions: input.health.conditions.trim(),
          chest: input.health.chest,
          breathing: input.health.breathing,
          dizzy: input.health.dizzy,
          chest_note: input.health.chest ? input.health.chestNote.trim() : "",
          breathing_note: input.health.breathing ? input.health.breathingNote.trim() : "",
          dizzy_note: input.health.dizzy ? input.health.dizzyNote.trim() : "",
          cause: input.health.chest || input.health.breathing || input.health.dizzy
            ? input.health.cause.trim()
            : "",
          musculoskeletal: input.health.musculoskeletal,
          musculoskeletal_note: input.health.musculoskeletal
            ? input.health.musculoskeletalNote.trim()
            : "",
          medication: input.health.medication,
          medication_note: input.health.medication ? input.health.medicationNote.trim() : "",
          hospital: input.health.hospital.trim(),
          exercise_allowed: input.health.exerciseAllowed,
          exercise_note: input.health.exerciseAllowed ? "" : input.health.exerciseNote.trim(),
          other_note: input.health.otherNote.trim(),
        },
        consents: input.consents,
      },
    });

    const { token, member: raw, device } = readPortalAuth(payload);
    if (!token || !raw?.id) {
      return { member: null, error: i18n.t("memberPortal:errors.loginFailed") };
    }

    const member = withDeviceState(
      {
        ...portalMemberToMember(raw, phone),
        awaitingApproval: Boolean(raw.awaiting_approval) || !raw.membership,
      },
      device,
    );
    savePortalToken(token);
    saveMemberSession({
      memberId: member.id,
      name: member.name,
      phone: member.phone,
      loggedInAt: new Date().toISOString(),
    });
    saveCachedMember(member);
    return { member, error: null };
  } catch (error) {
    if (error instanceof ApiError && error.status === 409) {
      return {
        member: null,
        error: i18n.t("memberPortal:errors.alreadyOnList"),
        status: 409,
      };
    }
    if (error instanceof ApiError && error.status === 422) {
      if (error.errors?.email) {
        return { member: null, error: i18n.t("memberPortal:errors.emailTaken"), status: 422 };
      }
      if (error.errors?.phone) {
        return { member: null, error: i18n.t("memberPortal:errors.invalidPhone"), status: 422 };
      }
      return { member: null, error: i18n.t("memberPortal:errors.registerError"), status: 422 };
    }
    return {
      member: null,
      error: i18n.t("memberPortal:errors.registerError"),
      status: error instanceof ApiError ? error.status : 0,
    };
  }
}
