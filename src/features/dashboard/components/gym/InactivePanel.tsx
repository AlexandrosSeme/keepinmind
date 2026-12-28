import React, { useMemo, useState } from "react";
import { surnameFirst } from "@/shared/lib/personName";
import { useNavigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { Phone, ThumbsUp, UserPlus } from "lucide-react";
import { DayNav, LinkButton, PanelCard } from "@/shared/ui";
import type { Member } from "@/features/members";
import { addDays, membersJoinedOn, startOfDay } from "../../lib/analytics";
import { dayMonth, weekdayShort } from "../../lib/format";
import DashboardEmpty from "../DashboardEmpty";

interface InactivePanelProps {
  members: Member[];
  rows: { member: Member; lastVisit: number | null }[];
  now: Date;
  maxDays?: number;
}

type FollowTab = "signups" | "follow";

/** Registrations for a chosen day, plus members who stopped coming. */
const InactivePanel: React.FC<InactivePanelProps> = ({
  members,
  rows,
  now,
  maxDays = 60,
}) => {
  const navigate = useNavigate();
  const { t } = useTranslation("dashboard");
  const [tab, setTab] = useState<FollowTab>("signups");
  const [offset, setOffset] = useState(0);
  const today = offset === 0;
  const day = addDays(startOfDay(now), -offset);
  const joined = useMemo(() => membersJoinedOn(members, day), [members, day]);
  const label =
    offset === 0
      ? t("trainer.schedule.today")
      : offset === 1
        ? t("trainer.peak.yesterday")
        : `${weekdayShort(day)} ${dayMonth(day)}`;

  return (
    <PanelCard
      title={tab === "signups" ? t("trainer.inactive.signupsTab") : t("trainer.inactive.title")}
      badge={
        tab === "signups" ? (
          <span className="km-chip km-chip--brand">
            {today
              ? t("trainer.inactive.signupsToday", { count: joined.length })
              : t("trainer.inactive.signupsCount", { count: joined.length })}
          </span>
        ) : (
          <span className="km-count-badge">{rows.length}</span>
        )
      }
      action={
        tab === "signups" ? (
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
            <LinkButton onClick={() => navigate("/members")}>{t("all")}</LinkButton>
          </span>
        ) : undefined
      }
      className="km-dash-panel km-dash-panel--list km-dash-follow"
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
          {t("trainer.inactive.signupsTab")}
          <span>{joined.length}</span>
        </button>
        <button
          type="button"
          role="tab"
          aria-selected={tab === "follow"}
          className={`km-desk-tabs__tab${tab === "follow" ? " is-active" : ""}`}
          onClick={() => setTab("follow")}
        >
          {t("trainer.inactive.followTab")}
          <span>{rows.length}</span>
        </button>
      </div>

      {tab === "follow" && <div className="km-dash-panel__hint">{t("trainer.inactive.hint")}</div>}

      <div className="km-dash-scroll km-desk-list">
        {tab === "signups" ? (
          joined.length === 0 ? (
            <DashboardEmpty
              icon={<UserPlus size={22} className="mb-1 opacity-50" />}
              text={today ? t("trainer.inactive.signupsEmpty") : t("trainer.inactive.signupsEmptyDay")}
            />
          ) : (
            joined.map((member) => (
              <button
                key={member.id}
                type="button"
                className="km-feed__row km-desk-row"
                onClick={() => navigate(`/members/${member.id}`)}
              >
                <span className="km-feed__name text-truncate">{surnameFirst(member.name)}</span>
                <span className="km-desk-meta text-truncate">
                  {member.package.trim() || member.phone}
                </span>
              </button>
            ))
          )
        ) : rows.length === 0 ? (
          <DashboardEmpty
            icon={<ThumbsUp size={22} className="mb-1 opacity-50" />}
            text={t("trainer.inactive.empty")}
          />
        ) : (
          rows.map(({ member, lastVisit }) => (
            <div key={member.id} className="km-feed__row km-follow-row">
              <button
                type="button"
                className="km-row-link min-w-0"
                onClick={() => navigate(`/members/${member.id}`)}
              >
                <div className="km-feed__name text-truncate">{surnameFirst(member.name)}</div>
                <small className="text-muted">
                  {lastVisit === null
                    ? t("trainer.inactive.never")
                    : t("trainer.inactive.daysAgo", {
                        count: Math.floor((now.getTime() - lastVisit) / 86400000),
                      })}
                </small>
              </button>
              <a
                href={`tel:${member.phone}`}
                className="btn btn-outline-secondary btn-sm flex-shrink-0"
                aria-label={member.phone}
                title={member.phone}
              >
                <Phone size={14} />
              </a>
            </div>
          ))
        )}
      </div>
    </PanelCard>
  );
};

export default InactivePanel;
