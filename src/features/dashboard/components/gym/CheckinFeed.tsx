import React, { useMemo, useState } from "react";
import { surnameFirst } from "@/shared/lib/personName";
import { useNavigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { DoorOpen, QrCode, Hand } from "lucide-react";
import { DayNav, ImageModal, LinkButton, PanelCard, StatusBadge } from "@/shared/ui";
import type { EntranceLog } from "@/features/attendance";
import { MemberAvatar, useMembers } from "@/features/members";
import { dayMonth, formatTime, weekdayShort } from "../../lib/format";
import { addDays, sameDay, startOfDay } from "../../lib/analytics";
import DashboardEmpty from "../DashboardEmpty";

/** Check-ins for one day, newest first. The day steps back the same way as peak hours. */
const CheckinFeed: React.FC<{
  logs: EntranceLog[];
  maxDays?: number;
  offset?: number;
  onOffsetChange?: (offset: number) => void;
}> = ({
  logs,
  maxDays = 60,
  offset: offsetProp,
  onOffsetChange,
}) => {
  const navigate = useNavigate();
  const { t } = useTranslation(["dashboard", "members"]);
  const { members } = useMembers();
  const [photoPreview, setPhotoPreview] = useState<string | null>(null);
  const photoById = useMemo(() => {
    const map = new Map<number, string | undefined>();
    for (const member of members) map.set(member.id, member.photo_url);
    return map;
  }, [members]);
  const [internalOffset, setInternalOffset] = useState(0);
  const offset = offsetProp ?? internalOffset;
  const setOffset = onOffsetChange ?? setInternalOffset;
  const today = offset === 0;
  const day = addDays(startOfDay(new Date()), -offset);
  const dayLogs = logs
    .filter((log) => sameDay(new Date(log.timestamp), day))
    .sort((a, b) => b.timestamp.localeCompare(a.timestamp));
  const label =
    offset === 0
      ? t("trainer.schedule.today")
      : offset === 1
        ? t("trainer.peak.yesterday")
        : `${weekdayShort(day)} ${dayMonth(day)}`;

  return (
    <PanelCard
      title={
        <span className="d-inline-flex align-items-center gap-2">
          {today && <span className="km-live-dot" />}
          {t("trainer.checkins.title")}
        </span>
      }
      badge={
        <span className="km-chip km-chip--brand">
          {today
            ? t("trainer.checkins.today", { count: dayLogs.length })
            : t("trainer.checkins.count", { count: dayLogs.length })}
        </span>
      }
      action={
        <span className="d-inline-flex align-items-center gap-2">
          <DayNav
            offset={offset}
            max={maxDays}
            label={label}
            groupLabel={t("trainer.peak.day")}
            olderLabel={t("trainer.peak.older")}
            newerLabel={t("trainer.peak.newer")}
            onChange={setOffset}
          />
          <LinkButton onClick={() => navigate("/attendance")}>{t("all")}</LinkButton>
        </span>
      }
      className="km-dash-panel"
      bodyClassName="p-0 km-dash-scroll"
    >
      {dayLogs.length === 0 ? (
        <DashboardEmpty
          icon={<DoorOpen size={22} className="mb-1 opacity-50" />}
          text={today ? t("trainer.checkins.empty") : t("trainer.checkins.emptyDay")}
        />
      ) : (
        dayLogs.map((log) => (
          <div
            key={log.id}
            role="button"
            tabIndex={0}
            className="km-feed__row km-checkin-row"
            onClick={() => {
              if (log.memberId) navigate(`/members/${log.memberId}`);
            }}
            onKeyDown={(event) => {
              if (event.key !== "Enter" && event.key !== " ") return;
              event.preventDefault();
              if (log.memberId) navigate(`/members/${log.memberId}`);
            }}
          >
            <MemberAvatar
              size="sm"
              member={{
                id: log.memberId,
                name: log.memberName,
                photo_url: photoById.get(log.memberId),
              }}
              onPhotoClick={setPhotoPreview}
            />
            <span className="km-feed__time">{formatTime(new Date(log.timestamp))}</span>
            <span className="km-feed__name text-truncate">{surnameFirst(log.memberName)}</span>
            <span className="km-feed__icon">
              {log.entranceType === "qr_scan" ? <QrCode size={11} /> : <Hand size={11} />}
            </span>
            <StatusBadge status={log.validationStatus} showDot={false} />
          </div>
        ))
      )}
      {photoPreview && (
        <ImageModal
          title={t("members:fields.photo")}
          src={photoPreview}
          alt={t("members:fields.photo")}
          onClose={() => setPhotoPreview(null)}
        />
      )}
    </PanelCard>
  );
};

export default CheckinFeed;
