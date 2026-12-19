import React from "react";
import { Clock } from "lucide-react";
import { useTranslation } from "react-i18next";

const MemberPendingNotice: React.FC = () => {
  const { t } = useTranslation("memberPortal");

  return (
    <div className="mp-card mp-card--pending" role="status">
      <div className="mp-card-title d-flex align-items-center gap-2">
        <Clock size={16} />
        {t("home.pendingTitle")}
      </div>
      <p className="mb-0 text-muted mp-text-sm">{t("home.pendingLead")}</p>
    </div>
  );
};

export default MemberPendingNotice;
