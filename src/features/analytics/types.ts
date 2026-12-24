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
  pages: AnalyticsPage[];
}

export interface AnalyticsSessionPage {
  data: AnalyticsSession[];
  meta: { page: number; per_page: number; total: number; last_page: number };
}
