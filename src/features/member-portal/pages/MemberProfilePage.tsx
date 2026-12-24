import React, { useState } from "react";
import {
  LogOut,
  User,
  Phone,
  Mail,
  Package,
  CalendarClock,
  Hash,
  KeyRound,
  Save,
} from "lucide-react";
import { useNavigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { nationalPhone } from "@/shared/lib/phone";
import { personInitials, surnameFirst } from "@/shared/lib/personName";
import { StatusBadge } from "@/shared/ui";
import { useMemberSession } from "../session/useMemberSession";
import InstallAppButton from "../components/InstallAppButton";
import MemberWait from "../components/MemberWait";
import { changeMemberPin } from "../api";
import { MemberCardTitle, MemberMetaLabel, MemberPageTitle } from "../components/MemberHeading";

const MemberProfile: React.FC = () => {
  const { t } = useTranslation("memberPortal");
  const { member, logout } = useMemberSession();
  const navigate = useNavigate();
  const [currentPin, setCurrentPin] = useState("");
  const [newPin, setNewPin] = useState("");
  const [confirmPin, setConfirmPin] = useState("");
  const [pinError, setPinError] = useState<string | null>(null);
  const [pinSaved, setPinSaved] = useState(false);
  const [pinSaving, setPinSaving] = useState(false);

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
            <div className="mp-profile-name">{surnameFirst(member.name)}</div>
            <StatusBadge status={member.awaitingApproval ? "pending_review" : member.status} />
          </div>
        </div>

        <div className="row g-2 mp-profile-meta">
          <div className="col-6">
            <MemberMetaLabel icon={Phone}>{t("profile.phone")}</MemberMetaLabel>
            <div className="mp-profile-value">{nationalPhone(member.phone) || "—"}</div>
          </div>
          <div className="col-6">
            <MemberMetaLabel icon={CalendarClock}>{t("profile.expiry")}</MemberMetaLabel>
            <div className="mp-profile-value">{member.expiry || "—"}</div>
          </div>
          <div className="col-12">
            <MemberMetaLabel icon={Mail}>{t("profile.email")}</MemberMetaLabel>
            <div className="mp-profile-value">{member.email || "—"}</div>
          </div>
          <div className="col-6">
            <MemberMetaLabel icon={Package}>{t("profile.package")}</MemberMetaLabel>
            <div className="mp-profile-value">{member.package || "—"}</div>
          </div>
          <div className="col-6">
            <MemberMetaLabel icon={Hash}>{t("profile.memberId")}</MemberMetaLabel>
            <div className="mp-profile-value">{member.code || "—"}</div>
          </div>
        </div>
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
