import React, { useState } from "react";
import { Navigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { LanguageSwitcher, PhoneField } from "@/shared/ui";
import MemberJoinWizard from "../components/MemberJoinWizard";
import MemberWait from "../components/MemberWait";
import { useMemberSession } from "../session/useMemberSession";
import { loadMemberSession } from "../api";
import "../styles/memberPortal.scss";

const MemberLogin: React.FC = () => {
  const { t } = useTranslation("memberPortal");
  const { session, login, loading } = useMemberSession();
  const [mode, setMode] = useState<"join" | "login">("login");
  const [phone, setPhone] = useState("");
  const [unknownPhone, setUnknownPhone] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  if (loading) {
    return <MemberWait screen />;
  }

  if (session || loadMemberSession()) {
    return <Navigate to="/member/app" replace />;
  }

  const openRegister = (fromUnknownPhone: boolean) => {
    setError(null);
    setUnknownPhone(fromUnknownPhone);
    setMode("join");
  };

  const handleSubmit = async (event: React.FormEvent) => {
    event.preventDefault();
    setError(null);
    setSubmitting(true);
    const result = await login(phone);
    if (result.notFound) {
      setSubmitting(false);
      openRegister(true);
      return;
    }
    if (result.error) {
      setSubmitting(false);
      setError(result.error);
    }
  };

  const tall = mode === "join";

  return (
    <div className={tall ? "mp-login is-join is-tall" : "mp-login"}>
      <div className="mp-login-card">
        <div className="mp-login-head">
          <LanguageSwitcher className="mp-lang mp-login-lang" />
          <div className="mp-join-brand">
            <div className="mp-brand-mark" aria-hidden="true">
              <span>M</span>
            </div>
            <div className="mp-join-brand__text">
              <div className="mp-join-brand__name">Melos</div>
              <div className="mp-join-brand__sub">Member</div>
            </div>
          </div>
        </div>

        {mode === "login" ? (
          <>
            <div className="mp-login-hero">
              <p className="mp-page-sub mb-0">{t("login.subtitle")}</p>
            </div>
            <form onSubmit={handleSubmit}>
              {error && <div className="mp-error">{error}</div>}
              <div className="mp-field">
                <label htmlFor="member-phone">{t("login.phone")} *</label>
                <PhoneField
                  id="member-phone"
                  variant="portal"
                  placeholder={t("login.phonePlaceholder")}
                  value={phone}
                  onChange={setPhone}
                  required
                />
              </div>
              <div className="mp-login-actions">
                <button type="submit" className="mp-btn mp-btn-primary" disabled={submitting}>
                  {submitting ? (
                    <>
                      <span className="spinner-border spinner-border-sm" aria-hidden="true" />
                      {t("login.submitting")}
                    </>
                  ) : (
                    t("login.submit")
                  )}
                </button>
                <button
                  type="button"
                  className="mp-btn mp-btn-ghost"
                  disabled={submitting}
                  onClick={() => openRegister(false)}
                >
                  {t("login.register")}
                </button>
              </div>
            </form>
            <p className="text-muted text-center mb-0 mp-text-xs mp-login-note">{t("login.help")}</p>
          </>
        ) : (
          <MemberJoinWizard
            initialPhone={phone}
            unknownPhone={unknownPhone}
            onSignIn={() => {
              setError(null);
              setUnknownPhone(false);
              setMode("login");
            }}
          />
        )}
      </div>
    </div>
  );
};

export default MemberLogin;
