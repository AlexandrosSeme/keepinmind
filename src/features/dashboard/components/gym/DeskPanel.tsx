import React, { useEffect, useState } from "react";
import { useNavigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { LinkButton, PanelCard } from "@/shared/ui";
import { surnameFirst } from "@/shared/lib/personName";
import { isSignupRequest, type Member } from "@/features/members/types";
import {
  approveMemberPortalDevice,
  fetchPendingPortalDevices,
  type PendingPortalDevice,
} from "@/features/members/api";

interface DeskPanelProps {
  members: Member[];
  birthdays: { member: Member; days: number }[];
}

type DeskTab = "signups" | "devices" | "birthdays";

/** Reception card: pending portal signups, phones waiting for approval, and birthdays. */
const DeskPanel: React.FC<DeskPanelProps> = ({ members, birthdays }) => {
  const navigate = useNavigate();
  const { t } = useTranslation("dashboard");
  const signups = members.filter(isSignupRequest);
  const [tab, setTab] = useState<DeskTab>("signups");
  const [devices, setDevices] = useState<PendingPortalDevice[]>([]);
  const [approvingId, setApprovingId] = useState<number | null>(null);

  useEffect(() => {
    let cancelled = false;
    const load = async () => {
      const rows = await fetchPendingPortalDevices();
      if (!cancelled) setDevices(rows);
    };
    void load();
    const timer = window.setInterval(() => void load(), 8000);
    return () => {
      cancelled = true;
      window.clearInterval(timer);
    };
  }, []);

  const birthdayLabel = (days: number) => {
    if (days === 0) return t("trainer.desk.birthdayToday");
    if (days === 1) return t("trainer.desk.birthdayTomorrow");
    return t("trainer.desk.birthdayIn", { count: days });
  };

  return (
    <PanelCard
      title={t("trainer.desk.title")}
      badge={
        signups.length + devices.length > 0 ? (
          <span className="km-count-badge">{signups.length + devices.length}</span>
        ) : undefined
      }
      action={
        tab === "signups" && signups.length > 0 ? (
          <LinkButton onClick={() => navigate("/members?signups=1")}>{t("all")}</LinkButton>
        ) : undefined
      }
      className="km-dash-panel km-dash-desk"
      bodyClassName="p-0 d-flex flex-column min-h-0"
    >
      <div className="km-desk-tabs" role="tablist">
        <button
          type="button"
          role="tab"
          aria-selected={tab === "signups"}
          className={`km-desk-tabs__tab${tab === "signups" ? " is-active" : ""}`}
          onClick={() => setTab("signups")}
        >
          {t("trainer.desk.signupsTab")}
          <span>{signups.length}</span>
        </button>
        <button
          type="button"
          role="tab"
          aria-selected={tab === "devices"}
          className={`km-desk-tabs__tab${tab === "devices" ? " is-active" : ""}`}
          onClick={() => setTab("devices")}
        >
          {t("trainer.desk.devicesTab")}
          <span>{devices.length}</span>
        </button>
        <button
          type="button"
          role="tab"
          aria-selected={tab === "birthdays"}
          className={`km-desk-tabs__tab${tab === "birthdays" ? " is-active" : ""}`}
          onClick={() => setTab("birthdays")}
        >
          {t("trainer.desk.birthdaysTab")}
          <span>{birthdays.length}</span>
        </button>
      </div>

      <div className="km-dash-scroll km-desk-list">
        {tab === "signups" ? (
          signups.length === 0 ? (
            <div className="km-desk-empty">{t("trainer.desk.signupsEmpty")}</div>
          ) : (
            signups.map((member) => (
              <button
                key={member.id}
                type="button"
                className="km-feed__row km-desk-row"
                onClick={() => navigate(`/members/${member.id}`)}
              >
                <span className="km-feed__name text-truncate">{surnameFirst(member.name)}</span>
                <span className="km-desk-meta text-truncate">{member.phone}</span>
              </button>
            ))
          )
        ) : tab === "devices" ? (
          devices.length === 0 ? (
            <div className="km-desk-empty">{t("trainer.desk.devicesEmpty")}</div>
          ) : (
            devices.map((device) => (
              <div key={device.id} className="km-feed__row km-desk-row km-desk-device">
                <button
                  type="button"
                  className="km-desk-device__who"
                  onClick={() => navigate(`/members/${device.memberId}`)}
                >
                  <span className="km-feed__name text-truncate">{surnameFirst(device.memberName)}</span>
                  <span className="km-desk-meta text-truncate">
                    {t(device.kind === "extra" ? "trainer.desk.deviceExtra" : "trainer.desk.deviceFirst")}
                    {" · "}
                    {device.label} · {device.shortId}
                  </span>
                </button>
                <button
                  type="button"
                  className="btn btn-primary btn-sm"
                  disabled={approvingId === device.id}
                  onClick={() => {
                    void (async () => {
                      setApprovingId(device.id);
                      const updated = await approveMemberPortalDevice(device.memberId, device.id);
                      setApprovingId(null);
                      if (updated) setDevices((rows) => rows.filter((row) => row.id !== device.id));
                    })();
                  }}
                >
                  {t("trainer.desk.approveDevice")}
                </button>
              </div>
            ))
          )
        ) : birthdays.length === 0 ? (
          <div className="km-desk-empty">{t("trainer.desk.birthdaysEmpty")}</div>
        ) : (
          birthdays.map(({ member, days }) => (
            <button
              key={member.id}
              type="button"
              className="km-feed__row km-desk-row"
              onClick={() => navigate(`/members/${member.id}`)}
            >
              <span className="km-feed__name text-truncate">{surnameFirst(member.name)}</span>
              <span className={`km-desk-meta${days === 0 ? " is-today" : ""}`}>{birthdayLabel(days)}</span>
            </button>
          ))
        )}
      </div>
    </PanelCard>
  );
};

export default DeskPanel;
