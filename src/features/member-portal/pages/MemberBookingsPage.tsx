import React, { useCallback, useEffect, useState } from "react";
import { Bookmark, Clock3, History, User, X } from "lucide-react";
import { useTranslation } from "react-i18next";
import { formatClock, formatDate } from "@/shared/lib/date";
import { StatusBadge } from "@/shared/ui";
import { cancelPortalBooking, fetchPortalBookings } from "../api";
import type { Booking } from "@/features/bookings";
import { useMemberSession } from "../session/useMemberSession";
import MemberWait from "../components/MemberWait";
import MemberLoadError from "../components/MemberLoadError";
import { MemberCardTitle, MemberPageTitle } from "../components/MemberHeading";

const MemberBookings: React.FC = () => {
  const { t } = useTranslation(["memberPortal", "common"]);
  const { member } = useMemberSession();
  const [bookings, setBookings] = useState<Booking[]>([]);
  const [loading, setLoading] = useState(true);
  const [busyId, setBusyId] = useState<number | null>(null);
  const [loadError, setLoadError] = useState(false);

  const reload = useCallback(async () => {
    if (!member) return;
    setLoading(true);
    setLoadError(false);
    try {
      const data = await fetchPortalBookings(member.id);
      setBookings(
        data.sort(
          (a, b) =>
            new Date(a.startTime).getTime() - new Date(b.startTime).getTime(),
        ),
      );
    } catch {
      setBookings([]);
      setLoadError(true);
    } finally {
      setLoading(false);
    }
  }, [member]);

  useEffect(() => {
    reload();
  }, [reload]);

  const handleCancel = async (id: number) => {
    if (!member) return;
    if (!window.confirm(t("bookings.confirmCancel"))) return;
    setBusyId(id);
    await cancelPortalBooking(id);
    setBusyId(null);
    await reload();
  };

  const now = Date.now();
  const upcoming = bookings.filter(
    (b) => b.status !== "cancelled" && new Date(b.startTime).getTime() >= now,
  );
  const past = bookings.filter(
    (b) => b.status === "cancelled" || new Date(b.startTime).getTime() < now,
  );

  return (
    <div>
      <MemberPageTitle icon={Bookmark}>{t("bookings.title")}</MemberPageTitle>
      <p className="mp-page-sub">{t("bookings.subtitle")}</p>

      {loading ? (
        <MemberWait label={t("common:loading")} />
      ) : loadError ? (
        <MemberLoadError onRetry={() => void reload()} />
      ) : (
        <>
          <MemberCardTitle icon={Bookmark} className="mb-2">{t("bookings.upcoming")}</MemberCardTitle>
          {upcoming.length === 0 ? (
            <div className="mp-empty py-3">
              <Bookmark size={24} className="mb-2 opacity-50" />
              <div>{t("bookings.noUpcoming")}</div>
            </div>
          ) : (
            upcoming.map((b) => (
              <div key={b.id} className="mp-card">
                <div className="d-flex justify-content-between gap-2">
                  <div>
                    <div className="mp-card-title mb-1">{b.title}</div>
                    <div className="mp-session-time d-inline-flex align-items-center gap-1">
                      <Clock3 size={14} />
                      {`${formatDate(new Date(b.startTime))} ${formatClock(new Date(b.startTime))}`}
                    </div>
                    {b.instructor && (
                      <small className="text-muted d-flex align-items-center gap-1">
                        <User size={13} />
                        {t("bookings.instructor", { name: b.instructor })}
                      </small>
                    )}
                  </div>
                  <StatusBadge status={b.status} showDot={false} />
                </div>
                <button
                  type="button"
                  className="mp-btn mp-btn-danger mt-3"
                  disabled={busyId === b.id}
                  onClick={() => handleCancel(b.id)}
                >
                  <X size={16} />
                  {busyId === b.id
                    ? t("bookings.cancelling")
                    : t("bookings.cancel")}
                </button>
              </div>
            ))
          )}

          {past.length > 0 && (
            <>
              <MemberCardTitle icon={History} className="mb-2 mt-3">
                {t("bookings.history")}
              </MemberCardTitle>
              {past.slice(0, 10).map((b) => (
                <div key={b.id} className="mp-card">
                  <div className="d-flex justify-content-between gap-2">
                    <div>
                      <div className="fw-semibold">{b.title}</div>
                      <small className="text-muted d-inline-flex align-items-center gap-1">
                        <Clock3 size={13} />
                        {`${formatDate(new Date(b.startTime))} ${formatClock(new Date(b.startTime))}`}
                      </small>
                    </div>
                    <StatusBadge status={b.status} showDot={false} />
                  </div>
                </div>
              ))}
            </>
          )}
        </>
      )}
    </div>
  );
};

export default MemberBookings;
