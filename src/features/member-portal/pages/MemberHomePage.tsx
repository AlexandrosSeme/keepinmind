import React, { useEffect, useState } from "react";
import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import {
  Calendar,
  Megaphone,
  QrCode,
  Bookmark,
  AlertTriangle,
  Activity,
  CalendarClock,
  Package,
  CircleAlert,
  History,
} from "lucide-react";
import { StatusBadge } from "@/shared/ui";
import MemberWait from "../components/MemberWait";
import MemberLoadError from "../components/MemberLoadError";
import { formatClock, formatDate } from "@/shared/lib/date";
import {
  fetchPortalAnnouncements,
  fetchPortalBookings,
  fetchPortalDebt,
  fetchPortalGymContact,
  type PortalGymContact,
} from "../api";
import { announcementExcerpt, type Announcement } from "@/features/announcements";
import type { Booking } from "@/features/bookings";
import type { Debt } from "@/features/debts";
import { useMemberSession } from "../session/useMemberSession";
import { PORTAL_CLASSES_ENABLED } from "../features";
import { MemberCardTitle, MemberMetaLabel } from "../components/MemberHeading";
import GymContactCard from "../components/GymContactCard";
import InstallHomeBanner from "../components/InstallHomeBanner";
import { daysUntilExpiry } from "../lib/membership";

const MemberHome: React.FC = () => {
  const { t } = useTranslation("memberPortal");
  const { member, session } = useMemberSession();
  const [announcement, setAnnouncement] = useState<Announcement | null>(null);
  const [upcoming, setUpcoming] = useState<Booking[]>([]);
  const [debts, setDebts] = useState<Debt[]>([]);
  const [gym, setGym] = useState<PortalGymContact | null>(null);
  const [ready, setReady] = useState(false);
  const [loadError, setLoadError] = useState(false);
  const [reloadKey, setReloadKey] = useState(0);

  const memberId = member?.id;
  const memberStatus = member?.status;
  const memberPackage = member?.package;
  const memberPending = member?.awaitingApproval;
  const memberExpiry = member?.expiry;

  useEffect(() => {
    setReady(false);
    setDebts([]);
  }, [memberId]);

  useEffect(() => {
    const reload = () => setReloadKey((value) => value + 1);
    const onVisible = () => {
      if (document.visibilityState === "visible") reload();
    };
    window.addEventListener("focus", reload);
    document.addEventListener("visibilitychange", onVisible);
    return () => {
      window.removeEventListener("focus", reload);
      document.removeEventListener("visibilitychange", onVisible);
    };
  }, []);

  useEffect(() => {
    if (!memberId) return;
    let cancelled = false;
    setLoadError(false);
    (async () => {
      try {
        const [anns, books, d, contact] = await Promise.all([
          fetchPortalAnnouncements(),
          PORTAL_CLASSES_ENABLED
            ? fetchPortalBookings(memberId)
            : Promise.resolve([] as Booking[]),
          fetchPortalDebt(),
          fetchPortalGymContact(),
        ]);
        if (cancelled) return;
        setGym(contact);
        setAnnouncement(anns[0] || null);
        const now = Date.now();
        setUpcoming(
          PORTAL_CLASSES_ENABLED
            ? books
                .filter(
                  (b) =>
                    b.status !== "cancelled" &&
                    new Date(b.startTime).getTime() >= now,
                )
                .slice(0, 3)
            : [],
        );
        setDebts(d);
      } catch {
        if (cancelled) return;
        setAnnouncement(null);
        setUpcoming([]);
        setDebts([]);
        setGym(null);
        setLoadError(true);
      } finally {
        if (!cancelled) setReady(true);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [memberId, memberStatus, memberPackage, memberPending, memberExpiry, reloadKey]);

  if (!member || !session || !ready) return <MemberWait />;

  const firstName = (member.name || "").trim().split(/\s+/)[0] || member.name;
  const pending = Boolean(member.awaitingApproval);
  const daysLeft = daysUntilExpiry(member.expiry);
  const showExpiryWarning =
    !pending && member.status === "expiring_soon" && daysLeft !== null && daysLeft >= 0;

  return (
    <div className="mp-home">
      <h1 className="mp-page-title">
        {t("home.greeting", { name: firstName })}
      </h1>
      <p className="mp-page-sub">{t("home.subtitle")}</p>

      <InstallHomeBanner />

      <div className="mp-stat-row mp-stat-row--3">
        <div className="mp-stat mp-stat--status">
          <MemberMetaLabel icon={Activity}>{t("home.status")}</MemberMetaLabel>
          <div className="mt-2">
            <StatusBadge status={pending ? "pending_review" : member.status} />
          </div>
        </div>
        <div className="mp-stat">
          <MemberMetaLabel icon={CalendarClock}>{t("home.expiry")}</MemberMetaLabel>
          <div className="mp-stat-value mp-stat-value--sm">
            {member.expiry || "—"}
          </div>
        </div>
        <div className="mp-stat">
          <MemberMetaLabel icon={History}>{t("home.visits")}</MemberMetaLabel>
          <div className="mp-stat-value">
            {typeof member.visitsCount === "number" ? member.visitsCount : "—"}
          </div>
        </div>
      </div>

      {loadError && (
        <MemberLoadError onRetry={() => setReloadKey((value) => value + 1)} />
      )}

      {showExpiryWarning && (
        <div className="mp-card mp-card--warning mb-3">
          <p className="mb-0 mp-text-sm d-flex align-items-start gap-2">
            <CalendarClock size={16} className="flex-shrink-0 mt-1" />
            {daysLeft === 0
              ? t("home.expiringToday")
              : t("home.expiringSoon", { count: daysLeft })}
          </p>
        </div>
      )}

      {!pending && member.status === "expired" && (
        <div className="mp-card mp-card--danger mb-3">
          <p className="mb-0 text-muted mp-text-sm d-flex align-items-start gap-2">
            <CircleAlert size={16} className="flex-shrink-0 mt-1" />
            {t("home.noPackageNote")}
          </p>
        </div>
      )}

      <div className="mp-card">
        <MemberCardTitle icon={Package}>{t("home.package")}</MemberCardTitle>
        <div className="mp-value">
          {member.package || t("home.noPackage")}
        </div>
        {/* Physical cards are paused.
        {member.card_lost && (
          <div className="mt-2">
            <StatusBadge status="card_lost" />
          </div>
        )}
        */}
      </div>

      {debts.length > 0 && (
        <div className="mp-card mp-card--danger">
          <MemberCardTitle icon={AlertTriangle}>{t("home.debts")}</MemberCardTitle>
          {debts.map((d) => (
            <div key={d.id} className="mp-debt-row">
              <StatusBadge status={d.status} showDot={false} />
              <strong className="text-danger">€{d.amount}</strong>
            </div>
          ))}
          <small className="text-muted">{t("home.debtsHint")}</small>
        </div>
      )}

      {announcement && (
        <div className="mp-card">
          <MemberCardTitle icon={Megaphone}>{t("home.latestAnnouncement")}</MemberCardTitle>
          <Link
            to={`/member/app/announcements/${announcement.id}`}
            className="mp-news-home"
          >
            <div className="mp-value mb-1">{announcement.title}</div>
            <p className="text-muted mb-2 mp-text-sm">
              {announcementExcerpt(announcement.body)}
            </p>
          </Link>
          <Link to="/member/app/announcements" className="mp-btn mp-btn-ghost">
            <Megaphone size={16} />
            {t("home.allAnnouncements")}
          </Link>
        </div>
      )}

      {PORTAL_CLASSES_ENABLED ? (
        <div className="mp-card">
          <MemberCardTitle icon={Bookmark}>{t("home.upcomingBookings")}</MemberCardTitle>
          {upcoming.length === 0 ? (
            <div className="mp-empty py-3">{t("home.noBookings")}</div>
          ) : (
            upcoming.map((b) => (
              <div
                key={b.id}
                className="d-flex justify-content-between align-items-start mb-2 pb-2 border-bottom"
              >
                <div>
                  <div className="mp-value">{b.title}</div>
                  <div className="mp-session-time">
                    {`${formatDate(new Date(b.startTime))} ${formatClock(new Date(b.startTime))}`}
                  </div>
                </div>
                <span className="mp-chip">{b.type}</span>
              </div>
            ))
          )}
          <div className="mp-actions">
            <Link to="/member/app/schedule" className="mp-btn mp-btn-primary">
              <Calendar size={16} />
              {t("home.schedule")}
            </Link>
            {!pending && member.status !== "expired" && (
              <Link to="/member/app/qr" className="mp-btn mp-btn-ghost">
                <QrCode size={16} />
                {t("home.entryQr")}
              </Link>
            )}
          </div>
        </div>
      ) : (
        !pending &&
        member.status !== "expired" && (
          <div className="mp-actions">
            <Link to="/member/app/qr" className="mp-btn mp-btn-primary">
              <QrCode size={16} />
              {t("home.entryQr")}
            </Link>
          </div>
        )
      )}

      {gym && (
        <div className="mp-home-contact">
          <GymContactCard gym={gym} />
        </div>
      )}
    </div>
  );
};

export default MemberHome;
