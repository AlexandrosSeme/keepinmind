import React, { useEffect, useState } from "react";
import { LogOut } from "lucide-react";
import { useNavigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { formatClock, formatDate } from "@/shared/lib/date";
import { nationalPhone } from "@/shared/lib/phone";
import { surnameFirst } from "@/shared/lib/personName";
import { StatusBadge } from "@/shared/ui";
import {
  getEntranceLogsByMember,
  type EntranceLog,
} from "@/features/attendance";
import { useMemberPhoto } from "@/features/members/hooks/useMemberPhoto";
import { useMemberSession } from "../session/useMemberSession";
import InstallAppButton from "../components/InstallAppButton";
import MemberWait from "../components/MemberWait";
import { fetchPortalGymContact, type PortalGymContact } from "../api";

const MemberProfile: React.FC = () => {
  const { t } = useTranslation("memberPortal");
  const { member, logout } = useMemberSession();
  const navigate = useNavigate();
  const [logs, setLogs] = useState<EntranceLog[]>([]);
  const [gym, setGym] = useState<PortalGymContact | null>(null);

  useEffect(() => {
    if (!member) return;
    getEntranceLogsByMember(member.id).then((data) =>
      setLogs(data.slice(0, 8)),
    );
    fetchPortalGymContact().then(setGym);
  }, [member]);

  const photoSrc = useMemberPhoto(member?.photo_url ? member.id : undefined);

  if (!member) return <MemberWait />;

  const handleLogout = () => {
    logout();
    navigate("/member", { replace: true });
  };

  return (
    <div>
      <h1 className="mp-page-title">{t("profile.title")}</h1>
      <p className="mp-page-sub">{t("profile.subtitle")}</p>

      <div className="mp-card">
        <div className="d-flex align-items-center gap-3 mb-3">
          {photoSrc ? (
            <img src={photoSrc} alt="" className="mp-profile-photo" />
          ) : (
            <div className="km-avatar-soft mp-profile-initial">
              {surnameFirst(member.name).charAt(0)}
            </div>
          )}
          <div>
            <div className="fw-bold mp-profile-name">{surnameFirst(member.name)}</div>
            <StatusBadge status={member.awaitingApproval ? "pending_review" : member.status} />
          </div>
        </div>

        <div className="row g-2">
          <div className="col-6">
            <div className="mp-stat-label">{t("profile.phone")}</div>
            <div className="fw-semibold">{nationalPhone(member.phone) || "—"}</div>
          </div>
          <div className="col-6">
            <div className="mp-stat-label">{t("profile.email")}</div>
            <div className="fw-semibold">{member.email || "—"}</div>
          </div>
          <div className="col-6">
            <div className="mp-stat-label">{t("profile.package")}</div>
            <div className="fw-semibold">{member.package || "—"}</div>
          </div>
          <div className="col-6">
            <div className="mp-stat-label">{t("profile.expiry")}</div>
            <div className="fw-semibold">{member.expiry || "—"}</div>
          </div>
          <div className="col-12">
            <div className="mp-stat-label">{t("profile.memberId")}</div>
            <div className="fw-semibold">#{member.id}</div>
          </div>
        </div>
      </div>

      {gym && (gym.phone || gym.email || gym.address || gym.name) && (
        <div className="mp-card">
          <div className="mp-card-title">{gym.name || t("profile.gym")}</div>
          <div className="row g-2">
            {gym.phone && (
              <div className="col-6">
                <div className="mp-stat-label">{t("profile.gymPhone")}</div>
                <div className="fw-semibold">{gym.phone}</div>
              </div>
            )}
            {gym.email && (
              <div className="col-6">
                <div className="mp-stat-label">{t("profile.gymEmail")}</div>
                <div className="fw-semibold">{gym.email}</div>
              </div>
            )}
            {gym.address && (
              <div className="col-12">
                <div className="mp-stat-label">{t("profile.gymAddress")}</div>
                <div className="fw-semibold">{gym.address}</div>
              </div>
            )}
          </div>
        </div>
      )}

      <div className="mp-card">
        <div className="mp-card-title">{t("profile.recentVisits")}</div>
        {logs.length === 0 ? (
          <div className="text-muted">{t("profile.noVisits")}</div>
        ) : (
          logs.map((log) => (
            <div
              key={log.id}
              className="d-flex justify-content-between align-items-center py-2 border-bottom"
            >
              <small>
                {`${formatDate(new Date(log.timestamp))} ${formatClock(new Date(log.timestamp))}`}
              </small>
              <StatusBadge status={log.validationStatus} showDot={false} />
            </div>
          ))
        )}
      </div>

      <InstallAppButton />

      <button
        type="button"
        className="mp-btn mp-btn-ghost mt-2"
        onClick={handleLogout}
      >
        <LogOut size={16} />
        {t("profile.logout")}
      </button>
    </div>
  );
};

export default MemberProfile;
