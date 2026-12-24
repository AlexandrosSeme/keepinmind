import React, { useEffect, useState } from "react";
import { BarChart3, CalendarClock, History } from "lucide-react";
import { useTranslation } from "react-i18next";
import MemberWait from "../components/MemberWait";
import MemberLoadError from "../components/MemberLoadError";
import MemberVisitsChart from "../components/MemberVisitsChart";
import MemberVisitList from "../components/MemberVisitList";
import { MemberCardTitle, MemberMetaLabel, MemberPageTitle } from "../components/MemberHeading";
import {
  fetchPortalVisitStats,
  fetchPortalVisits,
  type PortalVisit,
  type PortalVisitStats,
} from "../api";

const MemberReports: React.FC = () => {
  const { t } = useTranslation("memberPortal");
  const [stats, setStats] = useState<PortalVisitStats | null>(null);
  const [visits, setVisits] = useState<PortalVisit[]>([]);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState(false);
  const [visitsError, setVisitsError] = useState(false);
  const [reloadKey, setReloadKey] = useState(0);

  useEffect(() => {
    let cancelled = false;
    setLoading(true);
    setLoadError(false);
    setVisitsError(false);
    Promise.allSettled([fetchPortalVisitStats(), fetchPortalVisits()])
      .then(([statsResult, visitsResult]) => {
        if (cancelled) return;
        if (statsResult.status === "fulfilled") {
          setStats(statsResult.value);
        } else {
          setStats(null);
          setLoadError(true);
        }
        if (visitsResult.status === "fulfilled") {
          setVisits(visitsResult.value.slice(0, 10));
        } else {
          setVisits([]);
          setVisitsError(true);
        }
      })
      .finally(() => {
        if (!cancelled) setLoading(false);
      });
    return () => {
      cancelled = true;
    };
  }, [reloadKey]);

  const hasVisits = Boolean(stats && stats.total > 0);

  return (
    <div>
      <MemberPageTitle icon={BarChart3}>{t("reports.title")}</MemberPageTitle>
      <p className="mp-page-sub">{t("reports.subtitle")}</p>

      {loading ? (
        <MemberWait />
      ) : loadError ? (
        <MemberLoadError onRetry={() => setReloadKey((value) => value + 1)} />
      ) : (
        <>
          <div className="mp-stat-row">
            <div className="mp-stat">
              <MemberMetaLabel icon={CalendarClock}>{t("reports.thisMonth")}</MemberMetaLabel>
              <div className="mp-stat-value">{stats?.thisMonth ?? 0}</div>
            </div>
            <div className="mp-stat">
              <MemberMetaLabel icon={History}>{t("reports.total")}</MemberMetaLabel>
              <div className="mp-stat-value">{stats?.total ?? 0}</div>
            </div>
          </div>

          <div className="mp-card">
            <MemberCardTitle icon={BarChart3}>{t("reports.chartTitle")}</MemberCardTitle>
            {hasVisits && stats ? (
              <MemberVisitsChart months={stats.months} />
            ) : (
              <div className="mp-empty py-3">{t("reports.empty")}</div>
            )}
          </div>

          <div className="mp-card">
            <MemberCardTitle icon={History}>{t("reports.recentVisits")}</MemberCardTitle>
            <p className="mp-page-sub mb-2">{t("reports.recentVisitsHint")}</p>
            {visitsError ? (
              <MemberLoadError compact onRetry={() => setReloadKey((value) => value + 1)} />
            ) : (
              <MemberVisitList visits={visits} />
            )}
          </div>
        </>
      )}
    </div>
  );
};

export default MemberReports;
