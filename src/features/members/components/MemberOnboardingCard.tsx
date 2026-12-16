import { useTranslation } from "react-i18next";
import type { Member } from "../types";

const HEALTH = ["chest", "breathing", "dizzy", "musculoskeletal", "medication", "exercise_allowed"] as const;
const NOTES = ["conditions", "cause", "medication_note", "hospital", "other_note"] as const;
const CONSENTS = ["rules", "declaration", "contact"] as const;

const flag = (value: unknown): boolean | null => (typeof value === "boolean" ? value : null);

/** Health answers and consents captured when the member registered from the reception QR. */
const MemberOnboardingCard: React.FC<{ member: Member }> = ({ member }) => {
  const { t } = useTranslation("members");
  const health = member.onboarding?.health;
  const consents = member.onboarding?.consents;
  if (!health && !consents) return null;

  const accepted = typeof consents?.accepted_at === "string" ? consents.accepted_at.slice(0, 10) : "";

  return (
    <div className="card border-0 shadow-sm mt-3">
      <div className="card-body">
        <h2 className="h6 text-uppercase fw-bold mb-3">{t("onboarding.title")}</h2>
        {health && (
          <>
            <div className="text-uppercase text-muted small fw-bold mb-2">{t("onboarding.health")}</div>
            <div className="row g-2 mb-3">
              {HEALTH.map((key) => {
                const value = flag(health[key]);
                if (value === null) return null;
                return (
                  <div className="col-6 col-md-4" key={key}>
                    <div className="text-muted small">{t(`onboarding.${key}`)}</div>
                    <div className="fw-semibold">{value ? t("onboarding.yes") : t("onboarding.no")}</div>
                  </div>
                );
              })}
              {NOTES.map((key) => {
                const value = health[key];
                if (typeof value !== "string" || value.trim() === "") return null;
                return (
                  <div className="col-12" key={key}>
                    <div className="text-muted small">{t(`onboarding.${key}`)}</div>
                    <div className="fw-semibold">{value}</div>
                  </div>
                );
              })}
            </div>
          </>
        )}
        {consents && (
          <>
            <div className="text-uppercase text-muted small fw-bold mb-2">
              {t("onboarding.consents")}
              {accepted ? ` · ${accepted}` : ""}
            </div>
            <div className="row g-2">
              {CONSENTS.map((key) => {
                const value = flag(consents[key]);
                if (value === null) return null;
                return (
                  <div className="col-6 col-md-3" key={key}>
                    <div className="text-muted small">{t(`onboarding.${key}`)}</div>
                    <div className="fw-semibold">{value ? t("onboarding.yes") : t("onboarding.no")}</div>
                  </div>
                );
              })}
            </div>
          </>
        )}
      </div>
    </div>
  );
};

export default MemberOnboardingCard;
