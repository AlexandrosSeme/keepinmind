import React from "react";
import { CircleAlert, RefreshCw } from "lucide-react";
import { useTranslation } from "react-i18next";

const MemberLoadError: React.FC<{
  message?: string;
  onRetry: () => void;
  compact?: boolean;
}> = ({ message, onRetry, compact = false }) => {
  const { t } = useTranslation("memberPortal");

  return (
    <div className={compact ? "" : "mp-card mp-card--danger mt-3"}>
      <p className="mb-2 text-muted mp-text-sm d-flex align-items-start gap-2">
        <CircleAlert size={16} className="flex-shrink-0 mt-1" />
        {message || t("errors.loadFailed")}
      </p>
      <button type="button" className="mp-btn mp-btn-primary" onClick={onRetry}>
        <RefreshCw size={16} />
        {t("errors.retry")}
      </button>
    </div>
  );
};

export default MemberLoadError;
