import React, { useEffect, useState } from "react";
import { Navigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import {
  ArrowLeft,
  ArrowRight,
  KeyRound,
  LogIn,
  Phone,
  UserPlus,
} from "lucide-react";
import { LanguageSwitcher, MelosMark, PhoneField } from "@/shared/ui";
import InstallAppButton from "../components/InstallAppButton";
import InstallGate from "../components/InstallGate";
import { useInstallOffer } from "../pwa/useInstallOffer";
import MemberJoinWizard from "../components/MemberJoinWizard";
import MemberWait from "../components/MemberWait";
import { useMemberSession } from "../session/useMemberSession";
import {
  checkPortalPhoneRegistered,
  fetchPortalAuthConfig,
  isPortalPin,
  loadMemberSession,
  requestMemberOtp,
} from "../api";
import "../styles/memberPortal.scss";

type LoginStep = "phone" | "pin" | "setup" | "otp";

function pinDigits(value: string): string {
  return value.replace(/\D/g, "").slice(0, 4);
}

function otpDigits(value: string): string {
  return value.replace(/\D/g, "").slice(0, 6);
}

const MemberLogin: React.FC = () => {
  const { t } = useTranslation("memberPortal");
  const { session, login, loginWithOtp, setupPin, loading } = useMemberSession();
  const { visible: installVisible, gate: installGate } = useInstallOffer();
  const [mode, setMode] = useState<"join" | "login">("login");
  const [step, setStep] = useState<LoginStep>("phone");
  const [phone, setPhone] = useState("");
  const [pin, setPin] = useState("");
  const [pinConfirmation, setPinConfirmation] = useState("");
  const [otp, setOtp] = useState("");
  const [phoneOtp, setPhoneOtp] = useState(false);
  const [unknownPhone, setUnknownPhone] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    void fetchPortalAuthConfig().then((config) => setPhoneOtp(config.phoneOtp));
  }, []);

  if (loading) {
    return <MemberWait screen />;
  }

  if (session || loadMemberSession()) {
    return <Navigate to="/member/app" replace />;
  }

  if (installGate) {
    return <InstallGate />;
  }

  const openRegister = (fromUnknownPhone: boolean) => {
    setError(null);
    setUnknownPhone(fromUnknownPhone);
    setMode("join");
  };

  const resetPinFields = () => {
    setPin("");
    setPinConfirmation("");
  };

  const sendOtp = async () => {
    const result = await requestMemberOtp(phone);
    if (result.error) {
      setError(result.error);
      return false;
    }
    setOtp("");
    setStep("otp");
    return true;
  };

  const handlePhoneSubmit = async (event: React.FormEvent) => {
    event.preventDefault();
    setError(null);
    setSubmitting(true);
    const check = await checkPortalPhoneRegistered(phone);
    if (check.error) {
      setSubmitting(false);
      setError(check.error);
      return;
    }
    if (!check.registered) {
      setSubmitting(false);
      openRegister(true);
      return;
    }
    if (phoneOtp) {
      await sendOtp();
      setSubmitting(false);
      return;
    }
    setSubmitting(false);
    resetPinFields();
    setStep(check.hasPin ? "pin" : "setup");
  };

  const handleOtpSubmit = async (event: React.FormEvent) => {
    event.preventDefault();
    setError(null);
    if (!/^\d{6}$/.test(otp)) {
      setError(t("errors.otpInvalid"));
      return;
    }
    setSubmitting(true);
    const result = await loginWithOtp(phone, otp);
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

  const handlePinSubmit = async (event: React.FormEvent) => {
    event.preventDefault();
    setError(null);
    if (!isPortalPin(pin)) {
      setError(t("errors.pinInvalid"));
      return;
    }
    setSubmitting(true);
    const result = await login(phone, pin);
    if (result.needsPinSetup) {
      setSubmitting(false);
      resetPinFields();
      setStep("setup");
      return;
    }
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

  const handleSetupSubmit = async (event: React.FormEvent) => {
    event.preventDefault();
    setError(null);
    if (!isPortalPin(pin) || pin !== pinConfirmation) {
      setError(pin !== pinConfirmation ? t("errors.pinMismatch") : t("errors.pinInvalid"));
      return;
    }
    setSubmitting(true);
    const result = await setupPin(phone, pin, pinConfirmation);
    if (result.error) {
      setSubmitting(false);
      setError(result.error);
      if (result.error === t("errors.pinAlreadySet")) {
        resetPinFields();
        setStep("pin");
      }
    }
  };

  const tall = mode === "join";
  const subtitle =
    step === "phone"
      ? t("login.subtitle")
      : step === "setup"
        ? t("login.setupSubtitle")
        : step === "otp"
          ? t("login.otpSubtitle")
          : t("login.pinSubtitle");

  return (
    <div
      className={[
        "mp-login",
        tall ? "is-join is-tall" : "",
        installVisible ? "is-install" : "",
      ]
        .filter(Boolean)
        .join(" ")}
    >
      <div className="mp-login-card">
        <div className="mp-login-head">
          <LanguageSwitcher className="mp-lang mp-login-lang" />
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

        {installVisible && (
          <div className="mp-login-install is-first">
            <InstallAppButton />
          </div>
        )}

        {mode === "login" ? (
          <>
            <div className="mp-login-hero">
              <p className="mp-page-sub mb-0">{subtitle}</p>
            </div>
            {step === "phone" ? (
              <form onSubmit={handlePhoneSubmit}>
                {error && <div className="mp-error">{error}</div>}
                <div className="mp-field">
                  <label htmlFor="member-phone" className="mp-icon-label">
                    <Phone size={13} aria-hidden="true" />
                    {t("login.phone")} *
                  </label>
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
                        {t("login.checking")}
                      </>
                    ) : (
                      <>
                        {t("login.continue")}
                        <ArrowRight size={16} />
                      </>
                    )}
                  </button>
                  <button
                    type="button"
                    className="mp-btn mp-btn-ghost"
                    disabled={submitting}
                    onClick={() => openRegister(false)}
                  >
                    <UserPlus size={16} />
                    {t("login.register")}
                  </button>
                </div>
              </form>
            ) : step === "otp" ? (
              <form onSubmit={handleOtpSubmit}>
                {error && <div className="mp-error">{error}</div>}
                <div className="mp-field">
                  <label htmlFor="member-otp" className="mp-icon-label">
                    <KeyRound size={13} aria-hidden="true" />
                    {t("login.otp")} *
                  </label>
                  <input
                    id="member-otp"
                    className="mp-pin-input"
                    type="text"
                    inputMode="numeric"
                    autoComplete="one-time-code"
                    maxLength={6}
                    pattern="\d{6}"
                    placeholder="••••••"
                    value={otp}
                    onChange={(event) => setOtp(otpDigits(event.target.value))}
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
                      <>
                        <LogIn size={16} />
                        {t("login.submit")}
                      </>
                    )}
                  </button>
                  <button
                    type="button"
                    className="mp-btn mp-btn-ghost"
                    disabled={submitting}
                    onClick={() => {
                      setError(null);
                      setSubmitting(true);
                      void sendOtp().finally(() => setSubmitting(false));
                    }}
                  >
                    {t("login.resendOtp")}
                  </button>
                  <button
                    type="button"
                    className="mp-btn mp-btn-ghost"
                    disabled={submitting}
                    onClick={() => {
                      setError(null);
                      setOtp("");
                      setStep("phone");
                    }}
                  >
                    <ArrowLeft size={16} />
                    {t("login.backToPhone")}
                  </button>
                </div>
              </form>
            ) : (
              <form onSubmit={step === "setup" ? handleSetupSubmit : handlePinSubmit}>
                {error && <div className="mp-error">{error}</div>}
                <div className="mp-field">
                  <label htmlFor="member-pin" className="mp-icon-label">
                    <KeyRound size={13} aria-hidden="true" />
                    {step === "setup" ? t("login.choosePin") : t("login.pin")} *
                  </label>
                  <input
                    id="member-pin"
                    className="mp-pin-input"
                    type="password"
                    inputMode="numeric"
                    autoComplete={step === "setup" ? "new-password" : "one-time-code"}
                    maxLength={4}
                    pattern="\d{4}"
                    placeholder="••••"
                    value={pin}
                    onChange={(event) => setPin(pinDigits(event.target.value))}
                    required
                  />
                </div>
                {step === "setup" && (
                  <div className="mp-field">
                    <label htmlFor="member-pin-confirm" className="mp-icon-label">
                      <KeyRound size={13} aria-hidden="true" />
                      {t("login.confirmPin")} *
                    </label>
                    <input
                      id="member-pin-confirm"
                      className="mp-pin-input"
                      type="password"
                      inputMode="numeric"
                      autoComplete="new-password"
                      maxLength={4}
                      pattern="\d{4}"
                      placeholder="••••"
                      value={pinConfirmation}
                      onChange={(event) => setPinConfirmation(pinDigits(event.target.value))}
                      required
                    />
                  </div>
                )}
                <div className="mp-login-actions">
                  <button type="submit" className="mp-btn mp-btn-primary" disabled={submitting}>
                    {submitting ? (
                      <>
                        <span className="spinner-border spinner-border-sm" aria-hidden="true" />
                        {t("login.submitting")}
                      </>
                    ) : step === "setup" ? (
                      <>
                        <KeyRound size={16} />
                        {t("login.savePin")}
                      </>
                    ) : (
                      <>
                        <LogIn size={16} />
                        {t("login.submit")}
                      </>
                    )}
                  </button>
                  <button
                    type="button"
                    className="mp-btn mp-btn-ghost"
                    disabled={submitting}
                    onClick={() => {
                      setError(null);
                      resetPinFields();
                      setStep("phone");
                    }}
                  >
                    <ArrowLeft size={16} />
                    {t("login.backToPhone")}
                  </button>
                </div>
              </form>
            )}
            <p className="text-muted text-center mb-0 mp-text-xs mp-login-note">
              {step === "phone"
                ? t("login.help")
                : step === "otp"
                  ? t("login.otpHelp")
                  : t("login.pinHelp")}
            </p>
          </>
        ) : (
          <MemberJoinWizard
            initialPhone={phone}
            unknownPhone={unknownPhone}
            onSignIn={() => {
              setError(null);
              setUnknownPhone(false);
              setMode("login");
              setStep("phone");
            }}
          />
        )}
      </div>
    </div>
  );
};

export default MemberLogin;
