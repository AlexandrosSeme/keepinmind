import React from "react";
import { CalendarClock, History } from "lucide-react";
import { useTranslation } from "react-i18next";
import { formatClock, formatDate } from "@/shared/lib/date";
import type { PortalVisit, PortalVisitMethod } from "../api";

function visitMethodKey(method: PortalVisitMethod): string {
  if (method === "card") return "reports.visitCard";
  if (method === "manual") return "reports.visitManual";
  if (method === "self_scan") return "reports.visitSelf";
  return "reports.visitQr";
}

const MemberVisitList: React.FC<{ visits: PortalVisit[] }> = ({ visits }) => {
  const { t } = useTranslation("memberPortal");

  if (visits.length === 0) {
    return (
      <div className="text-muted d-flex align-items-center gap-2">
        <History size={16} />
        {t("reports.noVisits")}
      </div>
    );
  }

  return (
    <>
      {visits.map((visit) => (
        <div
          key={visit.id}
          className="d-flex justify-content-between align-items-center py-2 border-bottom"
        >
          <span className="mp-visit-when d-inline-flex align-items-center gap-1">
            <CalendarClock size={13} />
            {`${formatDate(new Date(visit.checkedInAt))} ${formatClock(new Date(visit.checkedInAt))}`}
          </span>
          <span className="mp-visit-method">
            {t(visitMethodKey(visit.method) as "reports.visitQr")}
          </span>
        </div>
      ))}
    </>
  );
};

export default MemberVisitList;
