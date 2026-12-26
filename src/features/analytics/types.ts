export type AnalyticsPeriod =
  | "today"
  | "yesterday"
  | "7d"
  | "30d"
  | "12m"
  | "live"
  | `${string}:${string}`;
export type AnalyticsKind = "staff" | "member" | "guest" | "";

export interface AnalyticsOverview {
  period: AnalyticsPeriod;
  from: string;
  to: string;
  views: number;
  sessions: number;
  people: number;
  staff_sessions: number;
  member_sessions: number;
  guest_sessions: number;
  mobile_sessions: number;
  desktop_sessions: number;
  tablet_sessions: number;
  top_pages: { path: string; views: number }[];
  top_people: {
    name: string;
    role: string | null;
    kind: string;
    views: number;
  }[];
  timeline: {
    bucket: string;
    label: string;
    sessions: number;
    views: number;
  }[];
  pwa: AnalyticsPwaInstalls;
  pending_devices: AnalyticsPendingDevice[];
}

export interface AnalyticsPwaInstall {
  user_id: number | null;
  member_id: number | null;
  name: string | null;
  kind: "staff" | "member" | "guest" | string;
  role: string | null;
  member_code: string | null;
  device: string | null;
  os: string | null;
  browser: string | null;
  platform: "ios" | "android" | "desktop" | "other" | string;
  first_seen_at: string;
  opens: number;
  sessions: number;
  last_seen_at: string | null;
  opened_in_period: boolean;
}

export interface AnalyticsPwaInstalls {
  people: number;
  members: number;
  staff: number;
  guests: number;
  opened_in_period: number;
  devices: {
    key: "ios" | "android" | "desktop" | "other" | string;
    people: number;
  }[];
  installs: AnalyticsPwaInstall[];
}

export interface AnalyticsPendingDevice {
  id: number;
  member_id: number;
  member_name: string;
  member_code: string | null;
  phone: string | null;
  label: string;
  platform: string | null;
  browser: string | null;
  short_id: string;
  kind?: "first" | "extra" | string;
  last_used_at: string | null;
}

export interface AnalyticsDeviceAlert {
  pending: number;
  pending_extra: number;
  devices: number;
  shared: boolean;
}

export interface AnalyticsMemberDevice {
  id: number;
  label: string;
  status: "pending" | "approved" | "rejected" | string;
  platform: string | null;
  browser: string | null;
  short_id: string;
  kind?: "first" | "extra" | string;
  last_used_at: string | null;
  used_by_others: boolean;
  other_members: string[];
}

export interface AnalyticsMemberContext {
  id: number;
  code: string | null;
  package_name: string | null;
  membership_status: string | null;
  membership_starts_at: string | null;
  membership_ends_at: string | null;
  last_booking: { title: string | null; at: string | null } | null;
  last_check_in_at: string | null;
  check_ins_30d: number;
  devices: AnalyticsMemberDevice[];
}

export interface AnalyticsSession {
  session_key: string;
  kind: "staff" | "member" | "guest";
  user_id: number | null;
  member_id: number | null;
  name: string | null;
  email: string | null;
  phone: string | null;
  role: string | null;
  member_code: string | null;
  profile: Record<string, string | number | boolean | null> | null;
  path: string;
  query: string | null;
  title: string | null;
  referrer: string | null;
  device: string | null;
  os: string | null;
  browser: string | null;
  language: string | null;
  timezone: string | null;
  screen: string | null;
  viewport: string | null;
  pixel_ratio: number | null;
  hostname: string | null;
  ip: string | null;
  area: string | null;
  user_agent: string | null;
  standalone: boolean;
  touch: boolean;
  device_alert: AnalyticsDeviceAlert | null;
  views: number;
  started_at: string;
  last_seen_at: string;
}

export interface AnalyticsPage {
  active_seconds: number;
  seen_at: string | null;
  id: number;
  path: string;
  query: string | null;
  title: string | null;
  referrer: string | null;
  hostname: string | null;
  created_at: string;
}

export interface AnalyticsSessionDetail {
  related: { key: string; start: string; views: number }[];
  session: AnalyticsSession;
  member: AnalyticsMemberContext | null;
  active_seconds: number;
  history: { first_at: string; sessions: number } | null;
  events: { action: string; status: number; created_at: string }[];
  pages: AnalyticsPage[];
}

export interface AnalyticsSessionPage {
  data: AnalyticsSession[];
  meta: {
    audience: Record<string, number>;
    page: number;
    per_page: number;
    total: number;
    last_page: number;
  };
}
