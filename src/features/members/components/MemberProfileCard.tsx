import React from "react";
import { useTranslation } from "react-i18next";
import { User, UserPlus } from "lucide-react";
import { StatusBadge } from "@/shared/ui";
import { ageInYears, daysUntil } from "@/shared/lib/date";
import { nationalPhone } from "@/shared/lib/phone";
import { surnameFirst } from "@/shared/lib/personName";
import { stripAccents } from "@/shared/lib/text";
import { useMemberPhoto } from "../hooks/useMemberPhoto";
import { isSignupRequest, type Member } from "../types";

interface MemberProfileCardProps {
  member: Member;
  yearAttendance: number;
  onPhotoClick: () => void;
}

const MemberProfileCard: React.FC<MemberProfileCardProps> = ({
  member,
  yearAttendance,
  onPhotoClick,
}) => {
  const { t } = useTranslation("members");
  const photoSrc = useMemberPhoto(member.photo_url ? member.id : undefined);
  const age = ageInYears(member.dateBirth);
  const days = daysUntil(member.expiry);
  const daysTone =
    days == null ? undefined : days <= 0 ? "text-danger" : days <= 14 ? "text-warning" : undefined;
  const fields: { label: string; value: React.ReactNode; wide?: boolean }[] = [
    { label: t("fields.phone"), value: nationalPhone(member.phone) || "—" },
    {
      label: t("fields.email"),
      value: member.email ? stripAccents(member.email) : "—",
      wide: true,
    },
    {
      label: t("fields.age"),
      value: age == null ? "—" : `${age} ${t("fields.ageUnit")}`,
    },
    {
      label: t("fields.daysLeft"),
      value: days == null ? "—" : <span className={daysTone}>{`${days} ${t("fields.daysUnit")}`}</span>,
    },
    { label: t("fields.dateRegistered"), value: member.dateRegistered || "—" },
    { label: t("fields.packageStart"), value: member.packageStart || "—" },
    {
      label: t("fields.package"),
      value: member.package ? stripAccents(member.package) : t("fields.notSet"),
    },
    { label: t("fields.expiry"), value: member.expiry || "—" },
    { label: t("fields.yearAttendance"), value: yearAttendance },
  ];

  return (
    <div className="card border-0 shadow-sm">
      <div className="card-body p-3">
        <div className="km-member__profile">
          {photoSrc ? (
            <img
              src={photoSrc}
              alt={stripAccents(surnameFirst(member.name))}
              className="km-member__photo"
              onClick={onPhotoClick}
            />
          ) : (
            <div className="km-member__photo-fallback">
              <User size={36} />
            </div>
          )}

          <div className="flex-grow-1 min-w-0">
            <h3 className="km-member__name">{stripAccents(surnameFirst(member.name))}</h3>
            <div className="mb-2">
              <StatusBadge status={member.status} />
              {isSignupRequest(member) && (
                <span
                  className="ms-2 text-warning"
                  title={t("actions.signupRequest")}
                  aria-label={t("actions.signupRequest")}
                >
                  <UserPlus size={16} />
                </span>
              )}
              {/* Physical cards are paused.
              {member.card_lost && (
                <span className="ms-2">
                  <StatusBadge status="card_lost" />
                </span>
              )}
              */}
            </div>
            <div className="km-member__meta">
              {fields.map((field) => (
                <div key={field.label} className={field.wide ? "km-member__field--wide" : undefined}>
                  <div className="km-member__field-label">{field.label}</div>
                  <div className="km-member__field-value">{field.value}</div>
                </div>
              ))}
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};

export default MemberProfileCard;
