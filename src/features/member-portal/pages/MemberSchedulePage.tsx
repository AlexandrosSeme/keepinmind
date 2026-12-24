import React, { useCallback, useEffect, useState } from "react";
import { Calendar, Check, Clock3, User } from "lucide-react";
import { useTranslation } from "react-i18next";
import { formatClock, formatDate } from "@/shared/lib/date";
import {
  fetchPortalBookings,
  fetchPortalSchedule,
  bookPortalSession,
} from "../api";
import type { Booking, ClassSession } from "@/features/bookings";
import { useMemberSession } from "../session/useMemberSession";
import MemberWait from "../components/MemberWait";
import MemberLoadError from "../components/MemberLoadError";
import { MemberPageTitle } from "../components/MemberHeading";

function buildDemoSessions(): ClassSession[] {
  const base = new Date();
  base.setMinutes(0, 0, 0);
  const mk = (
    dayOffset: number,
    hour: number,
    title: string,
    instructor: string,
  ) => {
    const start = new Date(base);
    start.setDate(start.getDate() + dayOffset);
    start.setHours(hour, 0, 0, 0);
    const end = new Date(start);
    end.setHours(hour + 1);
    return {
      key: `${title}|${start.toISOString()}`,
      title,
      type: "class" as const,
      startTime: start.toISOString(),
      endTime: end.toISOString(),
      instructor,
      maxParticipants: 12,
      bookedCount: 3,
      color: "#f5c400",
    };
  };
  return [
    mk(0, 18, "Boxing Class", "Νικος"),
    mk(1, 9, "Mobility", "Ελενη"),
    mk(1, 19, "Hyrox Prep", "Γιωργος"),
    mk(2, 18, "Muay Thai", "Νικος"),
    mk(3, 10, "Yoga Flow", "Μαρια"),
  ];
}

const MemberSchedule: React.FC = () => {
  const { t } = useTranslation("memberPortal");
  const { member } = useMemberSession();
  const [sessions, setSessions] = useState<ClassSession[]>([]);
  const [myBookings, setMyBookings] = useState<Booking[]>([]);
  const [loading, setLoading] = useState(true);
  const [busyKey, setBusyKey] = useState<string | null>(null);
  const [message, setMessage] = useState<{
    text: string;
    ok: boolean;
  } | null>(null);
  const [usingDemo, setUsingDemo] = useState(false);
  const [loadError, setLoadError] = useState(false);

  const reload = useCallback(async () => {
    if (!member) return;
    setLoading(true);
    setLoadError(false);
    try {
      const [sess, mine] = await Promise.all([
        fetchPortalSchedule(),
        fetchPortalBookings(member.id),
      ]);
      if (sess.length === 0) {
        setSessions(buildDemoSessions());
        setUsingDemo(true);
      } else {
        setSessions(sess);
        setUsingDemo(false);
      }
      setMyBookings(mine.filter((b) => b.status !== "cancelled"));
    } catch {
      setSessions([]);
      setMyBookings([]);
      setUsingDemo(false);
      setLoadError(true);
    } finally {
      setLoading(false);
    }
  }, [member]);

  useEffect(() => {
    reload();
  }, [reload]);

  const isBooked = (session: ClassSession) =>
    myBookings.some(
      (b) => b.title === session.title && b.startTime === session.startTime,
    );

  const handleBook = async (session: ClassSession) => {
    if (!member) return;
    if (usingDemo) {
      setMessage({ text: t("schedule.demoBookNotice"), ok: false });
      return;
    }
    if (member.awaitingApproval) {
      setMessage({ text: t("schedule.pending"), ok: false });
      return;
    }
    if (member.status === "expired") {
      setMessage({ text: t("schedule.expired"), ok: false });
      return;
    }
    const sessionId = session.templateId;
    if (!sessionId) return;
    setBusyKey(session.key);
    setMessage(null);
    const { error } = await bookPortalSession(sessionId);
    setBusyKey(null);
    if (error) {
      setMessage({ text: error, ok: false });
      return;
    }
    setMessage({ text: t("schedule.booked"), ok: true });
    await reload();
  };

  return (
    <div>
      <MemberPageTitle icon={Calendar}>{t("schedule.title")}</MemberPageTitle>
      <p className="mp-page-sub">{t("schedule.subtitle")}</p>

      {usingDemo && (
        <div className="mp-card mp-card--brand">
          <small>{t("schedule.demoBanner")}</small>
        </div>
      )}

      {message && (
        <div
          className={`mp-card ${
            message.ok ? "mp-card--success" : "mp-card--danger"
          }`}
        >
          {message.text}
        </div>
      )}

      {loading ? (
        <MemberWait label={t("schedule.loading")} />
      ) : loadError ? (
        <MemberLoadError onRetry={() => void reload()} />
      ) : sessions.length === 0 ? (
        <div className="mp-empty">
          <Calendar size={28} className="mb-2 opacity-50" />
          <div>{t("schedule.empty")}</div>
        </div>
      ) : (
        sessions.map((s) => {
          const booked = isBooked(s);
          const full =
            !!s.maxParticipants && s.bookedCount >= s.maxParticipants;
          return (
            <div key={s.key} className="mp-card">
              <div className="d-flex justify-content-between align-items-start gap-2">
                <div>
                  <div className="mp-card-title mb-1">{s.title}</div>
                  <div className="mp-session-time d-inline-flex align-items-center gap-1">
                    <Clock3 size={14} />
                    {`${formatDate(new Date(s.startTime))} ${formatClock(new Date(s.startTime))}`}
                    {" – "}
                    {formatClock(new Date(s.endTime))}
                  </div>
                  {s.instructor && (
                    <small className="text-muted d-flex align-items-center gap-1 mt-1">
                      <User size={13} />
                      {t("schedule.instructor", { name: s.instructor })}
                    </small>
                  )}
                  {s.maxParticipants && (
                    <small className="text-muted d-block">
                      {t("schedule.spots", {
                        booked: s.bookedCount,
                        max: s.maxParticipants,
                      })}
                    </small>
                  )}
                </div>
                <span className="mp-chip">{s.type}</span>
              </div>

              {booked ? (
                <button
                  type="button"
                  className="mp-btn mp-btn-ghost mt-3"
                  disabled
                >
                  <Check size={16} />
                  {t("schedule.alreadyBooked")}
                </button>
              ) : (
                <button
                  type="button"
                  className="mp-btn mp-btn-primary mt-3"
                  disabled={full || busyKey === s.key}
                  onClick={() => handleBook(s)}
                >
                  {full
                    ? t("schedule.full")
                    : busyKey === s.key
                      ? t("schedule.booking")
                      : t("schedule.book")}
                </button>
              )}
            </div>
          );
        })
      )}
    </div>
  );
};

export default MemberSchedule;
