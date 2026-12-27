import { Suspense, useEffect } from "react";
import { NavLink, Outlet, Navigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import {
  Home,
  Megaphone,
  Calendar,
  Bookmark,
  QrCode,
  BarChart3,
  User,
} from "lucide-react";
import { LanguageSwitcher, MelosMark } from "@/shared/ui";
import InstallAppButton from "./InstallAppButton";
import MemberDeviceWait from "./MemberDeviceWait";
import MemberPendingNotice from "./MemberPendingNotice";
import MemberWait from "./MemberWait";
import { PortalUsbBridge } from "@/features/checkin";
import { useMemberSession } from "../session/useMemberSession";
import { loadMemberSession } from "../api";
import { PORTAL_CLASSES_ENABLED } from "../features";
import "../styles/memberPortal.scss";

const MemberLayout: React.FC = () => {
  const { t } = useTranslation("memberPortal");
  const { session, member, loading, refreshMember } = useMemberSession();

  useEffect(() => {
    if (!member?.awaitingDeviceApproval) return;
    const timer = window.setInterval(() => {
      void refreshMember();
    }, 4000);
    return () => window.clearInterval(timer);
  }, [member?.awaitingDeviceApproval, refreshMember]);

  if (loading) {
    return (
      <div className="mp-shell mp-shell--center">
        <MemberWait />
      </div>
    );
  }

  if (!session && !loadMemberSession()) {
    return <Navigate to="/member" replace />;
  }

  if (member?.awaitingDeviceApproval) {
    return <MemberDeviceWait />;
  }

  const nav = [
    {
      to: "/member/app",
      end: true,
      icon: <Home size={20} />,
      label: t("nav.home"),
    },
    {
      to: "/member/app/announcements",
      icon: <Megaphone size={20} />,
      label: t("nav.announcements"),
    },
    ...(PORTAL_CLASSES_ENABLED
      ? [
          {
            to: "/member/app/schedule",
            icon: <Calendar size={20} />,
            label: t("nav.schedule"),
          },
          {
            to: "/member/app/bookings",
            icon: <Bookmark size={20} />,
            label: t("nav.bookings"),
          },
        ]
      : []),
    { to: "/member/app/qr", icon: <QrCode size={20} />, label: t("nav.qr") },
    {
      to: "/member/app/reports",
      icon: <BarChart3 size={20} />,
      label: t("nav.reports"),
    },
    {
      to: "/member/app/profile",
      icon: <User size={20} />,
      label: t("nav.profile"),
    },
  ];

  return (
    <div className="mp-shell">
      <PortalUsbBridge />
      <header className="mp-top">
        <div className="mp-brand">
          <div className="mp-brand-mark">
            <MelosMark />
          </div>
          <div>
            <div className="mp-brand-name">Melos</div>
            <div className="mp-brand-sub">Member</div>
          </div>
        </div>
        <div className="mp-top-actions">
          <InstallAppButton variant="chip" />
          <LanguageSwitcher className="mp-lang" />
        </div>
      </header>

      <main className="mp-main">
        {member?.awaitingApproval && <MemberPendingNotice />}
        <Suspense fallback={<MemberWait />}>
          <Outlet />
        </Suspense>
      </main>

      <nav
        className="mp-nav"
        aria-label={t("nav.ariaLabel")}
        style={{ gridTemplateColumns: `repeat(${nav.length}, 1fr)` }}
      >
        {nav.map((item) => (
          <NavLink
            key={item.to}
            to={item.to}
            end={item.end}
            className={({ isActive }) =>
              `mp-nav-item${isActive ? " is-active" : ""}`
            }
          >
            {item.icon}
            <span>{item.label}</span>
          </NavLink>
        ))}
      </nav>
    </div>
  );
};

export default MemberLayout;
