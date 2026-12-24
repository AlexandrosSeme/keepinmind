import React, { useEffect, useState } from "react";
import {
  LogOut,
  User,
  Phone,
  Mail,
  Package,
  CalendarClock,
  Hash,
  Building2,
  MapPin,
  History,
  KeyRound,
  Save,
} from "lucide-react";
import { useNavigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { formatClock, formatDate } from "@/shared/lib/date";
import { nationalPhone } from "@/shared/lib/phone";
import { personInitials, surnameFirst } from "@/shared/lib/personName";
import { StatusBadge } from "@/shared/ui";
import { useMemberSession } from "../session/useMemberSession";
import InstallAppButton from "../components/InstallAppButton";
import MemberWait from "../components/MemberWait";
import MemberLoadError from "../components/MemberLoadError";
import {
  changeMemberPin,
  fetchPortalGymContact,
  fetchPortalVisits,
  type PortalGymContact,
  type PortalVisit,
  type PortalVisitMethod,
} from "../api";
import { MemberCardTitle, MemberMetaLabel, MemberPageTitle } from "../components/MemberHeading";

function visitMethodKey(method: PortalVisitMethod): string {
  if (method === "card") return "profile.visitCard";
  if (method === "manual") return "profile.visitManual";
  if (method === "self_scan") return "profile.visitSelf";
  return "profile.visitQr";
}

const MemberProfile: React.FC = () => {
  const { t } = useTranslation("memberPortal");
  const { member, logout } = useMemberSession();
  const navigate = useNavigate();
  const [visits, setVisits] = useState<PortalVisit[]>([]);
  const [visitsError, setVisitsError] = useState(false);
  const [visitsReady, setVisitsReady] = useState(false);
  const [gym, setGym] = useState<PortalGymContact | null>(null);
  const [currentPin, setCurrentPin] = useState("");
  const [newPin, setNewPin] = useState("");
  const [confirmPin, setConfirmPin] = useState("");
  const [pinError, setPinError] = useState<string | null>(null);
  const [pinSaved, setPinSaved] = useState(false);
  const [pinSaving, setPinSaving] = useState(false);
  const [visitsTick, setVisitsTick] = useState(0);

  useEffect(() => {
    if (!member) return;
    let cancelled = false;
    setVisitsReady(false);
    setVisitsError(false);
    fetchPortalVisits()
      .then((data) => {
        if (cancelled) return;
        setVisits(data.slice(0, 8));
        setVisitsReady(true);
      })
      .catch(() => {
        if (cancelled) return;
        setVisits([]);
        setVisitsError(true);
        setVisitsReady(true);
      });
    fetchPortalGymContact().then((contact) => {
      if (!cancelled) setGym(contact);
    });
    return () => {
      cancelled = true;
    };
  }, [member, visitsTick]);

  if (!member) return <MemberWait />;

  const handleLogout = () => {
    logout();
    navigate("/member", { replace: true });
  };

  return (
    <div>
      <MemberPageTitle icon={User}>{t("profile.title")}</MemberPageTitle>
      <p className="mp-page-sub">{t("profile.subtitle")}</p>

      <div className="mp-card">
        <div className="d-flex align-items-center gap-3 mb-3">
          <div className="km-avatar-soft mp-profile-initial">
            {personInitials(member.name)}
          </div>
          <div>
            <div className="fw-bold mp-profile-name">{surnameFirst(member.name)}</div>
            <StatusBadge status={member.awaitingApproval ? "pending_review" : member.status} />
          </div>
        </div>

        <div className="row g-2">
          <div className="col-6">
            <MemberMetaLabel icon={Phone}>{t("profile.phone")}</MemberMetaLabel>
            <div className="fw-semibold">{nationalPhone(member.phone) || "—"}</div>
          </div>
          <div className="col-6">
            <MemberMetaLabel icon={Mail}>{t("profile.email")}</MemberMetaLabel>
            <div className="fw-semibold">{member.email || "—"}</div>
          </div>
          <div className="col-6">
            <MemberMetaLabel icon={Package}>{t("profile.package")}</MemberMetaLabel>
            <div className="fw-semibold">{member.package || "—"}</div>
          </div>
          <div className="col-6">
            <MemberMetaLabel icon={CalendarClock}>{t("profile.expiry")}</MemberMetaLabel>
            <div className="fw-semibold">{member.expiry || "—"}</div>
          </div>
          <div className="col-12">
            <MemberMetaLabel icon={Hash}>{t("profile.memberId")}</MemberMetaLabel>
            <div className="fw-semibold">{member.code || "—"}</div>
          </div>
        </div>
      </div>

      {gym && (gym.phone || gym.email || gym.address || gym.name) && (
        <div className="mp-card">
          <MemberCardTitle icon={Building2}>{gym.name || t("profile.gym")}</MemberCardTitle>
          <div className="row g-2">
            {gym.phone && (
              <div className="col-6">
                <MemberMetaLabel icon={Phone}>{t("profile.gymPhone")}</MemberMetaLabel>
                <div className="fw-semibold">{gym.phone}</div>
              </div>
            )}
            {gym.email && (
              <div className="col-6">
                <MemberMetaLabel icon={Mail}>{t("profile.gymEmail")}</MemberMetaLabel>
                <div className="fw-semibold">{gym.email}</div>
              </div>
            )}
            {gym.address && (
              <div className="col-12">
                <MemberMetaLabel icon={MapPin}>{t("profile.gymAddress")}</MemberMetaLabel>
                <div className="fw-semibold">{gym.address}</div>
              </div>
            )}
          </div>
        </div>
      )}

      <div className="mp-card">
        <MemberCardTitle icon={History}>{t("profile.recentVisits")}</MemberCardTitle>
        {!visitsReady ? (
          <MemberWait />
        ) : visitsError ? (
          <MemberLoadError compact onRetry={() => setVisitsTick((value) => value + 1)} />
        ) : visits.length === 0 ? (
          <div className="text-muted d-flex align-items-center gap-2">
            <History size={16} />
            {t("profile.noVisits")}
          </div>
        ) : (
          visits.map((visit) => (
            <div
              key={visit.id}
              className="d-flex justify-content-between align-items-center py-2 border-bottom"
            >
              <small className="d-inline-flex align-items-center gap-1">
                <CalendarClock size={13} />
                {`${formatDate(new Date(visit.checkedInAt))} ${formatClock(new Date(visit.checkedInAt))}`}
              </small>
              <span className="mp-visit-method">
                {t(visitMethodKey(visit.method) as "profile.visitQr")}
              </span>
            </div>
          ))
        )}
      </div>

      <form
        className="mp-card"
        onSubmit={(event) => {
          event.preventDefault();
          setPinError(null);
          setPinSaved(false);
          setPinSaving(true);
          void changeMemberPin(currentPin, newPin, confirmPin).then((err) => {
            setPinSaving(false);
            if (err) {
              setPinError(err);
              return;
            }
            setCurrentPin("");
            setNewPin("");
            setConfirmPin("");
            setPinSaved(true);
          });
        }}
      >
        <MemberCardTitle icon={KeyRound}>{t("profile.changePin")}</MemberCardTitle>
        {pinError && <div className="mp-error">{pinError}</div>}
        {pinSaved && <p className="text-muted mp-text-xs">{t("profile.pinChanged")}</p>}
        <div className="mp-field">
          <label htmlFor="profile-current-pin">{t("profile.currentPin")}</label>
          <input
            id="profile-current-pin"
            className="mp-pin-input"
            type="password"
            inputMode="numeric"
            autoComplete="one-time-code"
            maxLength={4}
            value={currentPin}
            onChange={(event) => setCurrentPin(event.target.value.replace(/\D/g, "").slice(0, 4))}
            required
          />
        </div>
        <div className="mp-field-row">
          <div className="mp-field">
            <label htmlFor="profile-new-pin">{t("profile.newPin")}</label>
            <input
              id="profile-new-pin"
              className="mp-pin-input"
              type="password"
              inputMode="numeric"
              autoComplete="new-password"
              maxLength={4}
              value={newPin}
              onChange={(event) => setNewPin(event.target.value.replace(/\D/g, "").slice(0, 4))}
              required
            />
          </div>
          <div className="mp-field">
            <label htmlFor="profile-confirm-pin">{t("profile.confirmPin")}</label>
            <input
              id="profile-confirm-pin"
              className="mp-pin-input"
              type="password"
              inputMode="numeric"
              autoComplete="new-password"
              maxLength={4}
              value={confirmPin}
              onChange={(event) => setConfirmPin(event.target.value.replace(/\D/g, "").slice(0, 4))}
              required
            />
          </div>
        </div>
        <button type="submit" className="mp-btn mp-btn-primary" disabled={pinSaving}>
          <Save size={16} />
          {pinSaving ? "..." : t("profile.savePin")}
        </button>
      </form>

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
