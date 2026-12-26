import { laravelRequest, query } from "@/shared/api/httpClient";
import type {
  AnalyticsKind,
  AnalyticsOverview,
  AnalyticsPeriod,
  AnalyticsSessionDetail,
  AnalyticsSessionPage,
} from "./types";

export function fetchAnalyticsOverview(
  period: AnalyticsPeriod,
): Promise<{ data: AnalyticsOverview }> {
  return laravelRequest("GET", `/analytics/overview${query({ period })}`);
}

export function fetchAnalyticsSessions(
  period: AnalyticsPeriod,
  kind: AnalyticsKind,
  search: string,
  page = 1,
  sort = "time",
  dir = "desc",
): Promise<AnalyticsSessionPage> {
  return laravelRequest(
    "GET",
    `/analytics/sessions${query({
      period,
      kind: kind || undefined,
      search: search || undefined,
      per_page: 50,
      sort,
      dir,
      page,
    })}`,
  );
}

export function fetchAnalyticsSession(
  sessionKey: string,
): Promise<{ data: AnalyticsSessionDetail }> {
  return laravelRequest("GET", `/analytics/sessions/${sessionKey}`);
}
