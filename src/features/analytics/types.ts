export type AnalyticsPeriod = "today" | "7d" | "30d";
export type AnalyticsKind = "staff" | "member" | "guest" | "";

export interface AnalyticsOverview {
  period: AnalyticsPeriod;
  views: number;
  sessions: number;
  people: number;
  staff_sessions: number;
  member_sessions: number;
  guest_sessions: number;
  mobile_sessions: number;
  desktop_sessions: number;
  top_pages: { path: string; views: number }[];
  top_people: { name: string; role: string | null; kind: string; views: number }[];
  pending_devices: AnalyticsPendingDevice[];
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
  user_agent: string | null;
  standalone: boolean;
  touch: boolean;
  device_alert: AnalyticsDeviceAlert | null;
  views: number;
  started_at: string;
  last_seen_at: string;
}

export interface AnalyticsPage {
  id: number;
  path: string;
  query: string | null;
  title: string | null;
  referrer: string | null;
  hostname: string | null;
  created_at: string;
}

export interface AnalyticsSessionDetail {
  session: AnalyticsSession;
  member: AnalyticsMemberContext | null;
  pages: AnalyticsPage[];
}

export interface AnalyticsSessionPage {
  data: AnalyticsSession[];
  meta: { page: number; per_page: number; total: number; last_page: number };
}
