import React from "react";
import { useTranslation } from "react-i18next";

interface MemberWaitProps {
  /** Full-screen wait on the dark login canvas. */
  screen?: boolean;
  label?: string;
}

const MemberWait: React.FC<MemberWaitProps> = ({ screen = false, label }) => {
  const { t } = useTranslation();
  const text = label ?? t("loading");

  if (screen) {
    return (
      <div className="mp-login mp-login--wait" role="status" aria-live="polite">
        <div className="spinner-border text-warning" />
        <span className="visually-hidden">{text}</span>
      </div>
    );
  }

  return (
    <div className="mp-wait" role="status" aria-live="polite">
      <div className="spinner-border text-warning" />
      <span className="visually-hidden">{text}</span>
    </div>
  );
};

export default MemberWait;
