import React, { useEffect, useState } from "react";
import { useNavigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import {
  ArrowLeft,
  ArrowRight,
  Check,
  ClipboardList,
  HeartPulse,
  LogIn,
  ScrollText,
  UserPlus,
} from "lucide-react";
import { DateField, PhoneField } from "@/shared/ui";
import { nationalPhone, NATIONAL_LENGTH } from "@/shared/lib/phone";
import { useMemberSession } from "../session/useMemberSession";
import { checkPortalPhoneRegistered, isPortalPin, loadMemberSession, type WalkInHealth } from "../api";

const SYMPTOMS = ["chest", "breathing", "dizzy"] as const;
const YES_NO = ["chest", "breathing", "dizzy", "musculoskeletal", "medication", "exercise"] as const;
const NOTE_FOR = {
  chest: "chestNote",
  breathing: "breathingNote",
  dizzy: "dizzyNote",
  musculoskeletal: "musculoskeletalNote",
  medication: "medicationNote",
  exercise: "exerciseNote",
} as const;

const EMPTY_NOTES = {
  chestNote: "",
  breathingNote: "",
  dizzyNote: "",
  musculoskeletalNote: "",
  medicationNote: "",
  exerciseNote: "",
};

const needsNote = (key: (typeof YES_NO)[number], value: boolean | null) =>
  key === "exercise" ? value === false : value === true;

const EMPTY_HEALTH: Record<(typeof YES_NO)[number], boolean | null> = {
  chest: null,
  breathing: null,
  dizzy: null,
  musculoskeletal: null,
  medication: null,
  exercise: null,
};

const RULES = ["1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11", "12", "13", "14", "15"] as const;

interface MemberJoinWizardProps {
  initialPhone?: string;
  unknownPhone?: boolean;
  onWillFinish?: () => void;
  onComplete?: (firstName: string) => void;
  onFail?: () => void;
  onSignIn: () => void;
}

const MemberJoinWizard: React.FC<MemberJoinWizardProps> = ({
  initialPhone = "",
  unknownPhone = false,
  onWillFinish,
  onComplete,
  onFail,
  onSignIn,
}) => {
  const { t } = useTranslation("memberPortal");
  const { join } = useMemberSession();
  const navigate = useNavigate();
  const [step, setStep] = useState(0);
  const [firstName, setFirstName] = useState("");
  const [lastName, setLastName] = useState("");
  const [birthDate, setBirthDate] = useState("");
  // const [profession, setProfession] = useState("");
  const [address, setAddress] = useState("");
  const [area, setArea] = useState("");
  const [homePhone, setHomePhone] = useState("");
  const [email, setEmail] = useState("");
  const [phone, setPhone] = useState(initialPhone);
  const [pin, setPin] = useState("");
  const [pinConfirmation, setPinConfirmation] = useState("");
  const [health, setHealth] = useState(EMPTY_HEALTH);
  const [conditions, setConditions] = useState("");
  const [notes, setNotes] = useState(EMPTY_NOTES);
  const [hospital, setHospital] = useState("");
  const [otherNote, setOtherNote] = useState("");
  const [rules, setRules] = useState(false);
  const [declaration, setDeclaration] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [checkingPhone, setCheckingPhone] = useState(false);

  useEffect(() => {
    document.querySelector(".mp-login")?.scrollTo({ top: 0 });
  }, [step]);

  const setAnswer = (key: (typeof YES_NO)[number], value: boolean) => {
    setHealth((current) => ({ ...current, [key]: value }));
    if (!needsNote(key, value)) {
      setNotes((current) => ({ ...current, [NOTE_FOR[key]]: "" }));
    }
    setError(null);
  };

  const homePhoneReady =
    homePhone.trim() === "" || nationalPhone(homePhone).length === NATIONAL_LENGTH;

  const detailsReady =
    firstName.trim() !== "" &&
    lastName.trim() !== "" &&
    /^\d{4}-\d{2}-\d{2}$/.test(birthDate) &&
    nationalPhone(phone).length === NATIONAL_LENGTH &&
    homePhoneReady &&
    isPortalPin(pin) &&
    pin === pinConfirmation;

  const showError = (message: string) => {
    setError(message);
    window.setTimeout(() => {
      (document.querySelector(".mp-error") ?? document.querySelector(".mp-join-actions"))
        ?.scrollIntoView({ block: "center", behavior: "smooth" });
    }, 0);
  };

  const goNext = async () => {
    setError(null);
    if (step === 0) {
      if (!detailsReady || checkingPhone) return;
      if (!homePhoneReady) {
        showError(t("errors.invalidHomePhone"));
        return;
      }
      setCheckingPhone(true);
      const check = await checkPortalPhoneRegistered(phone);
      setCheckingPhone(false);
      if (check.error) {
        showError(check.error);
        return;
      }
      if (check.registered) {
        showError(t("errors.alreadyOnList"));
        return;
      }
      setStep(1);
      return;
    }
    if (step === 1) {
      if (YES_NO.some((key) => health[key] === null)) {
        showError(t("join.missingHealth"));
        return;
      }
      if (YES_NO.some((key) => needsNote(key, health[key]) && notes[NOTE_FOR[key]].trim() === "")) {
        showError(t("join.missingNote"));
        return;
      }
      setStep(2);
    }
  };

  const submit = async () => {
    setError(null);
    if (!rules || !declaration) {
      showError(t("join.missingConsent"));
      return;
    }
    const answers = health as Record<(typeof YES_NO)[number], boolean>;
    const payload: WalkInHealth = {
      conditions,
      chest: answers.chest,
      breathing: answers.breathing,
      dizzy: answers.dizzy,
      chestNote: notes.chestNote,
      breathingNote: notes.breathingNote,
      dizzyNote: notes.dizzyNote,
      cause: SYMPTOMS.map((key) => notes[NOTE_FOR[key]].trim()).filter(Boolean).join(" · "),
      musculoskeletal: answers.musculoskeletal,
      musculoskeletalNote: notes.musculoskeletalNote,
      medication: answers.medication,
      medicationNote: notes.medicationNote,
      hospital,
      exerciseAllowed: answers.exercise,
      exerciseNote: notes.exerciseNote,
      otherNote,
    };
    onWillFinish?.();
    setSubmitting(true);
    try {
      const err = await join({
        firstName,
        lastName,
        phone,
        birthDate,
        email,
        pin,
        pinConfirmation,
        // profession,
        address,
        area,
        homePhone: nationalPhone(homePhone),
        health: payload,
        consents: { rules, declaration, contact: declaration },
      });
      if (err) {
        onFail?.();
        setSubmitting(false);
        showError(err);
        if (
          err === t("errors.emailTaken") ||
          err === t("errors.alreadyOnList") ||
          err === t("errors.invalidPhone")
        ) {
          setStep(0);
        }
        return;
      }
      if (!loadMemberSession()) {
        onFail?.();
        setSubmitting(false);
        showError(t("errors.registerError"));
        return;
      }
      onComplete?.(firstName.trim());
      navigate("/member/app", { replace: true });
    } catch {
      onFail?.();
      setSubmitting(false);
      showError(t("errors.registerError"));
    }
  };

  return (
    <>
      <ol className="mp-steps" aria-label={t("join.stepsLabel")}>
        {(["details", "health", "terms"] as const).map((key, index) => (
          <li
            key={key}
            className={index === step ? "is-current" : index < step ? "is-done" : undefined}
            aria-current={index === step ? "step" : undefined}
          >
            <span className="mp-steps__n">
              {index < step ? <Check size={14} aria-hidden="true" /> : index + 1}
            </span>
            <span className="mp-steps__label">{t(`join.${key}`)}</span>
          </li>
        ))}
      </ol>

      {step === 0 && (
        <form
          onSubmit={(event) => {
            event.preventDefault();
            void goNext();
          }}
        >
          <h1 className="mp-join-title">
            <UserPlus size={20} aria-hidden="true" />
            {t("join.detailsTitle")}
          </h1>
          <p className="mp-join-lead">
            {unknownPhone ? t("join.unknownPhone") : t("join.detailsLead")}
          </p>
          <div className="mp-field-row">
            <div className="mp-field">
              <label htmlFor="join-first">{t("login.firstName")}</label>
              <input
                id="join-first"
                autoComplete="given-name"
                value={firstName}
                onChange={(event) => setFirstName(event.target.value)}
                required
              />
            </div>
            <div className="mp-field">
              <label htmlFor="join-last">{t("login.lastName")}</label>
              <input
                id="join-last"
                autoComplete="family-name"
                value={lastName}
                onChange={(event) => setLastName(event.target.value)}
                required
              />
            </div>

          </div>
          {/* <div className="mp-field">
            <label htmlFor="join-job">{t("join.profession")}</label>
            <input
              id="join-job"
              autoComplete="organization-title"
              value={profession}
              onChange={(event) => setProfession(event.target.value)}
            />
          </div> */}
          <div className="mp-field">
            <label htmlFor="join-address">{t("join.address")}</label>
            <input
              id="join-address"
              autoComplete="street-address"
              value={address}
              onChange={(event) => setAddress(event.target.value)}
            />
          </div>
          <div className="mp-field">
            <label htmlFor="join-area">{t("join.area")}</label>
            <input
              id="join-area"
              autoComplete="address-level2"
              value={area}
              onChange={(event) => setArea(event.target.value)}
            />
          </div>
          <div className="mp-field">
            <label htmlFor="join-home">{t("join.homePhone")}</label>
            <PhoneField
              id="join-home"
              variant="portal"
              placeholder={t("join.homePhonePlaceholder")}
              value={homePhone}
              onChange={(value) => {
                setHomePhone(value);
                setError(null);
              }}
            />
          </div>
          <div className="mp-field">
            <label htmlFor="join-phone">{t("join.mobile")} *</label>
            <PhoneField
              id="join-phone"
              variant="portal"
              placeholder={t("login.phonePlaceholder")}
              value={phone}
              onChange={(value) => {
                setPhone(value);
                setError(null);
              }}
              required
            />
          </div>
          <div className="mp-field">
            <label htmlFor="join-email">{t("login.email")}</label>
            <input
              id="join-email"
              type="email"
              inputMode="email"
              autoComplete="email"
              placeholder={t("login.emailPlaceholder")}
              value={email}
              onChange={(event) => setEmail(event.target.value)}
            />
          </div>
          <div className="mp-field">
            <label htmlFor="join-birth">{t("login.birthDate")}</label>
            <DateField
              id="join-birth"
              className=""
              max={new Date().toISOString().slice(0, 10)}
              value={birthDate}
              onChange={setBirthDate}
              required
            />
          </div>
          <p className="text-muted mp-text-xs">{t("join.pinLead")}</p>
          <div className="mp-field-row">
            <div className="mp-field">
              <label htmlFor="join-pin">{t("join.pin")} *</label>
              <input
                id="join-pin"
                className="mp-pin-input"
                type="password"
                inputMode="numeric"
                autoComplete="new-password"
                maxLength={4}
                pattern="\d{4}"
                placeholder="••••"
                value={pin}
                onChange={(event) => {
                  setPin(event.target.value.replace(/\D/g, "").slice(0, 4));
                  setError(null);
                }}
                required
              />
            </div>
            <div className="mp-field">
              <label htmlFor="join-pin-confirm">{t("join.confirmPin")} *</label>
              <input
                id="join-pin-confirm"
                className="mp-pin-input"
                type="password"
                inputMode="numeric"
                autoComplete="new-password"
                maxLength={4}
                pattern="\d{4}"
                placeholder="••••"
                value={pinConfirmation}
                onChange={(event) => {
                  setPinConfirmation(event.target.value.replace(/\D/g, "").slice(0, 4));
                  setError(null);
                }}
                required
              />
            </div>
          </div>
          {error && <div className="mp-error" role="alert">{error}</div>}
          <button type="submit" className="mp-btn mp-btn-primary" disabled={!detailsReady || checkingPhone}>
            {checkingPhone ? (
              <>
                <span className="spinner-border spinner-border-sm" aria-hidden="true" />
                {t("join.checking")}
              </>
            ) : (
              <>
                {t("join.next")}
                <ArrowRight size={16} />
              </>
            )}
          </button>
        </form>
      )}

      {step === 1 && (
        <div>
          <h1 className="mp-join-title">
            <HeartPulse size={20} aria-hidden="true" />
            {t("join.healthTitle")}
          </h1>
          <p className="mp-join-lead">{t("join.healthLead")}</p>
          <div className="mp-field">
            <label htmlFor="join-conditions">{t("join.conditions")}</label>
            <textarea
              id="join-conditions"
              className="mp-area"
              rows={3}
              maxLength={1000}
              placeholder={t("join.conditionsPlaceholder")}
              value={conditions}
              onChange={(event) => setConditions(event.target.value)}
            />
          </div>
          <p className="mp-join-kicker">{t("join.symptoms")}</p>
          {SYMPTOMS.map((key) => (
            <YesNo
              key={key}
              id={key}
              label={t(`join.questions.${key}`)}
              value={health[key]}
              yes={t("join.yes")}
              no={t("join.no")}
              onChange={(value) => setAnswer(key, value)}
              note={
                needsNote(key, health[key])
                  ? {
                      label: t("join.note"),
                      placeholder: t("join.notePlaceholder"),
                      value: notes[NOTE_FOR[key]],
                      onChange: (value) =>
                        setNotes((current) => ({ ...current, [NOTE_FOR[key]]: value })),
                    }
                  : undefined
              }
            />
          ))}
          <YesNo
            id="musculoskeletal"
            label={t("join.questions.musculoskeletal")}
            value={health.musculoskeletal}
            yes={t("join.yes")}
            no={t("join.no")}
            onChange={(value) => setAnswer("musculoskeletal", value)}
            note={
              needsNote("musculoskeletal", health.musculoskeletal)
                ? {
                    label: t("join.note"),
                    placeholder: t("join.notePlaceholder"),
                    value: notes.musculoskeletalNote,
                    onChange: (value) =>
                      setNotes((current) => ({ ...current, musculoskeletalNote: value })),
                  }
                : undefined
            }
          />
          <YesNo
            id="medication"
            label={t("join.questions.medication")}
            value={health.medication}
            yes={t("join.yes")}
            no={t("join.no")}
            onChange={(value) => setAnswer("medication", value)}
            note={
              needsNote("medication", health.medication)
                ? {
                    label: t("join.medicationNote"),
                    placeholder: t("join.medicationPlaceholder"),
                    value: notes.medicationNote,
                    onChange: (value) =>
                      setNotes((current) => ({ ...current, medicationNote: value })),
                  }
                : undefined
            }
          />
          <div className="mp-field">
            <label htmlFor="join-hospital">{t("join.hospital")}</label>
            <textarea
              id="join-hospital"
              className="mp-area"
              rows={3}
              maxLength={1000}
              placeholder={t("join.hospitalPlaceholder")}
              value={hospital}
              onChange={(event) => setHospital(event.target.value)}
            />
          </div>
          <YesNo
            id="exercise"
            label={t("join.questions.exercise")}
            value={health.exercise}
            yes={t("join.yes")}
            no={t("join.no")}
            onChange={(value) => setAnswer("exercise", value)}
            note={
              needsNote("exercise", health.exercise)
                ? {
                    label: t("join.exerciseNote"),
                    placeholder: t("join.notePlaceholder"),
                    value: notes.exerciseNote,
                    onChange: (value) =>
                      setNotes((current) => ({ ...current, exerciseNote: value })),
                  }
                : undefined
            }
          />
          <div className="mp-field">
            <label htmlFor="join-other">{t("join.otherNote")}</label>
            <textarea
              id="join-other"
              className="mp-area"
              rows={3}
              maxLength={1000}
              placeholder={t("join.otherNotePlaceholder")}
              value={otherNote}
              onChange={(event) => setOtherNote(event.target.value)}
            />
          </div>
          {error && <div className="mp-error" role="alert">{error}</div>}
          <div className="mp-join-actions">
            <button type="button" className="mp-btn mp-btn-ghost" onClick={() => setStep(0)}>
              <ArrowLeft size={16} />
              {t("join.back")}
            </button>
            <button type="button" className="mp-btn mp-btn-primary" onClick={() => void goNext()}>
              {t("join.next")}
              <ArrowRight size={16} />
            </button>
          </div>
        </div>
      )}

      {step === 2 && (
        <div>
          <h1 className="mp-join-title">
            <ScrollText size={20} aria-hidden="true" />
            {t("join.termsTitle")}
          </h1>
          <p className="mp-join-lead">{t("join.termsLead")}</p>
          <h2 className="mp-rules-title mp-icon-title">
            <ClipboardList size={16} aria-hidden="true" />
            {t("join.rulesTitle")}
          </h2>
          <ol className="mp-rules">
            {RULES.map((number) => (
              <li key={number}>{t(`join.rules.${number}`)}</li>
            ))}
          </ol>
          <Agreement checked={rules} onChange={setRules} body={t("join.agreements.rules")} />
          <h2 className="mp-rules-title">{t("join.agreements.declarationTitle")}</h2>
          <p className="mp-declaration">{t("join.agreements.declarationBody")}</p>
          <Agreement checked={declaration} onChange={setDeclaration} body={t("join.agreements.declaration")} />
          {error && <div className="mp-error" role="alert">{error}</div>}
          <div className="mp-join-actions">
            <button type="button" className="mp-btn mp-btn-ghost" onClick={() => setStep(1)} disabled={submitting}>
              <ArrowLeft size={16} />
              {t("join.back")}
            </button>
            <button type="button" className="mp-btn mp-btn-primary" onClick={() => void submit()} disabled={submitting}>
              {submitting ? (
                <>
                  <span className="spinner-border spinner-border-sm" aria-hidden="true" />
                  {t("join.submitting")}
                </>
              ) : (
                <>
                  <UserPlus size={16} />
                  {t("join.submit")}
                </>
              )}
            </button>
          </div>
        </div>
      )}

      <button type="button" className="mp-join-switch" onClick={onSignIn}>
        <LogIn size={15} />
        {t("join.signIn")}
      </button>
    </>
  );
};

const YesNo: React.FC<{
  id: string;
  label: string;
  value: boolean | null;
  yes: string;
  no: string;
  onChange: (value: boolean) => void;
  note?: {
    label: string;
    placeholder: string;
    value: string;
    onChange: (value: string) => void;
  };
}> = ({ id, label, value, yes, no, onChange, note }) => (
  <div className="mp-ask">
    <p id={`ask-${id}`}>{label}</p>
    <div className="mp-choice" role="group" aria-labelledby={`ask-${id}`}>
      <button type="button" className={value === true ? "is-on" : undefined} aria-pressed={value === true} onClick={() => onChange(true)}>
        {yes}
      </button>
      <button type="button" className={value === false ? "is-on" : undefined} aria-pressed={value === false} onClick={() => onChange(false)}>
        {no}
      </button>
    </div>
    {note && (
      <div className="mp-field mp-ask-note">
        <label htmlFor={`join-note-${id}`}>{note.label}</label>
        <textarea
          id={`join-note-${id}`}
          className="mp-area"
          rows={3}
          maxLength={500}
          placeholder={note.placeholder}
          value={note.value}
          onChange={(event) => note.onChange(event.target.value)}
        />
      </div>
    )}
  </div>
);

const Agreement: React.FC<{
  checked: boolean;
  onChange: (value: boolean) => void;
  body: string;
}> = ({ checked, onChange, body }) => (
  <label className={checked ? "mp-agree is-on" : "mp-agree"}>
    <input type="checkbox" checked={checked} onChange={(event) => onChange(event.target.checked)} />
    <span>
      <strong>{body}</strong>
    </span>
  </label>
);

export default MemberJoinWizard;
