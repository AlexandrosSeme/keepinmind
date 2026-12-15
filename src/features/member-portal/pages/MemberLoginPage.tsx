import React, { useState } from "react";
import { Navigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { LanguageSwitcher, PhoneField } from "@/shared/ui";
import InstallAppButton from "../components/InstallAppButton";
import { useMemberSession } from "../session/useMemberSession";
import "../styles/memberPortal.scss";

const MemberLogin: React.FC = () => {
  const { t } = useTranslation("memberPortal");
  const { session, login, join, loading } = useMemberSession();
  const [phone, setPhone] = useState("");
  const [firstName, setFirstName] = useState("");
  const [lastName, setLastName] = useState("");
  const [birthDate, setBirthDate] = useState("");
  const [email, setEmail] = useState("");
  const [joining, setJoining] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  if (!loading && session) {
    return <Navigate to="/member/app" replace />;
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setSubmitting(true);
    const err = await login(phone);
    setSubmitting(false);
    if (err) setError(err);
  };

  const handleJoin = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setSubmitting(true);
    const err = await join({ firstName, lastName, phone, birthDate, email });
    setSubmitting(false);
    if (err) setError(err);
  };

  return (
    <div className={joining ? "mp-login is-join" : "mp-login"}>
      <div className="mp-login-card">
        <LanguageSwitcher className="mp-lang mp-login-lang" />
        <div className="mp-login-hero">
          <div className="mp-brand-mark">
            <span>M</span>
          </div>
          <h1 className="mp-page-title mb-1">Melos Member</h1>
          <p className="mp-page-sub mb-0">{t("login.subtitle")}</p>
        </div>

        {joining ? (
          <form onSubmit={handleJoin}>
            {error && <div className="mp-error">{error}</div>}
            <div className="mp-field-row">
              <div className="mp-field">
                <label htmlFor="member-first-name">{t("login.firstName")}</label>
                <input
                  id="member-first-name"
                  autoComplete="given-name"
                  value={firstName}
                  onChange={(e) => setFirstName(e.target.value)}
                  required
                />
              </div>
              <div className="mp-field">
                <label htmlFor="member-last-name">{t("login.lastName")}</label>
                <input
                  id="member-last-name"
                  autoComplete="family-name"
                  value={lastName}
                  onChange={(e) => setLastName(e.target.value)}
                  required
                />
              </div>
            </div>
            <div className="mp-field">
              <label htmlFor="member-birth-date">{t("login.birthDate")}</label>
              <input
                id="member-birth-date"
                type="date"
                autoComplete="bday"
                max={new Date().toISOString().slice(0, 10)}
                value={birthDate}
                onChange={(e) => setBirthDate(e.target.value)}
                required
              />
            </div>
            <div className="mp-field">
              <label htmlFor="member-email">{t("login.email")}</label>
              <input
                id="member-email"
                type="email"
                autoComplete="email"
                inputMode="email"
                placeholder={t("login.emailPlaceholder")}
                value={email}
                onChange={(e) => setEmail(e.target.value)}
              />
            </div>
            <div className="mp-field">
              <label htmlFor="member-join-phone">{t("login.phone")} *</label>
              <PhoneField
                id="member-join-phone"
                variant="portal"
                placeholder={t("login.phonePlaceholder")}
                value={phone}
                onChange={setPhone}
                required
              />
            </div>
            <button type="submit" className="mp-btn mp-btn-primary" disabled={submitting}>
              {submitting ? t("login.joinSubmitting") : t("login.joinSubmit")}
            </button>
          </form>
        ) : (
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
            <button type="submit" className="mp-btn mp-btn-primary" disabled={submitting}>
              {submitting ? t("login.submitting") : t("login.submit")}
            </button>
          </form>
        )}

        <button
          type="button"
          className="mp-btn mp-btn-ghost mp-login-switch"
          onClick={() => {
            setJoining((value) => !value);
            setError(null);
          }}
        >
          {joining ? t("login.back") : t("login.notOnList")}
        </button>

        <p className="text-muted text-center mb-0 mp-text-xs mp-login-note">
          {t("login.help")}
        </p>
        <div className="mp-login-install">
          <InstallAppButton />
        </div>
      </div>
    </div>
  );
};

export default MemberLogin;
