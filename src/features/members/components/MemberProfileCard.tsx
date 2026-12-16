import React from "react";
import { useTranslation } from "react-i18next";
import { Camera, ImagePlus, Trash2, User, UserPlus } from "lucide-react";
import { StatusBadge } from "@/shared/ui";
import { ageInYears, daysUntil } from "@/shared/lib/date";
import { isSignupRequest, type Member } from "../types";

interface MemberProfileCardProps {
  member: Member;
  /** Name shown in the heading. Updates as the fields are typed. */
  displayName: string;
  photoSrc: string | null;
  packageLabel: string;
  /** DD/MM/YYYY. Drives the expiry tile and the days count. */
  expiryText: string;
  /** DD/MM/YYYY. Drives the age tile while the birth field is edited. */
  birthText: string;
  onViewPhoto: () => void;
  onTakePhoto: () => void;
  onPickPhoto: () => void;
  onRemovePhoto: () => void;
}

type Tone = "ok" | "soon" | "bad";

function daysTone(days: number | null): Tone | undefined {
  if (days == null) return undefined;
  if (days < 0) return "bad";
  if (days <= 3) return "soon";
  return "ok";
}

const MemberProfileCard: React.FC<MemberProfileCardProps> = ({
  member,
  displayName,
  photoSrc,
  packageLabel,
  expiryText,
  birthText,
  onViewPhoto,
  onTakePhoto,
  onPickPhoto,
  onRemovePhoto,
}) => {
  const { t } = useTranslation(["members", "common"]);
  const age = ageInYears(birthText);
  const days = daysUntil(expiryText);
  const tone = daysTone(days);

  const stats: { label: string; value: React.ReactNode; tone?: Tone }[] = [
    {
      label: t("fields.daysLeft"),
      value: days == null ? "—" : `${days} ${t("fields.daysUnit")}`,
      tone,
    },
    { label: t("fields.package"), value: packageLabel },
    { label: t("fields.expiry"), value: expiryText || "—" },
    {
      label: t("fields.age"),
      value: age == null ? "—" : `${age} ${t("fields.ageUnit")}`,
    },
  ];

  return (
    <div className="km-member__profile">
      <div className="km-member__identity">
        <div className="km-member__avatar">
          <button
            type="button"
            className="km-member__avatar-open"
            onClick={onViewPhoto}
            disabled={!photoSrc}
            aria-label={t("fields.photo")}
          >
            {photoSrc ? (
              <img src={photoSrc} alt="" className="km-member__photo" />
            ) : (
              <span className="km-member__photo-fallback">
                <User size={28} />
              </span>
            )}
          </button>
          <div className="km-member__avatar-tools">
            <button
              type="button"
              className="km-member__avatar-tool"
              onClick={onTakePhoto}
              aria-label={t("common:photo.take")}
              title={t("common:photo.take")}
            >
              <Camera size={14} />
            </button>
            <button
              type="button"
              className="km-member__avatar-tool"
              onClick={onPickPhoto}
              aria-label={t("common:photo.chooseFile")}
              title={t("common:photo.chooseFile")}
            >
              <ImagePlus size={14} />
            </button>
            <button
              type="button"
              className="km-member__avatar-tool is-remove"
              onClick={onRemovePhoto}
              disabled={!photoSrc}
              aria-label={t("common:actions.delete")}
              title={t("common:actions.delete")}
            >
              <Trash2 size={14} />
            </button>
          </div>
        </div>

        <div className="km-member__identity-copy">
          <h3 className="km-member__name">{displayName}</h3>
          <div className="d-flex align-items-center gap-2 mt-1">
            <StatusBadge status={member.status} />
            {isSignupRequest(member) && (
              <span
                className="text-warning"
                title={t("actions.signupRequest")}
                aria-label={t("actions.signupRequest")}
              >
                <UserPlus size={16} />
              </span>
            )}
          </div>
        </div>
      </div>

      <div className="km-member__kpis">
        {stats.map((stat) => (
          <div key={stat.label} className="km-member__stat">
            <div className="km-member__field-label">{stat.label}</div>
            <div className={`km-member__stat-value${stat.tone ? ` is-${stat.tone}` : ""}`}>
              {stat.value}
            </div>
          </div>
        ))}
      </div>
    </div>
  );
};

export default MemberProfileCard;
