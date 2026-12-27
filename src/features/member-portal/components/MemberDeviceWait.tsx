import React from "react";
import { LogOut, Smartphone } from "lucide-react";
import { useTranslation } from "react-i18next";
import { MelosMark } from "@/shared/ui";
import { useMemberSession } from "../session/useMemberSession";

const MemberDeviceWait: React.FC = () => {
  const { t } = useTranslation("memberPortal");
  const { member, logout } = useMemberSession();
  const extra = member?.portalDeviceKind === "extra";

  return (
    <div className="mp-shell mp-shell--center">
      <div className="mp-login-card">
        <div className="mp-login-head">
          <div className="mp-join-brand">
            <div className="mp-brand-mark" aria-hidden="true">
              <MelosMark />
            </div>
            <div className="mp-join-brand__text">
              <div className="mp-join-brand__name">Melos</div>
              <div className="mp-join-brand__sub">Member</div>
            </div>
          </div>
        </div>
        <div className={`mp-card mp-card--pending mp-device-wait${extra ? " is-extra" : " is-first"}`} role="status">
          <div className="mp-device-wait__icon" aria-hidden="true">
            <Smartphone size={22} strokeWidth={2.25} />
          </div>
          <div className="mp-device-wait__body">
            <div className="mp-card-title">{t(extra ? "deviceWait.extraTitle" : "deviceWait.firstTitle")}</div>
            <p className="mb-0 text-muted mp-text-sm">{t(extra ? "deviceWait.extraLead" : "deviceWait.firstLead")}</p>
          </div>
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
