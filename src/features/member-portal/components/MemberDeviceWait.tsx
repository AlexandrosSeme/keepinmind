import React from "react";
import { LogOut, Smartphone } from "lucide-react";
import { useTranslation } from "react-i18next";
import { useMemberSession } from "../session/useMemberSession";

const MemberDeviceWait: React.FC = () => {
  const { t } = useTranslation("memberPortal");
  const { member, logout } = useMemberSession();

  return (
    <div className="mp-shell mp-shell--center">
      <div className="mp-login-card">
        <div className="mp-card mp-card--pending" role="status">
          <div className="mp-card-title d-flex align-items-center gap-2">
            <Smartphone size={16} />
            {t("deviceWait.title")}
          </div>
          <p className="mb-2 text-muted mp-text-sm">{t("deviceWait.lead")}</p>
          {member?.portalDeviceLabel && (
            <p className="mb-0 fw-semibold">{member.portalDeviceLabel}</p>
          )}
        </div>
        <button type="button" className="mp-btn mp-btn-ghost mt-3" onClick={logout}>
          <LogOut size={16} />
          {t("deviceWait.signOut")}
        </button>
      </div>
    </div>
  );
};

export default MemberDeviceWait;
