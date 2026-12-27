import { useEffect, useRef, useState } from "react";
import { useTranslation } from "react-i18next";
import { FileText, Paperclip, Trash2 } from "lucide-react";
import { ImageModal } from "@/shared/ui";
import type { Member } from "../types";
import {
  deleteMedicalDocument,
  loadMedicalDocumentUrl,
  uploadMedicalDocument,
} from "../medicalDocumentApi";

const HEALTH = ["chest", "breathing", "dizzy", "musculoskeletal", "medication", "exercise_allowed"] as const;
const ANSWER_NOTES: Record<(typeof HEALTH)[number], string> = {
  chest: "chest_note",
  breathing: "breathing_note",
  dizzy: "dizzy_note",
  musculoskeletal: "musculoskeletal_note",
  medication: "medication_note",
  exercise_allowed: "exercise_note",
};
const NOTES = ["conditions", "cause", "hospital", "other_note"] as const;
const CONSENTS = ["rules", "declaration", "contact"] as const;

const flag = (value: unknown): boolean | null => (typeof value === "boolean" ? value : null);

/** Health answers, consents, and the doctor certificate for this member. */
const MemberOnboardingCard: React.FC<{
  member: Member;
  onDocumentChange: (pages: number) => void;
}> = ({ member, onDocumentChange }) => {
  const { t } = useTranslation("members");
  const health = member.onboarding?.health;
  const consents = member.onboarding?.consents;
  const inputRef = useRef<HTMLInputElement>(null);
  const [pages, setPages] = useState(member.medicalDocumentPages ?? 0);
  const [revision, setRevision] = useState(0);
  const [previews, setPreviews] = useState<string[]>([]);
  const [openPreview, setOpenPreview] = useState<number | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    setPages(member.medicalDocumentPages ?? 0);
  }, [member.id, member.medicalDocumentPages]);

  useEffect(() => {
    let cancelled = false;
    const urls: string[] = [];
    (async () => {
      const next: string[] = [];
      for (let page = 1; page <= pages; page += 1) {
        const url = await loadMedicalDocumentUrl(member.id, page, revision);
        if (url) {
          urls.push(url);
          next.push(url);
        }
      }
      if (!cancelled) setPreviews(next);
      else urls.forEach((url) => URL.revokeObjectURL(url));
    })();
    return () => {
      cancelled = true;
      urls.forEach((url) => URL.revokeObjectURL(url));
    };
  }, [member.id, pages, revision]);

  const accepted = typeof consents?.accepted_at === "string" ? consents.accepted_at.slice(0, 10) : "";

  const attach = async (file: File | undefined) => {
    if (!file) return;
    setBusy(true);
    setError(null);
    try {
      const count = await uploadMedicalDocument(member.id, file);
      setPages(count);
      setRevision((current) => current + 1);
      onDocumentChange(count);
    } catch {
      setError(t("onboarding.documentFailed"));
    } finally {
      setBusy(false);
      if (inputRef.current) inputRef.current.value = "";
    }
  };

  const remove = async () => {
    setBusy(true);
    setError(null);
    try {
      await deleteMedicalDocument(member.id);
      setPages(0);
      setRevision((current) => current + 1);
      onDocumentChange(0);
    } catch {
      setError(t("onboarding.documentFailed"));
    } finally {
      setBusy(false);
    }
  };

  const answer = (
    key: (typeof HEALTH)[number] | (typeof CONSENTS)[number],
    value: boolean,
    yesMeans: "ok" | "alert",
    note?: string,
  ) => {
    const tone = yesMeans === "ok" ? (value ? "ok" : "alert") : value ? "alert" : "calm";
    return (
      <div className={`km-member__answer is-${tone}${note ? " has-note" : ""}`} key={key}>
        <span>{t(`onboarding.${key}`)}</span>
        <strong>{value ? t("onboarding.yes") : t("onboarding.no")}</strong>
        {note ? <em>{note}</em> : null}
      </div>
    );
  };

  return (
    <div className="km-member__medical">
      <section className="km-member__medical-block">
        <h2>{t("onboarding.health")}</h2>
        {health ? (
          <>
            <div className="km-member__answers">
              {HEALTH.map((key) => {
                const value = flag(health[key]);
                if (value === null) return null;
                const noteKey = ANSWER_NOTES[key];
                const note = typeof health[noteKey] === "string" ? health[noteKey].trim() : "";
                return answer(key, value, key === "exercise_allowed" ? "ok" : "alert", note || undefined);
              })}
            </div>
            {NOTES.map((key) => {
              const value = health[key];
              if (typeof value !== "string" || value.trim() === "") return null;
              if (
                key === "cause" &&
                ["chest_note", "breathing_note", "dizzy_note"].some(
                  (noteKey) => typeof health[noteKey] === "string" && health[noteKey].trim() !== "",
                )
              ) {
                return null;
              }
              return (
                <p className="km-member__medical-note" key={key} title={value}>
                  <span>{t(`onboarding.${key}`)}</span>
                  {value}
                </p>
              );
            })}
          </>
        ) : (
          <p className="km-member__medical-empty">{t("onboarding.noHealth")}</p>
        )}
      </section>

      <section className="km-member__medical-block">
        <h2>
          {t("onboarding.consents")}
          {accepted ? <em>{accepted}</em> : null}
        </h2>
        {consents ? (
          <div className="km-member__answers">
            {CONSENTS.map((key) => {
              const value = flag(consents[key]);
              return value === null ? null : answer(key, value, "ok");
            })}
          </div>
        ) : (
          <p className="km-member__medical-empty">{t("onboarding.noConsents")}</p>
        )}
      </section>

      <section className="km-member__medical-block km-member__medical-doc">
        <div className="km-member__medical-doc-head">
          <h2>
            <FileText size={14} />
            {t("onboarding.document")}
          </h2>
          <div className="km-member__medical-doc-actions">
            <button
              type="button"
              className="btn btn-outline-secondary btn-sm"
              disabled={busy}
              onClick={() => inputRef.current?.click()}
            >
              <Paperclip size={13} className="me-1" />
              {pages > 0 ? t("onboarding.replaceDocument") : t("onboarding.attachDocument")}
            </button>
            {pages > 0 && (
              <button
                type="button"
                className="btn btn-outline-danger btn-sm"
                disabled={busy}
                aria-label={t("onboarding.removeDocument")}
                onClick={() => void remove()}
              >
                <Trash2 size={13} />
              </button>
            )}
          </div>
        </div>
        {error && <div className="alert alert-danger py-1 px-2 mb-0">{error}</div>}
        {previews.length > 0 ? (
          <div className="km-member__medical-pages">
            {previews.map((src, index) => (
              <button
                key={src}
                type="button"
                className="km-member__medical-page"
                onClick={() => setOpenPreview(index)}
              >
                <img src={src} alt={`${t("onboarding.document")} ${index + 1}`} />
              </button>
            ))}
          </div>
        ) : (
          <p className="km-member__medical-empty">{t("onboarding.noDocument")}</p>
        )}
        <input
          ref={inputRef}
          type="file"
          accept="application/pdf,image/jpeg,image/png,image/webp"
          className="d-none"
          onChange={(event) => void attach(event.target.files?.[0])}
        />
      </section>

      {openPreview != null && previews[openPreview] && (
        <ImageModal
          title={t("onboarding.document")}
          src={previews[openPreview]}
          alt={t("onboarding.document")}
          onClose={() => setOpenPreview(null)}
        />
      )}
    </div>
  );
};

export default MemberOnboardingCard;
