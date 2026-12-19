import React, { useRef, useState } from "react";
import { Navigate, useNavigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { Check } from "lucide-react";
import { LanguageSwitcher, PhoneField } from "@/shared/ui";
import InstallAppButton from "../components/InstallAppButton";
import MemberJoinWizard from "../components/MemberJoinWizard";
import MemberWait from "../components/MemberWait";
import { useMemberSession } from "../session/useMemberSession";
import "../styles/memberPortal.scss";

const MemberLogin: React.FC = () => {
  const { t } = useTranslation("memberPortal");
  const navigate = useNavigate();
  const { session, login, loading } = useMemberSession();
  const [mode, setMode] = useState<"join" | "login">("login");
  const [phone, setPhone] = useState("");
  const [unknownPhone, setUnknownPhone] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [welcome, setWelcome] = useState<string | null>(null);
  const holdInstall = useRef(false);

  if (loading) {
    return <MemberWait screen />;
  }

  if (session && !holdInstall.current) {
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

  const tall = mode === "join" && !welcome;

  return (
    <div className={tall ? "mp-login is-join is-tall" : "mp-login"}>
      <div className="mp-login-card">
        <div className={welcome ? "mp-login-head is-plain" : "mp-login-head"}>
          <LanguageSwitcher className="mp-lang mp-login-lang" />
          {!welcome && (
            <div className="mp-join-brand">
              <div className="mp-brand-mark" aria-hidden="true">
                <span>M</span>
              </div>
              <div className="mp-join-brand__text">
                <div className="mp-join-brand__name">Melos</div>
                <div className="mp-join-brand__sub">Member</div>
              </div>
            </div>
          )}
        </div>

        {welcome ? (
          <div className="mp-done">
            <div className="mp-done__mark" aria-hidden="true">
              <Check size={28} strokeWidth={2.5} />
            </div>
            <h1 className="mp-join-title">{t("join.doneTitle", { name: welcome })}</h1>
            <p className="mp-join-lead">{t("join.doneLead")}</p>
            <p className="mp-done__install">{t("join.doneInstall")}</p>
            <InstallAppButton />
            <button
              type="button"
              className="mp-btn mp-btn-ghost mp-done__continue"
              onClick={() => {
                holdInstall.current = false;
                navigate("/member/app");
              }}
            >
              {t("join.doneContinue")}
            </button>
          </div>
        ) : mode === "login" ? (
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
            onWillFinish={() => {
              holdInstall.current = true;
            }}
            onComplete={(name) => setWelcome(name)}
            onFail={() => {
              holdInstall.current = false;
            }}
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
